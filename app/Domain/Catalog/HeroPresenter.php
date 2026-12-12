<?php

namespace App\Domain\Catalog;

use App\Models\Ability;
use App\Models\Hero;
use App\Models\HeroBuild;
use App\Models\HeroMatchup;
use App\Models\Mechanic;

/**
 * Shapes one hero for the detail page. Only the fields the page shows are
 * sent; build data is produced separately and only for the Builds tab.
 */
final class HeroPresenter
{
    /** Level fields that are object-editor internals, not game values. */
    private const array HIDDEN_FIELDS = ['targs', 'BuffID', 'EfctID', 'UnitID'];

    private const string HIDDEN_MEANINGS = '/target type|options|art |order|buff|effect|targets|unit id/i';

    /** @return array<string, mixed> */
    public function header(Hero $hero): array
    {
        $first = $hero->derived_stats['levels'][0] ?? [];
        $base = $hero->base_stats;

        return [
            'code' => $hero->hero_code,
            'name' => $hero->name,
            'aliases' => $hero->aliases,
            'attribute' => $hero->primary_attribute,
            'attackType' => $hero->attack_type,
            'faction' => $hero->faction,
            'icon' => $hero->iconUrl(),
            'roles' => $hero->roles ?? [],
            'quickStats' => [
                'hp' => isset($first['max_hp']) ? (int) round($first['max_hp']) : null,
                'mana' => isset($first['max_mana']) ? (int) round($first['max_mana']) : null,
                'armor' => isset($first['armor']) ? round((float) $first['armor'], 1) : null,
                'damageMin' => isset($first['damage_min']) ? (int) round($first['damage_min']) : null,
                'damageMax' => isset($first['damage_max']) ? (int) round($first['damage_max']) : null,
                'range' => $base['attack']['rangeN1'] ?? null,
                'speed' => $base['stats']['spd'] ?? null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function overview(Hero $hero): array
    {
        $explanation = $hero->explanation ?? [];

        return [
            'status' => $explanation['knowledge_status'] ?? null,
            'summary' => $explanation['summary'] ?? null,
            'strengths' => $this->claims([...($explanation['strengths'] ?? []), ...($explanation['community_strengths'] ?? [])]),
            'weaknesses' => $this->claims([...($explanation['weaknesses'] ?? []), ...($explanation['community_weaknesses'] ?? [])]),
            'playstyle' => $this->claims($explanation['playstyle'] ?? []),
        ];
    }

    /**
     * @return array{primary: string, growth: array<string, mixed>, armorFactor: float|null, levels: list<array<string, mixed>>}
     */
    public function stats(Hero $hero): array
    {
        $stats = $hero->base_stats['stats'] ?? [];
        $factor = $this->armorFactor($hero->game_version_id);

        return [
            'primary' => $hero->primary_attribute,
            'growth' => [
                'STR' => $stats['STRplus'] ?? null,
                'AGI' => $stats['AGIplus'] ?? null,
                'INT' => $stats['INTplus'] ?? null,
            ],
            'armorFactor' => $factor,
            'levels' => array_map(fn (array $level): array => [
                'level' => $level['level'],
                'str' => $level['attributes_used']['STR'] ?? null,
                'agi' => $level['attributes_used']['AGI'] ?? null,
                'int' => $level['attributes_used']['INT'] ?? null,
                'hp' => (int) round($level['max_hp']),
                'mana' => (int) round($level['max_mana']),
                'armor' => round((float) $level['armor'], 2),
                'armorReduction' => $factor !== null && $level['armor'] >= 0
                    ? round($factor * $level['armor'] / (1 + $factor * $level['armor']) * 100, 1)
                    : null,
                'damageMin' => (int) round($level['damage_min']),
                'damageMax' => (int) round($level['damage_max']),
                'attacksPerSecond' => round((float) $level['attacks_per_second'], 3),
                'hpRegen' => round((float) $level['hp_regen'], 2),
                'manaRegen' => round((float) $level['mana_regen'], 2),
            ], array_values($hero->derived_stats['levels'] ?? [])),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function skills(Hero $hero): array
    {
        return array_values($hero->abilities
            ->map(fn (Ability $ability): array => [
                'code' => $ability->ability_code,
                'name' => GameText::clean($ability->name) ?? $ability->ability_code,
                'slot' => (int) $ability->getRelationValue('pivot')->getAttribute('slot_position'),
                'requiredLevel' => $ability->getRelationValue('pivot')->getAttribute('required_level'),
                'maxLevel' => $ability->getRelationValue('pivot')->getAttribute('max_level'),
                'hotkey' => GameText::first($ability->text['Hotkey'] ?? $ability->text['Researchhotkey'] ?? null),
                'status' => $ability->status,
                'description' => GameText::first($ability->text['Ubertip'] ?? $ability->text['Researchubertip'] ?? null),
                'values' => $this->levelValues($ability),
            ])
            ->all());
    }

    /**
     * @return array{countered_by: list<array<string, mixed>>, good_against: list<array<string, mixed>>, labels: array<string, string>}
     */
    public function matchups(Hero $hero): array
    {
        $summary = $hero->matchup_summary ?? [];
        $reasons = $summary['top_explain'] ?? [];
        $entries = [...($summary['countered_by'] ?? []), ...($summary['good_against'] ?? [])];
        $codes = array_column($entries, 'hero_id');

        $opponents = Hero::query()
            ->forVersion($hero->game_version_id)
            ->whereIn('hero_code', $codes)
            ->get(['id', 'hero_code', 'name', 'icon_path'])
            ->keyBy('hero_code');

        $labels = HeroMatchup::query()
            ->forVersion($hero->game_version_id)
            ->where('hero_id', $hero->id)
            ->whereIn('opponent_id', $opponents->pluck('id'))
            ->pluck('label', 'opponent_id');

        $rows = function (array $list) use ($opponents, $labels, $reasons): array {
            $result = [];

            foreach ($list as $entry) {
                $opponent = $opponents[$entry['hero_id']] ?? null;

                if ($opponent === null) {
                    continue;
                }

                $result[] = [
                    'code' => $opponent->hero_code,
                    'name' => $opponent->name,
                    'icon' => $opponent->iconUrl(),
                    'score' => $entry['score'],
                    'basis' => $entry['basis'] ?? null,
                    'label' => $labels[$opponent->id] ?? null,
                    'reasons' => [
                        'en' => $reasons[$opponent->hero_code]['en'] ?? [],
                        'my' => $reasons[$opponent->hero_code]['my'] ?? [],
                    ],
                ];
            }

            return $result;
        };

        $rules = Mechanic::query()->forVersion($hero->game_version_id)->where('key', 'matchup_rules')->value('data');

        return [
            'countered_by' => $rows($summary['countered_by'] ?? []),
            'good_against' => $rows($summary['good_against'] ?? []),
            'labels' => is_array($rules) ? ($rules['label_my'] ?? []) : [],
        ];
    }

    /**
     * In-map tips: English game text.
     *
     * @return list<array{text: string, status: string|null}>
     */
    public function tips(Hero $hero): array
    {
        $tips = $hero->knowledge->data['map_tips'] ?? [];

        if ($tips === []) {
            $tips = array_map(
                fn (array $tip): array => ['value' => $tip['en'] ?? null],
                $hero->explanation['map_tips'] ?? [],
            );
        }

        $result = [];
        foreach ($tips as $tip) {
            $text = GameText::clean($tip['value'] ?? null);

            if ($text !== null) {
                $result[] = ['text' => $text, 'status' => $tip['knowledge_status'] ?? null];
            }
        }

        return $result;
    }

    /**
     * Community lines by gameplay topic, as written in the data. Unknown
     * topics and repeats of the in-map tips are left out.
     *
     * @return list<array{topic: string, text: string, status: string|null}>
     */
    public function communityLines(Hero $hero): array
    {
        $result = [];

        foreach ($hero->knowledge->data['gameplay'] ?? [] as $topic => $claim) {
            $text = GameText::clean($claim['value'] ?? null);

            if ($text === null || $text === 'UNKNOWN' || str_starts_with($text, 'Map tip:')) {
                continue;
            }

            $result[] = ['topic' => (string) $topic, 'text' => $text, 'status' => $claim['knowledge_status'] ?? null];
        }

        return $result;
    }

    /**
     * The complete phase build. Registered users only: never put this in a
     * guest response.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function builds(Hero $hero): array
    {
        $rows = $hero->builds()->with('item')->orderBy('position')->get()->groupBy('phase');

        $result = [];
        foreach (HeroBuild::PHASES as $phase) {
            $result[$phase] = array_values(($rows[$phase] ?? collect())
                ->map(fn (HeroBuild $build): array => [
                    'code' => $build->item->item_code,
                    'name' => $build->item->name,
                    'cost' => $build->item->cost,
                    'icon' => $build->item->iconUrl(),
                    'listed' => $build->item->is_purchasable,
                    'source' => $build->source,
                    'status' => $build->knowledge_status,
                    'reason' => $build->reason,
                ])
                ->all());
        }

        return $result;
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $claims
     * @return list<array{en: string, my: string|null, status: string|null}>
     */
    private function claims(array $claims): array
    {
        return array_values(array_map(fn (array $claim): array => [
            'en' => (string) ($claim['en'] ?? ''),
            'my' => $claim['my'] ?? null,
            'status' => $claim['status'] ?? null,
        ], $claims));
    }

    private function armorFactor(int $gameVersionId): ?float
    {
        $data = Mechanic::query()->forVersion($gameVersionId)->where('key', 'constants_resolved')->value('data');
        $value = is_array($data) ? ($data['constants']['DefenseArmor']['value'] ?? null) : null;

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * Rows of the level table: one per meaningful value of the ability.
     *
     * @return list<array{label: string, values: list<mixed>}>
     */
    private function levelValues(Ability $ability): array
    {
        $rows = [];

        foreach ($ability->labelled_values['levels'] ?? [] as $index => $level) {
            foreach ($level['fields'] ?? [] as $key => $field) {
                $meaning = $field['meaning'] ?? null;

                if (! is_string($meaning) || in_array($key, self::HIDDEN_FIELDS, true) || preg_match(self::HIDDEN_MEANINGS, $meaning)) {
                    continue;
                }

                $rows[$meaning][$index] = $field['value'] ?? null;
            }
        }

        $count = count($ability->labelled_values['levels'] ?? []);
        $table = [];

        foreach ($rows as $label => $values) {
            if (array_filter($values, fn (mixed $value): bool => $value !== null && $value !== 0 && $value !== 0.0) === []) {
                continue;
            }

            $table[] = [
                'label' => str_replace([' - Normal', ' - Hero'], ['', ' (hero)'], $label),
                'values' => array_map(fn (int $level): mixed => $values[$level] ?? null, range(0, $count - 1)),
            ];
        }

        return $table;
    }
}
