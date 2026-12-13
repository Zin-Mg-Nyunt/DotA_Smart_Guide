# DotA_Smart_Guide - High-Level Design (HLD)

| | |
|---|---|
| Version | v1.3 (approved) |
| Date | 2026-12-13 |
| Owner | Project owner |
| Stack | Laravel + Inertia + Vue 3, MySQL, DigitalOcean droplet |
| Data source | `KNOWLEDGE_DATA` knowledge package (read-only), map versions `6.78c-ai-1.4e` and `6.83se` |
| Status | v1.3 approved 2026-12-13 (owner-approved Burmese skill descriptions; v1.2, v1.1 and v1.0 approved before). Changes after this go through a new version with a change note. |
| Changes | v1.3: Burmese skill descriptions for all 450 hero skills per version moved into the MVP (data: `skill-explanations.json`); O11 changed. v1.2: all 450 skills per version now have icons and the attribute icons are the real Warcraft III ones (data package icons r5); `engine_configs.data` stored as LONGTEXT (key order kept for the engine). v1.1: schema and import brought in line with the M2 code (section 6.2, 7); skill icons, attribute icons, skills tab content, recipe-scroll display, item list rules, 6.83se Diffusal Blade data fix (data package r4); decisions O8-O11. v1.0: approved, no content change from v0.3. v0.3: O6 confirmed; data package renamed `KNOWLEDGE_DATA`, path set by `DOTA_DATA_PATH`; reference engine kept in `docs/reference/`. v0.2: open decisions O1-O7 resolved (access model, app name, verification, credits, non-standard items, in-context feedback) |

---

## 1. Overview

### 1.1 Purpose
**DotA_Smart_Guide** (shown in the UI as "DotA Smart Guide") is a web app for **DotA 1 (Warcraft III map)** players. It explains heroes and items in Burmese and English and, as its core feature, recommends **items for your hero by game phase** after looking at your allies and enemies (in-game / match mode).

The app is for human players. It does not reproduce the map's AI bots.

### 1.2 Users
* **At launch:** the owner and friends. The site is public from day one, so anyone can register.
* **Later:** any DotA 1 player (Myanmar and international). The UI is in Burmese and English.
* **Secondary audience:** employers and clients who view the public repo as a portfolio project.

### 1.3 Problems it solves
1. DotA 1 hero/item knowledge is scattered across old forums and in-map tooltips, mostly in English or Chinese, and versions are mixed up.
2. Players do not know which items answer a given enemy lineup, or when to buy them.
3. There is no simple way to see how items change a hero's stats.

### 1.4 Scope

| MVP | Later | Out of scope |
|---|---|---|
| Hero mode (stats, skills, explanations, matchup highlights) | Saved builds / lineup history | Dota 2 data or mechanics |
| Item mode (effects, recipe tree, shop, suitable heroes) | Offline PWA | In-game overlay or game memory reading |
| 6-slot item simulator | Usage analytics beyond user counts | Native mobile app / Play Store |
| Match mode: allies + enemies -> phase items | Admin data editing | Editing knowledge data in the app |
| Hero vs hero compare tool | More map versions | Reverse engineering the 6.83se DLL |
| Email + password and Google login | Native-speaker review of Burmese | |
| Burmese / English switch, version switch | | |
| Full mobile UI (responsive) | | |
| Admin stats page (registered users) + feedback inbox | Credits / attribution page | 6.78c non-standard items (fun mode, hidden-hero sets, AI-only) |
| Installable PWA (online only) | Non-standard items behind a toggle | |
| In-context feedback (registered users) | | |

### 1.5 Relationship to the knowledge package
* `KNOWLEDGE_DATA` (formerly `DOTA-APP-DATA`) is the only data source. It is built from the research archive `DOTA-KNOWLEDGE`, which stays outside the app repo.
* Location is set by `DOTA_DATA_PATH` in `.env` (default `storage/app/KNOWLEDGE_DATA`). On the owner's machine the folder sits inside the project folder and is listed in `.gitignore`; it is never committed.
* The Python reference engine (`ingame_engine.py`, from the research folder) is copied to `docs/reference/` in the repo, as the source for the PHP port in M5.
* The app **imports** the JSON into MySQL with an artisan command and never writes back to the files.
* Every knowledge record carries a `knowledge_status`. The app shows it, and it never claims anything is in-game verified.
* The package documents itself: `00-APP-GUIDE/APP-GUIDE.md` (feature -> file map) and `00-APP-GUIDE/data-dictionary.md` (all fields).

---

## 2. Decisions summary

