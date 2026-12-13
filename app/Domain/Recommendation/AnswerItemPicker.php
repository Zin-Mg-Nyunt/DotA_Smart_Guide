<?php

namespace App\Domain\Recommendation;

/**
 * @phpstan-type Add array{item_id: string, item_name: string, cost: int, phase: string, threat: string, reason: array{en: string, my: string}, confidence: array{score: float, label: string}, refs: list<string>}
 *
 * Steps 2-3: one answer item per active threat, scored by how well it fits
 * my hero and my role's budget, with team notes about who should carry
 * team-wide answers.
 */
final readonly class AnswerItemPicker
{
    public function __construct(private ConfidenceScorer $confidence) {}

    /**
     * @param  list<string>  $allies
     * @param  list<array<string, mixed>>  $threats  ThreatProfiler output
     * @return array{adds: list<Add>, team_notes: list<array{en: string, my: string}>}
     */
    public function pick(EngineData $data, EngineRules $rules, string $me, array $allies, array $threats): array
    {
        $team = [$me, ...$allies];
        $detectors = array_values(array_filter($team, fn (string $hero): bool => $data->hasTrait($hero, 'TRUE_SIGHT')));
        $supports = array_values(array_filter($allies, fn (string $hero): bool => $data->role($hero) === 'SUPPORT'));
        $myRole = $data->role($me);
        $budget = $rules->roleCost($myRole);
        $supportOwned = $rules->list('support_owned_threats');
        $notes = [];
        $adds = [];

        foreach ($threats as $threat) {
            $name = $threat['threat'];
            $settings = $rules->threats()[$name];
            $handedToSupports = $supports !== [] && $myRole !== 'SUPPORT' && in_array($name, $supportOwned, true);

            if (! empty($settings['team_item'])) {
                if ($name === 'INVISIBILITY' && $detectors !== []) {
                    $names = $this->names($data, $detectors);
                    $notes[] = [
                        'en' => "{$names} can already reveal invisible units; still carry Dust as backup.",
                        'my' => "{$names} က invisible unit တွေကို ဖော်နိုင်ပြီးသားမို့ Dust ကို အရန်အဖြစ်ပဲ ယူပါ။",
                    ];
                }

                if ($handedToSupports) {
                    $names = $this->names($data, $supports);
                    $notes[] = [
                        'en' => "Team detection/answer items for {$name} are the job of {$names}; you take the personal answer.",
                        'my' => "{$name} အတွက် team item ကို support ဖြစ်တဲ့ {$names} က ဝယ်သင့်တယ်။ ကိုယ်က ကိုယ်ပိုင် ဖြေရှင်းချက်ပဲ ယူပါ။",
                    ];
                }
            }

            $best = $this->bestCandidate($data, $rules, $me, $name, $budget, $handedToSupports);

            if ($best === null) {
                continue;
            }

            if (! empty($budget['skip_if_over_budget']) && $best['cost'] > $budget['max_cost']) {
                $enemies = implode(', ', array_column($threat['enemies'], 'name'));
                $item = $data->itemName($best['item']);
                $notes[] = [
                    'en' => "{$name} ({$enemies}): the answer items cost more than a support usually affords; your cores should carry them (e.g. {$item}).",
                    'my' => "{$rules->table('threat_my')[$name]} ({$enemies}): ဖြေရှင်းချက် item တွေက support အတွက် ဈေးကြီးလို့ ကိုယ့် core hero တွေ ဝယ်သင့်တယ် (ဥပမာ {$item})။",
                ];

                continue;
            }

            $adds = $this->addOrMerge($data, $rules, $adds, $threat, $best);
        }

        return ['adds' => $adds, 'team_notes' => $notes];
    }

    /**
     * Highest fit, then cheaper; full ties fall back to the reference
     * engine's tuple order (item id, category, ... descending).
     *
     * @param  array<string, mixed>  $budget
     * @return array{fit: float, cost: int, item: string, category: string, category_status: string|null, basis_en: string, basis_my: string}|null
     */
    private function bestCandidate(EngineData $data, EngineRules $rules, string $me, string $threat, array $budget, bool $handedToSupports): ?array
    {
        // item id => why it is not an answer item
        $blocked = $rules->table('blocked_answer_items');
        $personal = $rules->table('personal_answer')[$threat] ?? [];
        $candidates = [];

        foreach ($data->threatRules[$threat]['answer_items'] as $category => $items) {
            foreach ($items as $entry) {
                $item = $entry['item_id'];

                if (isset($blocked[$item]) || ! isset($data->items[$item])) {
                    continue;
                }

                if ($handedToSupports && ! in_array($item, $personal, true)) {
                    continue;
                }

                [$fit, $en, $my] = $this->fit($data, $rules, $me, $item);
                $cost = $data->itemCost($item);

                if ($cost > $budget['max_cost']) {
                    $fit *= $budget['over_budget_factor'];
                }

                $candidates[] = [
                    'fit' => $fit, 'cost' => $cost, 'item' => $item, 'category' => (string) $category,
                    'category_status' => $entry['category_status'] ?? null, 'basis_en' => $en, 'basis_my' => $my,
                ];
            }
        }

        usort($candidates, fn (array $a, array $b): int => [$b['fit'], $a['cost'], $b['item'], $b['category'], $b['category_status'], $b['basis_en'], $b['basis_my']]
            <=> [$a['fit'], $b['cost'], $a['item'], $a['category'], $a['category_status'], $a['basis_en'], $a['basis_my']]);

        return $candidates[0] ?? null;
    }

    /**
     * How well an answer item suits my hero.
     *
     * @return array{0: float, 1: string, 2: string} score, basis en, basis my
     */
    private function fit(EngineData $data, EngineRules $rules, string $me, string $item): array
    {
        $claim = $data->ownClaims[$me][$item] ?? null;

        if ($claim !== null) {
            return [1.0,
                "a build claim for this hero names it ({$claim['claim_id']})",
                "ဒီ hero ရဲ့ build claim က ဒီ item ကို ဖော်ပြထားတယ် ({$claim['claim_id']})"];
        }

        $groups = $data->items[$item]['groups'];
        $group = $data->group($me);
        $share = $groups[$group] ?? 0.0;

        if ($share >= $rules->table('fit')['group_share_good']) {
            $percent = Numbers::percent($share);

            return [0.85,
                "heroes like this one buy it ({$percent}% of {$group})",
                "ဒီလို hero တွေ ဝယ်ကြတယ် ({$group} ရဲ့ {$percent}%)"];
        }

        $ranged = $data->hasTrait($me, 'RANGED');
        foreach (array_keys($groups) as $name) {
            if (str_starts_with($name, 'ATTR_ATTACK:') && str_ends_with($name, '_RANGED') === $ranged) {
                return [0.65, 'generic answer item', 'ယေဘုယျ ဖြေရှင်းချက် item'];
            }
        }

        if ($groups === []) {
            return [0.65, 'generic answer item', 'ယေဘုယျ ဖြေရှင်းချက် item'];
        }

        return [0.4, 'mostly bought by heroes with the other attack type', 'attack type မတူတဲ့ hero တွေက အများစု ဝယ်တဲ့ item'];
    }

    /**
     * A new add, or merge into an earlier add of the same item (reasons
     * joined, earlier phase kept).
     *
     * @param  list<Add>  $adds
     * @param  array<string, mixed>  $threat
     * @param  array{fit: float, cost: int, item: string, category: string, category_status: string|null, basis_en: string, basis_my: string}  $best
     * @return list<Add>
     */
    private function addOrMerge(EngineData $data, EngineRules $rules, array $adds, array $threat, array $best): array
    {
        $name = $threat['threat'];
        $item = $best['item'];
        $itemName = $data->itemName($item);
        $enemies = implode(', ', array_column($threat['enemies'], 'name'));
        $reason = [
            'en' => "Against {$enemies} ({$name}): {$itemName} answers it via {$best['category']}; {$best['basis_en']}.",
            'my' => "{$enemies} ({$rules->table('threat_my')[$name]}) ကို ဆန့်ကျင်ဖို့: {$itemName} က {$best['category']} နည်းနဲ့ ဖြေရှင်းတယ်။ {$best['basis_my']}။",
        ];
        $phase = $this->phaseFor($data, $rules, $item, $threat['weight']);

        foreach ($adds as $index => $previous) {
            if ($previous['item_id'] === $item) {
                $adds[$index]['reason'] = [
                    'en' => $previous['reason']['en'].' '.$reason['en'],
                    'my' => $previous['reason']['my'].' '.$reason['my'],
                ];
                $adds[$index]['threat'] .= '+'.$name;

                if ($rules->phaseIndex($phase) < $rules->phaseIndex($previous['phase'])) {
                    $adds[$index]['phase'] = $phase;
                }

                return $adds;
            }
        }

        $adds[] = [
            'item_id' => $item,
            'item_name' => $itemName,
            'cost' => $data->itemCost($item),
            'phase' => $phase,
            'threat' => $name,
            'reason' => $reason,
            'confidence' => $this->confidence->score($rules, $threat, $best['category_status'], $best['fit']),
            'refs' => [$threat['rule'], 'fit:'.$best['basis_en']],
        ];

        return $adds;
    }

    /** Phase by cost; an urgent threat moves a LATE item up to CORE. */
    private function phaseFor(EngineData $data, EngineRules $rules, string $item, float $weight): string
    {
        $cost = $data->itemCost($item);
        $phase = 'LATE';

        foreach ($rules->table('phase_by_cost') as [$candidate, $max]) {
            if ($cost <= $max) {
                $phase = $candidate;
                break;
            }
        }

        $urgent = $weight >= $rules->weight('urgent');

        if ($urgent && $phase === 'LATE' && $cost <= $rules->weight('urgent_core_max_cost')) {
            return 'CORE';
        }

        return $phase;
    }

    /** @param  list<string>  $heroes */
    private function names(EngineData $data, array $heroes): string
    {
        return implode(', ', array_map(fn (string $hero): string => $data->heroName($hero), $heroes));
    }
}
