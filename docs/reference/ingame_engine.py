#!/usr/bin/env python3
"""In-game build recommendation - reference implementation of the algorithm in in-game-recommendation.md.

Input : version, my hero, allies (0-4), enemies (1-5)
Output: START / EARLY / CORE / LATE item lists (always full), each item with source, reason (my/en)
        and confidence; plus the enemy threat profile, team notes and dropped items.

This is a research tool that proves the algorithm runs on the package data alone.
The app re-implements the same steps; every number it uses is in ingame-rules.json.

Usage (library):  from ingame_engine import Engine; Engine(pkg, version).recommend(me, allies, enemies)
"""
import json, os, collections

RULES = json.load(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'ingame-rules.json')))


class Engine:
    def __init__(self, P, V, hide_conditioned_claims=False):
        self.P, self.V = P, V
        j = lambda p: json.load(open(os.path.join(P, p)))
        self.heroes = {h['hero_id']: h for h in j('02-HERO-KNOWLEDGE/%s/heroes.json' % V)['heroes']}
        self.name = {k: h['name'] for k, h in self.heroes.items()}
        self.traits = {k: h['traits'] for k, h in j('02-HERO-KNOWLEDGE/%s/hero-traits.json' % V)['heroes'].items()}
        self.expl = {h['hero_id']: h for h in j('02-HERO-KNOWLEDGE/%s/hero-explanations.json' % V)['heroes']}
        self.mu = j('04-BUILD-KNOWLEDGE/%s/matchup-table.json' % V)['pairs']
        cb = j('04-BUILD-KNOWLEDGE/%s/complete-builds.json' % V)['heroes']
        self.base = cb if isinstance(cb, dict) else {h['hero_id']: h for h in cb}
        self.si = {r['value']['threat']: r for r in j('04-BUILD-KNOWLEDGE/%s/situational-items.json' % V)['rules']}
        self.hook = collections.defaultdict(dict)  # threat -> hero -> basis
        for t, r in self.si.items():
            for h in r['value']['heroes_matching_hook']:
                b = '; '.join(h.get('basis', []))
                if any(x in b.lower() for x in RULES['hook_exclude'].get(t, [])):
                    continue   # e.g. "reveals invisible heroes" is not an invisible hero
                self.hook[t][h['hero_id']] = b
        ie = j('03-ITEM-KNOWLEDGE/%s/player-knowledge/item-explanations.json' % V)['items']
        self.item = {i['item_id']: i for i in ie}
        g = j('03-ITEM-KNOWLEDGE/%s/player-knowledge/%s' % (V, 'item-guide.json' if V.startswith('6.78') else 'item-guide-r2.json'))['items']
        self.guide = {i['item_id']: i for i in (g.values() if isinstance(g, dict) else g)}
        hbp = '04-BUILD-KNOWLEDGE/%s/hero-builds/%s' % (V, 'hero-builds-r3.json' if V.startswith('6.78') else 'hero-builds-r2.json')
        hb = j(hbp)['heroes']
        hb = hb if isinstance(hb, dict) else {h['hero_id']: h for h in hb}
        self.own = collections.defaultdict(dict)   # hero -> item_id -> best claim
        self.conditioned = []                      # enemy-conditioned claims (validation set)
        for hid, h in hb.items():
            for c in h['build_claims']:
                v = c['value']
                cond = (v.get('condition') or '')
                enemy_cond = v.get('phase') == 'SITUATIONAL' and any(k in cond.lower() for k in ('enemy', 'against', 'lineup'))
                if enemy_cond:
                    self.conditioned.append({'hero_id': hid, 'item_id': v.get('item_id'), 'item': v.get('item_family'), 'condition': cond, 'claim_id': c['claim_id']})
                    if hide_conditioned_claims:
                        continue
                if v.get('stance') == 'FOR' and v.get('item_id'):
                    self.own[hid].setdefault(v['item_id'], {'claim_id': c['claim_id'], 'phase': v.get('phase'), 'status': c.get('knowledge_status')})

    # ---------- helpers ----------
    def tr(self, h, t):
        return t in self.traits[h]

    def group(self, h):
        prim = self.heroes[h]['stats']['Primary']
        prim = prim['value'] if isinstance(prim, dict) else prim
        return 'ATTR_ATTACK:%s_%s' % (prim, 'RANGED' if self.tr(h, 'RANGED') else 'MELEE')

    def role(self, h):
        roles = {r['en'] for r in self.expl[h].get('roles', [])}
        if 'Support' in roles and not roles & {'Carry', 'Semi-Carry'}:
            return 'SUPPORT'
        if roles & {'Carry', 'Semi-Carry'} or self.tr(h, 'PHYSICAL_CARRY'):
            return 'CORE'
        return 'FLEX'

    def cost(self, iid):
        return (self.item.get(iid) or {}).get('goldcost') or 0

    def iname(self, iid):
        return (self.item.get(iid) or {}).get('name') or iid

    def fit(self, me, iid):
        """How well an answer item suits my hero: (score 0-1, basis en, basis my)."""
        if iid in self.own[me]:
            c = self.own[me][iid]
            return 1.0, 'a build claim for this hero names it (%s)' % c['claim_id'], 'ဒီ hero ရဲ့ build claim က ဒီ item ကို ဖော်ပြထားတယ် (%s)' % c['claim_id']
        groups = {gr['group']: gr.get('share') or 0 for gr in (((self.guide.get(iid) or {}).get('good_for') or {}).get('value') or {}).get('groups', [])}
        sh = groups.get(self.group(me), 0)
        if sh >= RULES['fit']['group_share_good']:
            return 0.85, 'heroes like this one buy it (%d%% of %s)' % (sh * 100, self.group(me)), 'ဒီလို hero တွေ ဝယ်ကြတယ် (%s ရဲ့ %d%%)' % (self.group(me), sh * 100)
        if any(g.startswith('ATTR_ATTACK:') and g.endswith('_RANGED') == self.tr(me, 'RANGED') for g in groups) or not groups:
            return 0.65, 'generic answer item', 'ယေဘုယျ ဖြေရှင်းချက် item'
        return 0.4, 'mostly bought by heroes with the other attack type', 'attack type မတူတဲ့ hero တွေက အများစု ဝယ်တဲ့ item'

    # ---------- step 1: enemy threat profile ----------
    def threats(self, me, enemies):
        out = []
        for t, cfg in RULES['threats'].items():
            if t not in self.si:
                continue
            hit = []
            for e in enemies:
                basis = None
                if e in self.hook[t]:
                    basis = ('MAP_CLAIM', self.hook[t][e])
                else:
                    for tt in cfg['traits']:
                        if tt in self.traits[e]:
                            basis = (self.traits[e][tt].get('basis', 'TRAIT'), tt)
                            break
                if basis:
                    sc = self.mu[me][e]['score']
                    hit.append({'hero_id': e, 'name': self.name[e], 'basis': basis[0], 'detail': basis[1], 'matchup_vs_me': sc})
            if not hit:
                continue
            w = len(hit) + sum(RULES['weights']['enemy_counters_me'] for x in hit if x['matchup_vs_me'] <= -1.5)
            need = cfg['min_weight']
            for cond, add in cfg.get('personal', {}).items():
                if cond.startswith('NOT_') and not any(self.tr(me, c) for c in cond[4:].split('|')):
                    w += add
                elif not cond.startswith('NOT_') and any(self.tr(me, c) for c in cond.split('|')):
                    w += add
            if cfg.get('only_if_me') and not any(self.tr(me, c) for c in cfg['only_if_me']):
                continue
            if w >= need:
                out.append({'threat': t, 'weight': round(w, 1), 'enemies': hit, 'rule': self.si[t]['claim_id'], 'rule_status': self.si[t]['knowledge_status']})
        return sorted(out, key=lambda x: -x['weight'])

    # ---------- step 2-5 ----------
    def recommend(self, me, allies=(), enemies=()):
        team = [me] + list(allies)
        base = self.base[me]['phases']
        build = {ph: [dict(i, changed=False) for i in base[ph]['items']] for ph in RULES['phase_order']}
        th = self.threats(me, enemies)
        team_notes, adds, dropped = [], [], []
        owned = {i['item_id'] for ph in build.values() for i in ph}
        detect_heroes = [h for h in team if self.tr(h, 'TRUE_SIGHT')]
        supports = [h for h in allies if self.role(h) == 'SUPPORT']
        my_role = self.role(me)
        for t in th:
            cfg = RULES['threats'][t['threat']]
            # team ownership of team-wide answers
            if cfg.get('team_item'):
                if t['threat'] == 'INVISIBILITY' and detect_heroes:
                    team_notes.append({'en': '%s can already reveal invisible units; still carry Dust as backup.' % ', '.join(self.name[h] for h in detect_heroes),
                                       'my': '%s က invisible unit တွေကို ဖော်နိုင်ပြီးသားမို့ Dust ကို အရန်အဖြစ်ပဲ ယူပါ။' % ', '.join(self.name[h] for h in detect_heroes)})
                if supports and my_role != 'SUPPORT' and t['threat'] in RULES['support_owned_threats']:
                    team_notes.append({'en': 'Team detection/answer items for %s are the job of %s; you take the personal answer.' % (t['threat'], ', '.join(self.name[h] for h in supports)),
                                       'my': '%s အတွက် team item ကို support ဖြစ်တဲ့ %s က ဝယ်သင့်တယ်။ ကိုယ်က ကိုယ်ပိုင် ဖြေရှင်းချက်ပဲ ယူပါ။' % (t['threat'], ', '.join(self.name[h] for h in supports))})
            cands = []
            for cat, items in self.si[t['threat']]['value']['answer_items'].items():
                for it in items:
                    iid = it['item_id']
                    if iid in RULES['blocked_answer_items'] or iid not in self.item:
                        continue
                    if supports and my_role != 'SUPPORT' and t['threat'] in RULES['support_owned_threats'] and iid not in RULES['personal_answer'].get(t['threat'], []):
                        continue
                    f, fen, fmy = self.fit(me, iid)
                    c = self.cost(iid)
                    pref = RULES['role_cost'][my_role]
                    if c > pref['max_cost']:
                        f *= pref['over_budget_factor']
                    cands.append((f, -c, iid, cat, it.get('category_status'), fen, fmy))
            if not cands:
                continue
            cands.sort(reverse=True)
            f, negc, iid, cat, cstat, fen, fmy = cands[0]
            pref = RULES['role_cost'][my_role]
            if pref.get('skip_if_over_budget') and -negc > pref['max_cost']:
                team_notes.append({'en': '%s (%s): the answer items cost more than a support usually affords; your cores should carry them (e.g. %s).' % (t['threat'], ', '.join(x['name'] for x in t['enemies']), self.iname(iid)),
                                   'my': '%s (%s): ဖြေရှင်းချက် item တွေက support အတွက် ဈေးကြီးလို့ ကိုယ့် core hero တွေ ဝယ်သင့်တယ် (ဥပမာ %s)။' % (RULES['threat_my'][t['threat']], ', '.join(x['name'] for x in t['enemies']), self.iname(iid))})
                continue
            conf = RULES['confidence']
            score = max(conf['threat_basis'].get(x['basis'], conf['threat_basis']['OTHER']) for x in t['enemies']) * conf['rule_status'].get(t['rule_status'], 0.5) * conf['item_category'].get(cstat, 0.6) * f
            label = 'HIGH' if score >= conf['high'] else 'MEDIUM' if score >= conf['medium'] else 'LOW'
            enames = ', '.join(x['name'] for x in t['enemies'])
            reason = {'en': 'Against %s (%s): %s answers it via %s; %s.' % (enames, t['threat'], self.iname(iid), cat, fen),
                      'my': '%s (%s) ကို ဆန့်ကျင်ဖို့: %s က %s နည်းနဲ့ ဖြေရှင်းတယ်။ %s။' % (enames, RULES['threat_my'][t['threat']], self.iname(iid), cat, fmy)}
            target = self.phase_for(iid, t)
            prev = next((x for x in adds if x['item_id'] == iid), None)
            if prev:
                prev['reason'] = {k: prev['reason'][k] + ' ' + reason[k] for k in reason}
                prev['threat'] += '+' + t['threat']
                if RULES['phase_order'].index(target) < RULES['phase_order'].index(prev['phase']):
                    prev['phase'] = target
                continue
            adds.append({'item_id': iid, 'item_name': self.iname(iid), 'cost': self.cost(iid), 'phase': target, 'threat': t['threat'], 'reason': reason,
                         'confidence': {'score': round(score, 2), 'label': label}, 'refs': [t['rule'], 'fit:' + fen]})
        # place: move-earlier if owned, else replace the most replaceable item in the target phase
        for a in adds:
            cur = next(((ph, i) for ph, L in build.items() for i in L if i['item_id'] == a['item_id']), None)
            if cur:
                ph, it = cur
                if RULES['phase_order'].index(a['phase']) < RULES['phase_order'].index(ph):
                    build[ph].remove(it)
                    self.insert(build, a, dropped, move_from=ph)
                else:
                    it['changed'] = True; it['reason'] = a['reason']; it['confidence'] = a['confidence']; it['threat'] = a['threat']
                continue
            self.insert(build, a, dropped)
        # refill any phase left short (never incomplete): dropped items first, then the base list of that phase
        for ph in RULES['phase_order']:
            have = {i['item_id'] for L in build.values() for i in L}
            for d in sorted(dropped, key=lambda d: d['from'] != ph):
                if len(build[ph]) >= RULES['targets'][ph]:
                    break
                if d['item']['item_id'] not in have:
                    dropped.remove(d); build[ph].append(dict(d['item'], changed=False, refilled=True)); have.add(d['item']['item_id'])
        return {'version': self.V, 'me': {'hero_id': me, 'name': self.name[me], 'role': my_role, 'group': self.group(me)},
                'allies': [self.name[a] for a in allies], 'enemies': [self.name[e] for e in enemies],
                'threats': th, 'build': build, 'dropped': dropped, 'team_notes': team_notes,
                'complete': all(len(build[ph]) >= RULES['targets'][ph] for ph in RULES['phase_order'])}

    def phase_for(self, iid, t):
        c = self.cost(iid)
        for ph, mx in RULES['phase_by_cost']:
            if c <= mx:
                base = ph
                break
        urgent = t['weight'] >= RULES['weights']['urgent']
        if urgent and base == 'LATE' and c <= RULES['weights']['urgent_core_max_cost']:
            return 'CORE'
        return base

    def insert(self, build, a, dropped, move_from=None):
        ph = a['phase']
        L = build[ph]
        new = {'item_id': a['item_id'], 'item_name': a['item_name'], 'cost': a['cost'], 'source': 'IN_GAME_RULE', 'changed': True,
               'reason': a['reason'], 'confidence': a['confidence'], 'threat': a['threat'], 'refs': a['refs']}
        if move_from:
            new['moved_from'] = move_from
        if len(L) < RULES['targets'][ph]:
            L.append(new); return
        order = RULES['replace_order']
        boots = lambda n: any(k in (n or '') for k in RULES['first_boots_names'])
        cand = [i for i in L if not i.get('changed') and not (ph == 'EARLY' and boots(i.get('item_name')))]
        if not cand:
            L.append(new); return
        cand = [i for i in cand if i.get('source') != 'OWN_CLAIM'] or (cand if ph == RULES['final_inventory_phase'] else [])
        if not cand:   # phase holds only the hero's own claims: keep them, allow one extra item in this phase
            new['overflow'] = True
            L.append(new); return
        rank = RULES['status_rank']
        cand.sort(key=lambda i: (order.index(i.get('source')) if i.get('source') in order else 0, -rank.get(i.get('knowledge_status') or 'UNKNOWN', 4)))
        out = cand[0]
        L.remove(out)
        dropped.append({'item': out, 'from': ph, 'replaced_by': a['item_name']})
        L.append(new)