| # | Topic | Decision |
|---|---|---|
| S1 | Stack | Laravel (current stable) + Inertia + Vue 3 + Vite; Tailwind CSS |
| S2 | Database | MySQL 8 |
| A1 | Schema style | Hybrid: core entities in normalized tables; claims, evidence and long text in JSON columns |
| A2 | Data load | `php artisan dota:import` - idempotent; records the dataset version |
| A3 | Versions | `game_version_id` on every knowledge table |
| A4 | Repo / data | Public repo holds app code + a small sample dataset. The full data and icons stay on the owner's machine and the server, with a private backup |
| B1 | Recommendation engine | Server side, PHP service |
| B2 | Simulator | Browser (Vue composable) |
| C1 | Guest access | Guests browse Hero mode + Item mode and see every tab and menu entry. Registered-only content (build recommendations, Match mode, Compare, feedback) redirects guests to login/register |
| C1a | Protection | Two layers: route middleware (`auth`, `verified`) **and** Gates/Policies checked in controllers and Form Requests |
| C2 | Registration | Open to anyone |
| C3 | Login | Email + password (Breeze) and Google (Socialite) |
| C4 | User count | Every registered user |
| C5 | Admin | Simple stats page, no data editing |
| C6 | Saved builds | Later |
| D1 | Default language | Burmese; choice saved per user |
| D2 | UI strings | `vue-i18n`; data text is already bilingual (`{my, en}`) |
| D3 | Version switch | Global switch in the header; default `6.83se` |
| D4 | Layout | Responsive, full mobile UI in MVP |
| D5 | PWA | Installable, online only |
| E3 | Matchups | Inside Hero mode + a hero-vs-hero compare tool |
| F1 | Server | $6 droplet (1 GB RAM) + 2 GB swap |
| F3 | Deploy | Git pull + deploy script; data via `rsync` + import |
| F4 | Tests | Pest; engine tested against the package examples |
| F5 | Launch | Public from day one |
| H1 | App name | `DotA_Smart_Guide` (repo / code); "DotA Smart Guide" in the UI |
| H2 | Domain | Owner's existing domain; configured only through `APP_URL` in `.env`, never committed |
| H3 | Email verification | Email sign-ups must verify before Match mode, Compare, builds and feedback; Google sign-ups count as verified |
| H4 | Credits page | Later, not MVP |
| H5 | Non-standard items | Not imported in MVP (confirmed) |
| H6 | Feedback | In-context feedback button on data; registered (verified) users only |
| I1 | Skill icons | Shown on the Skills tab from the icon index (`abilities`); every hero skill of both versions has one |
| I2 | Attribute icons | STR / AGI / INT shown as icons instead of text: the Warcraft III hero info-card icons (STR fist, AGI foot, INT head, 54x54) |
| I3 | Recipe scrolls | Not listed as items; shown inside the recipe tree with their cost |
| I4 | Version list | `config/dota.php` in M2; read from `game_versions` from M3 |
| G1 | Coding style | Professional code directly; explain only new topics (PWA, engine, matchup logic) |

---

## 3. User roles and access

### 3.1 What each role can do

| Capability | Guest | User (verified) | Admin |
|---|---|---|---|
| Hero list, hero detail tabs: Overview, Stats, Skills, Matchups, Tips | use | use | use |
| 6-slot simulator | use | use | use |
| Item list and item detail (recipe tree, shop, suitable heroes) | use | use | use |
| Hero detail **Builds** tab (phase build recommendations) | sees the tab -> redirect to login | use | use |
| Match mode (`/match`) | sees the menu entry -> redirect to login | use | use |
| Hero vs hero compare (`/compare`) | sees the menu entry -> redirect to login | use | use |
| Feedback button | sees the button -> redirect to login | use | use |
| Language and version switch | use (session) | use (saved to account) | use |
| Admin pages (stats, feedback inbox) | no (redirect to login) | no (403) | use |

A user who signed up with email but has not verified it is treated like a guest for the registered-only features and is sent to the "verify your email" page instead of the login page.

### 3.2 How access is enforced (two layers)
1. **Route middleware** decides who may open a page or call an endpoint:
   * `auth` -> guests are redirected to `/login`. The requested URL is stored, so after login or registration (`redirect()->intended()`) the user lands back on the page they wanted, e.g. the hero's Builds tab or `/match`.
   * `verified` -> unverified email users are redirected to `/verify-email`.
   * `can:<ability>` -> wrong role gets 403 (admin pages).
2. **Gates and Policies** decide what the user may do, checked again inside controllers and Form Requests (`$this->authorize(...)` / `Gate::authorize(...)`), so a route added later without middleware is still protected:

| Ability | Type | Rule |
|---|---|---|
| `view-build-recommendations` | Gate | logged in and verified |
| `use-match-mode` | Gate | logged in and verified |
| `compare-heroes` | Gate | logged in and verified |
| `access-admin` | Gate | `is_admin = true` |
| `FeedbackPolicy::create` | Policy | logged in and verified (+ rate limit) |
| `FeedbackPolicy::viewAny` / `update` | Policy | admin only |

3. **UI hints only:** the abilities are shared to Vue as `auth.can.*` (Inertia shared props) so the UI can show a lock icon and a "Sign up to use" label. The UI never decides access; the server always does.

Registered-only content is put on **its own URL** (for example the Builds tab is `/heroes/{code}/builds`, not just a hidden tab on the same page), so the server can redirect before any protected data is sent.

### 3.3 Auth
* Laravel Breeze (Inertia + Vue): email/password, register, password reset, email verification.
* Laravel Socialite (Google). A Google account whose email matches an existing account is linked to it. Google users get `email_verified_at` set at sign-up.
* **Admin:** `users.is_admin`. Admins are set from `ADMIN_EMAILS` in `.env` by an artisan command (`php artisan dota:make-admin`), so there is no admin sign-up path.

---

## 4. Features (MVP)

Each feature lists its user flow, the data it shows, and where that data comes from (MySQL table, filled from the named package file).

### 4.1 Hero mode
* **Flow:** hero list (search, filter by attribute / role / attack type / faction Sentinel-Scourge) -> hero detail page with tabs: Overview, Stats, Skills, Builds, Matchups, Tips. Every tab is visible to everyone; the Builds tab shows a lock icon for guests and redirects them to login (section 3).
* **Overview:** icon, name, aliases, primary attribute (as an icon), melee/ranged, roles, Burmese/English summary, strengths and weaknesses (`heroes.explanation`, from `hero-explanations.json`).
* **Stats:** base STR / AGI / INT and growth, each shown with its attribute icon; derived HP, mana, armor %, damage and attack speed at level 1-25 (`heroes.derived_stats`, from `hero-derived-stats.json`).
* **Skills:** one card per skill in slot order (`hero_abilities`), each with:
  * skill icon (`abilities.icon_path`, from the icon index `abilities{id}`); every hero skill has one (`source` MAP or WC3_ICON_LIBRARY); keep a neutral placeholder only as a fallback if a file is missing;
  * name, hotkey, learn level (ultimate from level 6), max level;
  * description: Burmese text from `skill-explanations.json` (`description.my`) in Burmese mode, the English map text (`description.en`) in English mode; a small "translated" note (`translation_status` MACHINE_TRANSLATED). The full English learn tooltip with its per-level lines stays available under a "Map tooltip" toggle;
  * level table with player-facing values only: cooldown, mana cost, cast range, duration, damage / area and other values the labelled-values file names clearly. Object-editor internals (for example `Options`, `Art Duration`, `Base Order ID`, raw `DataX` fields) are hidden;
  * no Active / Passive / Aura label: the data has no reliable field for it (decision O9).
  * Data: `abilities` + `hero_abilities`, from `ability-database.json`, `labelled-ability-values.json`, `heroes.json` (slots) and the icon index.
* **Builds (registered, `/heroes/{code}/builds`):** the complete phase build START/EARLY/CORE/LATE with source and reason (`hero_builds`, from `complete-builds.json`).
* **Matchups:** top counters and best opponents with reasons (`heroes.matchup_summary`, from `matchup-table.json` -> `hero_summary`).
* **Tips:** community lines and in-map tips (`hero_knowledge`, from `player-knowledge/heroes/<id>.json`; tips are English game text).
* Every claim shows a status badge (section 10.3).

### 4.2 Item mode
* **Flow:** item list (search, filter by category, cost, shop) -> item detail.
* **What the list holds:** the app item list of the icon index (every item whose `source` is not `NOT_PURCHASABLE`), without recipe scrolls: basic items and the finished items that recipes build. Display names come from `item-explanations.json` (the raw object names carry variant suffixes such as "Power Treads (Agility)"). Searching a scroll name ("Recipe: Black King Bar") opens the finished item.
* **Detail:** icon, cost, stats and abilities, tooltip; "what it is for", effects with meaning, suitable heroes (`items.explanation`, from `item-explanations.json`).
* **Recipe tree:** components down to basic items, with the shop for each part (`recipes`, `recipe_components`, `shop_items`). The recipe scroll is a node in the tree with its cost (or "no scroll needed"). Alternative components are shown as "one of" (`alt_group`, e.g. Power Treads: Belt of Giant Strength / Band of Elvenskin / Robe of the Magi). A component the data could not resolve is shown by name with an "unresolved" note (6.83se Crimson Guard: Buckler).
* **Where to buy:** every shop that sells the item (`items.sold_at`, merged from duplicate script records).
* **Builds into:** reverse lookup on `recipe_components`.
* Objects that no shop sells and no recipe builds are hidden (`NOT_PURCHASABLE` in the icon index; 6.78c: 10, 6.83se: 1 - the "Diffusal Blade (Empty)" helper object I0EX, fixed in data r4). Roshan's Aegis stays visible as a drop item without a price. The 24 non-standard 6.78c items (13 fun-mode, 10 hidden-hero set, 1 AI-only Town Portal) are not imported in MVP.

### 4.3 6-slot simulator
* Lives on the hero page as a panel or drawer.
* **Flow:** pick hero level (1-25) -> add up to 6 items (search) -> see base vs total for HP, mana, armor (and % physical reduction), damage, attack speed, regen and move speed. Gained actives/passives are listed with their tooltips; rules such as "orb effects do not stack" are shown as warnings.
* Calculated in the browser (section 8.2) from data sent with the page: hero levels, formulas and item `simulator_effects`.
* Effects that only exist in script or are not modelled are shown as "not simulated" with the item's tooltip.

### 4.4 Match mode (core feature, registered + verified)
* **Flow:**
  1. Pick your hero (required).
  2. Pick up to 4 allies.
  3. Pick 1-5 enemies.
  4. Press "Recommend".
* **Result:**
  * Threat profile: which enemies bring which threat (invisibility, magic burst, disables, ...).
  * Items by phase, START 4 / EARLY 3 / CORE 3 / LATE 6, never empty or incomplete.
  * Changed items are highlighted with a Burmese/English reason and a confidence label (HIGH / MEDIUM / LOW).
  * Dropped items, team notes (for example "your support should buy wards").
  * A recipe tree for any recommended item.
* Hero pickers prevent picking the same hero twice. The URL keeps the lineup (for example `/match?me=Ewar&a=...&e=...`) so a result can be shared.
* Engine: section 8.1.

### 4.5 Hero vs hero compare (registered + verified)
* Pick hero A and hero B -> score, label (strong advantage ... strong disadvantage), basis (community + rules agree, rules only, ...) and reasons in both directions (`hero_matchups`).

### 4.6 Language and version switch
* The header holds a language toggle (မြန်မာ / EN) and a version select (6.83se / 6.78c AI).
* Guests keep the choice in the session; users also get it saved to `users.locale` and `users.game_version`.
* The version is resolved per request by middleware, and every knowledge query is scoped to it.

### 4.7 Admin pages
* **Stats:** total registered users, new users per day / week / month, email vs Google sign-ups, verified vs unverified, feedback counts by status.
* **Feedback inbox:** list with filters (status, type, target type, version); open one to see the target, the comment and the context; change status `new -> reviewed -> fixed / wont_fix` and add an admin note. Knowledge data is not edited here (decision C5); fixes go into the data package and are re-imported.
* `access-admin` gate.

### 4.8 In-context feedback (registered + verified)
* A small flag button sits next to every piece of shown knowledge: hero summary, stat block, skill, build item, matchup line, item detail, recipe, simulator result, and each item/threat in a Match mode result.
* **Flow:** the user presses the flag on the thing they think is wrong -> a feedback form opens (modal on desktop, bottom sheet on mobile) with the target already filled in and shown (icon + name) -> the user picks a type (wrong data / translation / bad advice / other) and writes a comment (required, max 1,000 characters) -> submit -> "Thank you" toast.
* **Captured automatically:** target type and code (e.g. `item:I0AB`, `ability:A0X1`, `build_item:Ewar/CORE/2`, `match_item`), game version, UI language, page URL, dataset version, and for Match mode the full lineup and the shown result so the admin can reproduce it.
* Guests see the flag; pressing it sends them to login and back (section 3).
* Rate limit: 10 per user per hour. Stored in the `feedback` table (section 6).

### 4.9 PWA
* Web app manifest (name, icons, theme), service worker that caches the app shell and static assets only.
* Online only: data requests always go to the network. "Install app" works in Chrome/Edge on desktop and in Android browsers. HTTPS is required.

---

## 5. System architecture

```
Browser (Vue 3 + Inertia client, vue-i18n, PWA service worker)
   |  Inertia page visits / JSON for pickers & search
   v
Nginx -> PHP-FPM -> Laravel
   |- Http: Controllers (Inertia pages), Form Requests, Middleware
   |        (SetLocale, ResolveGameVersion, auth, admin)
   |- Domain services (app/Domain/...)
   |     Recommendation/  RecommendationEngine + steps (8.1)
   |     Matchups/        MatchupService
   |     Simulator/       SimulatorPayloadBuilder (data for the browser)
   |     Catalog/         HeroQuery, ItemQuery, RecipeTreeBuilder
   |     Feedback/        FeedbackService (stores target + context snapshot)
   |- Auth: Gates (AuthServiceProvider), Policies (FeedbackPolicy)
   |- Import (app/Import/...)  DotaImporter + one importer per data kind
   |- Eloquent models (scoped by game_version_id)
   v
MySQL 8  <-  php artisan dota:import  <-  DOTA_DATA_PATH = storage/app/KNOWLEDGE_DATA (not public)
                                       ->  public/icons (copied at import)
```

* **Inertia pages** receive only the data a page needs. Big data such as matchup pairs is queried per hero, not sent whole.
* **Small JSON endpoints** (same session auth) serve the hero/item pickers and search: `GET /api/heroes?version=...`. They are not a public API.
* **Caching:** catalog queries are cached per `game_version` + dataset version (file cache on the droplet). Import clears the cache.
* **No queue worker in MVP.** Import runs in the CLI. Recommendation runs in the request (a few ms of PHP over in-memory data).

---

## 6. Data design (MySQL)

### 6.1 Principles
* Every knowledge table has `game_version_id`. Natural codes from the map (`hero_code` like `Ewar`, `item_code` like `I0AB`) are unique per version.
* Bilingual text is stored as JSON `{"my": ..., "en": ...}`; the client picks the language.
* Claims and evidence are kept as JSON (`claims`) for display and audit. The app never computes with evidence objects.
* Knowledge tables are **replaced as a whole** at import; user tables (`users`, `feedback`) are never touched by import. Feedback stores the target **code** and a context snapshot, not a foreign key to knowledge rows, so it survives re-imports.

### 6.2 Tables

**Reference**

| Table | Key columns |
|---|---|
| `game_versions` | id, code (`6.83se`), label, is_default, sort |
| `dataset_imports` | id, manifest_built_at, manifest_sha256, files, versions JSON, status, counts JSON, warnings JSON, error, started_at, finished_at |
| `sources` | id, source_code (`S-184`), title, url, era, notes, data JSON (raw record) |
| `engine_configs` | id, key (`ingame_rules`), data LONGTEXT (the raw JSON text; MySQL's JSON type re-orders object keys, and the engine depends on the key order of `ingame-rules.json`) |

**Heroes**

| Table | Key columns |
|---|---|
| `heroes` | id, game_version_id, hero_code, name, aliases JSON, faction (Sentinel / Scourge), primary_attribute, attack_type, base_stats JSON, derived_stats JSON (levels 1-25), profile JSON, traits JSON, roles JSON, explanation JSON, matchup_summary JSON, icon_path, icon_source |
| `abilities` | id, game_version_id, ability_code, name, description JSON (`{my, en}`), translation_status, text JSON, static JSON, per_level JSON, labelled_values JSON, status (stored-values status), status_detail JSON, icon_path, icon_source |
| `hero_abilities` | hero_id, ability_id, slot_position, required_level, max_level, level_skip, behavior JSON - pivot, because one ability (Attribute Bonus) is shared by 111 heroes |
| `hero_knowledge` | id, game_version_id, hero_id, data JSON (community claims, map tips, sources) |

**Items**

| Table | Key columns |
|---|---|
| `items` | id, game_version_id, item_code, name, cost, kind (`item` / `recipe`), is_purchasable, is_standard, existence_status (`OK` / `CONFLICTED`), stats JSON (simulator_effects), tooltip_en, explanation JSON, guide JSON, script_mechanics JSON, object_data JSON (raw object), sold_at JSON (all shops, merged), icon_path, icon_source |
| `shops` | id, game_version_id, shop_code, name, data JSON (includes `info_slots`: 6.78c message-only slots that sell nothing) |
| `shop_items` | shop_id, item_id, slot, status |
| `recipes` | id, game_version_id, result_item_id, scroll_item_id (nullable), scroll_cost, total_cost, status, status_note, source (`MAP` / `INHERITED`), detail JSON |
| `recipe_components` | id, recipe_id, position, item_id (nullable), component_name, quantity, alt_group (nullable; same number = "one of") |

**Builds, matchups, rules**

| Table | Key columns |
|---|---|
| `hero_builds` | id, game_version_id, hero_id, phase (`START`/`EARLY`/`CORE`/`LATE`), position, item_id, source, ref, knowledge_status, reason (text, English as in the data) |
| `hero_build_claims` | id, game_version_id, hero_id, data JSON (all build claims; used by the engine "fit" step) |
| `hero_matchups` | game_version_id, hero_id, opponent_id, score DECIMAL(4,1), label, basis, detail JSON - PK (game_version_id, hero_id, opponent_id); 12,432 rows per version |
| `situational_rules` | id, game_version_id, threat, claim_code, status, answer_items JSON, hooks JSON, detail JSON |
| `item_usage` | id, game_version_id, item_id, hero_groups JSON (share per attribute/attack group), recommended_for JSON, advised_against_for JSON, phase_counts JSON |
| `mechanics` | id, game_version_id, key (`formulas`, `constants`, `constants_resolved`, `damage_tables`, `matchup_rules`), data JSON |
| `version_changes` | id, entity_type, entity_code, entity_name, status, detail JSON (6.78c -> 6.83se; items are keyed by name in the diff) |

**Users**

| Table | Key columns |
|---|---|
| `users` | Laravel default + google_id (nullable, unique), avatar_url, locale, game_version, is_admin, last_login_at |
| `feedback` | id, user_id (nullable, `nullOnDelete`: feedback stays when the account is deleted), game_version_id (nullable), target_type, target_code, type (`wrong_data` / `translation` / `bad_advice` / `other`), comment, context JSON (url, locale, dataset version, lineup, shown result), status (`new` / `reviewed` / `fixed` / `wont_fix`), admin_note, created_at, updated_at |

### 6.3 Size
Imported in M2: 112 heroes per version; 4,080 / 4,373 abilities; 293 / 463 item rows (182 / 175 before hiding, see 4.2); 15 shops with 145 / 174 slots; 89 / 72 recipes with 183 / 158 components; 1,792 build rows (6.78c / 6.83se); plus 12,432 matchup rows per version. Total well under 1 GB; fine for MySQL on a 1 GB droplet.

---

## 7. Data import pipeline

### 7.1 Command
```
php artisan dota:import {--path=} {--game-version=*} {--dry-run}
```
* `--game-version` (not `--version`, which Symfony Console reserves).
* Reads `APP-DATA-MANIFEST.json` and checks every file's SHA-256 first. It stops on any mismatch.
* Runs inside one DB transaction per game version: delete that version's knowledge rows -> insert fresh -> commit. A failed import leaves the previous data in place.
* Order: game version -> sources -> heroes -> abilities -> items -> shops -> recipes -> builds -> build claims -> situational rules -> item usage -> matchups -> mechanics -> engine config -> version changes.
* Copies icons from `00-ASSETS/icons/` (heroes, items, abilities, attributes) to `public/icons/` and stores `icon_path`.
* Data rules found in M2:
  * duplicate item ids (6.78c: 24 objects listed twice in the script item table) are merged; `sold_at` is the union; other differing fields raise a warning;
  * duplicate script-mechanics records (6.78c, 5 items) are merged; stated rules are combined;
  * the word "or" parsed as a component (6.83se Power Treads) is dropped and the listed alternatives become one `alt_group`;
  * an unresolved component is stored with `component_name` and `item_id = null`, plus a warning;
  * 6.78c INFO_ONLY shop slots go to `shops.data.info_slots`, not `shop_items`;
  * every object in `items.json` (and 6.83se `items-recipe-results.json`) is imported so all recipe and shop references resolve; `is_purchasable` comes from the icon index.
* M2 measurement (local): full import 21 s, peak memory 143 MB (well under the 512 MB CLI limit).
* Writes a `dataset_imports` row with counts. Clears caches.
* Bulk inserts in chunks (500 rows). Matchups are streamed per hero to stay inside memory on the 1 GB droplet (CLI `memory_limit` 512M).

### 7.2 File -> table mapping (per version)

| Package file | Table |
|---|---|
| `02-HERO-KNOWLEDGE/<v>/heroes.json`, `hero-profiles.json`, `hero-traits.json`, `hero-explanations.json`, `01-GAME-MECHANICS/<v>/hero-derived-stats.json` | `heroes` |
| `02-HERO-KNOWLEDGE/<v>/ability-database.json`, `01-GAME-MECHANICS/<v>/labelled-ability-values.json`, icon index `abilities{id}` | `abilities` |
| `02-HERO-KNOWLEDGE/<v>/heroes.json` -> `abilities[]` | `hero_abilities` |
| `02-HERO-KNOWLEDGE/<v>/skill-explanations.json` -> `abilities{id}.description`, `translation_status` | `abilities.description`, `abilities.translation_status` |
| icon index `attributes{STR,AGI,INT}` | copied icons only (paths in config) |
| `02-HERO-KNOWLEDGE/<v>/player-knowledge/heroes/*.json` | `hero_knowledge` |
| `03-ITEM-KNOWLEDGE/<v>/items.json` (+ 6.83se `items-recipe-results.json`), `player-knowledge/item-explanations.json`, `item-guide*.json`, `item-script-mechanics*.json`, `00-ASSETS/icons/icon-index-<v>.json` | `items` |
| `03-ITEM-KNOWLEDGE/<v>/shops.json` | `shops`, `shop_items` (inventory slots resolve via `item_id_candidates_by_name`) |
| 6.78c `recipes.json`; 6.83se `recipes-resolved.json` + `recipes-inherited.json` | `recipes`, `recipe_components` |
| `04-BUILD-KNOWLEDGE/<v>/complete-builds.json` | `hero_builds` |
| 6.78c `hero-builds/hero-builds-r3.json`; 6.83se `hero-builds/hero-builds-r2.json` | `hero_build_claims` |
| `04-BUILD-KNOWLEDGE/<v>/situational-items.json` | `situational_rules` |
| 6.78c `item-usage-index-r3.json`; 6.83se `item-usage-index.json`, item guide `good_for.groups` | `item_usage` |
| `04-BUILD-KNOWLEDGE/<v>/matchup-table.json` | `hero_matchups`, `heroes.matchup_summary` |
| `01-GAME-MECHANICS/<v>/formulas.json`, `gameplay-constants*.json`, `damage-tables.json` | `mechanics` |
| `04-BUILD-KNOWLEDGE/in-game-recommendation/ingame-rules.json` | `engine_configs` |
| `05-VERIFICATION/6.83se/version-diff-6.78c-to-6.83se.json` | `version_changes` |
| `05-VERIFICATION/source-registry.md`, `phase-9/phase-9-sources.json`, 6.78c `player-knowledge/sources.json` (124) | `sources` |

The exact field mapping is written per importer class and checked against `data-dictionary.md` during implementation.

### 7.3 Sample data
`database/sample-data/` in the public repo: a mini package of 4 heroes with complete builds (4/3/3/6), about 35 items and 2 shops for one version, regenerated by a dev command `dota:make-sample`, in the same file layout, so `dota:import --path=database/sample-data` gives a working demo and the test suite does not need the full data.

---

## 8. Core algorithms

### 8.1 In-game recommendation engine (PHP)
* **Spec:** `04-BUILD-KNOWLEDGE/in-game-recommendation/in-game-recommendation.md`. All numbers come from `engine_configs.ingame_rules` (decoded from the stored text so key order is kept); none are hard-coded.
* **Ported from** the Python reference engine. Classes in `app/Domain/Recommendation/`:
  1. `BaseBuildLoader`: copy the hero's phase build (4/3/3/6).
  2. `ThreatProfiler`: for each threat rule, count enemies that bring it (hook list, else traits), add the matchup weight and personal adjustment, keep threats above the threshold.
  3. `AnswerItemPicker`: one answer item per threat, scored by fit (own claim > hero-group share > generic) and role budget; team ownership (supports carry wards) and personal answers (Dust).
  4. `PhasePlacer`: phase by cost and urgency; move earlier or replace the most replaceable item (TEMPLATE -> AI_BUILD -> ... -> OWN_CLAIM); never replace first boots; own claims only replaced in LATE; refill so no phase is short.
  5. `ConfidenceScorer`: threat basis x rule status x item category status x fit -> HIGH / MEDIUM / LOW.
* **Output DTO:** threats, build (phase -> items with reason `{my,en}`, confidence, refs), dropped, team_notes, complete.
* **Correctness:** Pest tests load `examples-<v>.json` (12 lineups per version) and assert the same item lists as the reference engine.
* **Performance:** loads the version's builds, rules and item data once per request; under 50 ms expected.

### 8.2 Simulator (browser)
* `useSimulator(hero, level, items)` composable.
* Hero base values for the chosen level come from `derived_stats`.
* Item bonuses are summed from `stats.stat_bonuses`. Strength/Agility/Intelligence bonuses are converted with the version's constants (for example HP per Strength), and the totals are recomputed with the formulas in `mechanics.formulas` (armor reduction `0.06*a / (1 + 0.06*a)`, attack speed, damage).
* Abilities and stated rules are listed, not modelled. Unique-effect stacking is flagged from `stated_rules`.
* Unit tests (Vitest) compare a few hero + item cases with values computed from the package formulas.

### 8.3 Matchups
* Read only: `hero_matchups` per pair and `heroes.matchup_summary`.
* Reason text is rendered from the stored lines or from the rule templates in `matchup-table.json` -> `rules[]`.
* Score bands come from the file's `score_scale`.

---

## 9. Routes and pages

Middleware column: what the route group applies. Every registered-only controller action **also** calls its Gate/Policy (section 3.2).

| URL | Page (Inertia) | Middleware | Gate / Policy |
|---|---|---|---|
| `/` | Home: search box, entry to the modes | - | - |
| `/heroes` | Heroes/Index | - | - |
| `/heroes/{code}` | Heroes/Show (Overview, Stats, Skills, Matchups, Tips + simulator) | - | - |
| `/heroes/{code}/builds` | Heroes/Builds (same layout, Builds tab active) | `auth`, `verified` | `view-build-recommendations` |
| `/items` | Items/Index | - | - |
| `/items/{code}` | Items/Show (recipe tree) | - | - |
| `/match` | Match/Builder | `auth`, `verified` | `use-match-mode` |
| `POST /match/recommend` | returns result to Match/Builder | `auth`, `verified`, `throttle` | `use-match-mode` |
| `/compare` | Compare/Show | `auth`, `verified` | `compare-heroes` |
| `POST /feedback` | (modal submit) | `auth`, `verified`, `throttle` | `FeedbackPolicy::create` |
| `/admin` | Admin/Stats | `auth`, `can:access-admin` | `access-admin` |
| `/admin/feedback`, `PATCH /admin/feedback/{id}` | Admin/Feedback | `auth`, `can:access-admin` | `FeedbackPolicy::viewAny` / `update` |
| `/login`, `/register`, `/forgot-password`, `/verify-email` | Breeze auth pages | `guest` / `auth` | - |
| `/auth/google/redirect`, `/auth/google/callback` | Socialite | `guest` | - |
| `/settings` | Profile, language, version, password | `auth` | - |
| `POST /preferences` | Set locale / version (session or user) | - | - |
| `GET /api/heroes`, `GET /api/items` | JSON for pickers / search (version scoped) | `throttle` | - |

Guest flow example: guest opens `/match` -> `auth` stores the URL and redirects to `/login` (with a "Sign up" link) -> after login/registration and verification -> back to `/match`.

---

## 10. UI / UX

### 10.1 Layout
* Header: logo, Heroes, Items, Match, Compare, language toggle, version select, account menu.
* Mobile: bottom navigation (Heroes / Items / Match / Account), full-screen pickers, tabs that scroll sideways, and a bottom-sheet simulator.
* Dark theme by default (game-like). Icons at 64 px, lazy loaded.

### 10.2 Language
* `vue-i18n` with `lang/my.json` and `lang/en.json` for UI text.
* A helper `tr(field)` picks `field.my` or `field.en`, falling back to English when Burmese is missing, and marks untranslated text (map tips, tooltips).
* Burmese font: Noto Sans Myanmar (web font, `font-display: swap`).

### 10.3 Status display
* Small badge per claim, using the status names from the data: VERIFIED, STRONGLY_SUPPORTED, PROVISIONAL, PARTIALLY_VERIFIED, UNVERIFIED (16 6.83se recipes: tooltip evidence only), CONFLICTED, INHERITED, UNKNOWN.
* Generated content (explanations, matchups, match mode) shows a short "derived / not in-game verified" note.
* Confidence labels in match mode: HIGH / MEDIUM / LOW with a tooltip explaining what they mean.

### 10.4 Empty and error states
* Match mode can never return an empty build (engine guarantee). If the engine fails, the page shows the base phase build with a notice.
* Items marked CONFLICTED (6.83se Glimmer Cape) show a notice.

### 10.5 Locked features
* Registered-only tabs, menu entries and the feedback flag stay visible to guests with a small lock icon and "Sign up to use" tooltip, so guests know the feature exists.
* Clicking them is a normal link to the protected URL; the server redirect (section 3.2) does the rest.

---

## 11. Security and privacy
* HTTPS only (Let's Encrypt); secure, HttpOnly, SameSite cookies; CSRF via Laravel.
* Passwords hashed (bcrypt / argon2); email verification for email sign-ups; Google sign-ups count as verified.
* Access: route middleware plus Gates/Policies on every registered-only and admin action (section 3.2); protected data is never sent in a guest page's props.
* Rate limits: login, register, `POST /match/recommend`, `POST /feedback`, `/api/*` search.
* Feedback comments are stored as plain text and escaped on display (Vue default); no HTML or file uploads.
* Data files live in `storage/app/` (not web-served); only icons are copied to `public/icons/`.
* Personal data: name, email, Google id, avatar, locale, last login, and the feedback a user sends. No tracking of play behaviour in MVP. A short privacy note page explains this.
* Secrets in `.env` only; `.env`, data and icons are excluded from git.

---

## 12. Deployment and operations

### 12.1 Server
* DigitalOcean droplet $6 (1 vCPU, 1 GB RAM), Ubuntu LTS, 2 GB swap.
* Nginx, PHP-FPM (current PHP 8.x), MySQL 8 (tuned for low memory), Node only for builds, Certbot.
* Domain: the owner's existing domain, set via `APP_URL` and the Nginx config on the server (not in the repo). HTTPS is required for the PWA and for Google login.

### 12.2 Deploy script (`deploy.sh` on the server)
1. `git pull`.
2. `composer install --no-dev -o`.
3. `npm ci && npm run build`. If the 1 GB server cannot build, build in GitHub Actions and upload the assets instead.
4. `php artisan migrate --force`.
5. `config:cache route:cache view:cache`.
6. Reload PHP-FPM.

### 12.3 Data update
On the owner's machine:
```
rsync -avz --delete <local KNOWLEDGE_DATA folder>/ user@SERVER:/var/www/dota-app/storage/app/KNOWLEDGE_DATA/
```
Then on the server: `php artisan dota:import`. The import is transactional, so the site keeps working during it.

### 12.4 Backups
* Daily `mysqldump` of user tables (knowledge tables can always be re-imported), kept for 7 days, copied off the droplet.
* The full data package is backed up privately by the owner (private repo or cloud drive).

### 12.5 Monitoring
* Laravel log with daily rotation, plus an uptime check (free external monitor).

---

## 13. Testing strategy (Pest)

| Area | Tests |
|---|---|
| Import | Sample data imports; counts match the manifest; re-running gives the same counts; a hash mismatch aborts the import |
| Engine | 12 + 12 example lineups give the expected phase lists; every result is complete (4/3/3/6); unknown hero ids are rejected |
| Access | Guest can open hero/item pages; guest is redirected to `/login` from `/heroes/{code}/builds`, `/match`, `/compare`, `POST /feedback`, and lands back on the requested page after login; unverified user is redirected to `/verify-email`; non-admin gets 403 on `/admin`; each Gate/Policy is unit tested and also denies when called directly without middleware |
| Feedback | Verified user can submit; context snapshot saved; rate limit hit after 10/hour; admin can change status; feedback rows survive `dota:import` |
| Auth | Register, verify, login, Google callback (mocked), account linking |
| Version scope | A query in 6.78c never returns 6.83se rows |
| Simulator (Vitest) | Totals for sample hero + items match the formula results |

CI: GitHub Actions runs Pest (sample data) and Vitest on every push.

---

## 14. Development workflow and roadmap

### 14.1 Workflow
* Public GitHub repo, `main` always deployable, feature branches with PRs (self-review), conventional commit messages.
* Each milestone ends with tests passing and a short demo.
* Code is written at production quality from the start. New topics (PWA, recommendation engine port, matchup data) come with short explanations as they are built.

### 14.2 Milestones

| # | Milestone | Done when |
|---|---|---|
| M1 | Project setup: Laravel + Breeze (Vue/Inertia) + Tailwind, i18n, layout, version/locale middleware | App runs locally with the language and version switch |
| M2 | Schema + `dota:import` + sample data | Full data imports locally; import tests pass |
| M3 | Hero mode (list, detail tabs, matchup highlights) + Item mode (list, detail, recipe tree, shops) | Guest can browse both versions in both languages; Builds tab shows locked state |
| M4 | Simulator | Item add/remove updates totals on desktop and mobile |
| M5 | Recommendation engine (PHP) + Match mode UI + Compare tool | Engine example tests pass; match page works on mobile |
| M6 | Google login, Gates/Policies, feedback (button, form, admin inbox), admin stats, rate limits, privacy page | Access and feedback tests pass |
| M7 | PWA + mobile polish | Installable from Chrome on desktop and Android |
| M8 | Server setup, deploy script, data upload, HTTPS, backups | Public site live |

---

## 15. Risks and limitations

| Risk | Impact | Mitigation |
|---|---|---|
| **Icon copyright** - icons are Blizzard / DotA map art, shown on a public site | Takedown request; must remove icons | Icons kept out of the public repo; attribution page; a fallback to letter placeholders can be switched on by config |
| Knowledge is not in-game verified; matchup scores are mostly rule-derived | Wrong advice in some games | Status badges, confidence labels, "derived" notes |
| Burmese text has no native review | Awkward wording | Phrase table can be fixed and re-imported; feedback link |
| 1 GB droplet | Slow builds, MySQL memory pressure | Swap, build in CI if needed, cache catalog queries, resize the droplet later |
| 6.83se logic lives in a DLL; some data INHERITED from 6.78c | Some 6.83se details may differ | INHERITED badge; version diff shown |
| Open registration | Spam accounts / spam feedback | Email verification required before feedback, rate limits, optional captcha later |
| Burmese skill descriptions are machine-translated map text (numbers checked, style approved on a sample, no native review); no Active / Passive / Aura type | Awkward wording in places | "Translated" note, English tooltip toggle, feedback flag on each skill; fixes go into the data and are re-imported |
| Data package changes shape | Import breaks | Manifest hash check, importer tests on sample data, versioned `dataset_imports` |

---

## 16. Decisions log and open decisions

### 16.1 Resolved in v0.2

| # | Question | Decision |
|---|---|---|
| O1 | What guests see | Guests see every tab and menu entry. Registered-only pages and actions redirect to login/register. Protected by route middleware **and** Gates/Policies |
| O2 | Domain | Owner's existing domain; not written in the repo |
| O3 | App name | `DotA_Smart_Guide` |
| O4 | Email verification before registered-only features | Yes (`verified` middleware + Gates) |
| O5 | Credits page | Later |
| O6 | 6.78c non-standard items | Not in MVP (confirmed) |
| O7 | Feedback | In-context flag button -> prefilled form; registered (verified) users only; admin inbox |

### 16.2 Resolved in v1.1
| # | Question | Decision |
|---|---|---|
| D1-D4 (M2) | Item rows, sources, sample size, version list | Import every item object with `is_purchasable`; add `sources.json`; ~35 sample items + `dota:make-sample`; `config/dota.php` until M3 |
| - | Schema changes made in M2 | Accepted; written into section 6.2 and 7 |
| O8 | Feedback when a user deletes the account | `nullOnDelete`: the report is kept, `user_id` becomes null (M2 cascade to be changed) |
| O9 | Active / Passive / Aura label on skills | Not in MVP. Later: inferred label with an "inferred" badge |
| O10 | Recipe scrolls in the item list | Not listed; shown in the recipe tree with their cost (4.2) |
| O11 | Burmese skill descriptions | Changed in v1.3: in the MVP. Descriptive part of each skill translated (556 unique texts, 450 skills per version); per-level lines stay English |
| - | Diffusal Blade shown as a basic item with no price (6.83se) | Data error: helper object I0EX was in the item list. Fixed in data package r4 (`KNOWLEDGE_DATA` 2026-12-13); re-import |

### 16.3 Resolved in v1.2
| # | Question | Decision |
|---|---|---|
| - | Missing skill icons and stand-in attribute icons | Fixed in data package icons r5 (the owner saved the icons from Warcraft Wiki); re-import |
| - | `engine_configs.data` column type (M5) | LONGTEXT instead of JSON, so the rule file keeps its key order |

### 16.4 Resolved in v1.3
| # | Question | Decision |
|---|---|---|
| O11 (changed) | Burmese skill descriptions now or later | Now: data package `skill-explanations.json` (2026-12-13); Skills tab shows it |

### 16.5 Still open
None. New questions found during implementation will be added here.
