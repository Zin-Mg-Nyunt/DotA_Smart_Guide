<?php

namespace App\Domain\Catalog;

use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;
use App\Models\Mechanic;
use App\Models\Recipe;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Data the browser simulator needs (HLD 8.2): the version's gameplay
 * constants, one hero's stored base values and the effects of the listed
 * items. The maths itself runs in resources/js/lib/simulator.ts.
 */
final readonly class SimulatorData
{
    /** Simulator constant => key in gameplay-constants-resolved.json. */
    private const array CONSTANTS = [
        'strHitPoints' => 'StrHitPointBonus',
        'intMana' => 'IntManaBonus',
        'strRegen' => 'StrRegenBonus',
        'intRegen' => 'IntRegenBonus',
        'agiArmorBase' => 'AgiDefenseBase',
        'agiArmor' => 'AgiDefenseBonus',
        'agiAttackSpeed' => 'AgiAttackSpeedBonus',
        'primaryDamage' => 'StrAttackBonus',
        'armorFactor' => 'DefenseArmor',
        'agiMoveSpeed' => 'AgiMoveBonus',
        'minMoveSpeed' => 'MinUnitSpeed',
        'maxMoveSpeed' => 'MaxUnitSpeed',
        'maxLevel' => 'MaxHeroLevel',
    ];

    /** Formula with the attack-speed limits ("-80% <= IAS <= +400%"). */
    private const string ATTACK_SPEED_LIMITS = 'F-08';

    /** Unique-effect group => pattern on an item's stated rules. */
    private const array UNIQUE_GROUPS = [
        'orb' => '/orb effects? do not stack|\(orb\b|^orb effect$/i',
        'bash' => '/bash passives|chance to bash/i',
    ];

    public function __construct(private DatasetRevision $revision) {}

    /**
     * @return array<string, float|int>|null null when the version lacks a constant
     */
    public function constants(GameVersion|int $version): ?array
    {
        $id = $version instanceof GameVersion ? $version->id : $version;

        return Cache::rememberForever(
            "simulator:constants:{$id}:{$this->revision->current()}",
            fn (): ?array => $this->readConstants($id),
        );
    }

    /**
     * Stored base values of the hero (hero-derived-stats.json inputs).
     *
     * @return array<string, mixed>|null null when the hero has no derived stats
     */
    public function hero(Hero $hero): ?array
    {
        $inputs = $hero->derived_stats['inputs'] ?? null;

        if (! is_array($inputs) || ! isset($inputs['stats'], $inputs['attack'])) {
            return null;
        }

        $stats = $inputs['stats'];
        $attack = $inputs['attack'];
        $number = fn (mixed $value): ?float => is_numeric($value) ? (float) $value : null;

        return [
            'primary' => $hero->derived_stats['primary'] ?? $hero->primary_attribute,
            'attributes' => [
                'STR' => ['base' => $number($stats['STR'] ?? null) ?? 0.0, 'gain' => $number($stats['STRplus'] ?? null) ?? 0.0],
                'AGI' => ['base' => $number($stats['AGI'] ?? null) ?? 0.0, 'gain' => $number($stats['AGIplus'] ?? null) ?? 0.0],
                'INT' => ['base' => $number($stats['INT'] ?? null) ?? 0.0, 'gain' => $number($stats['INTplus'] ?? null) ?? 0.0],
            ],
            'hp' => $number($stats['HP'] ?? null) ?? 0.0,
            'mana' => $number($inputs['manaN'] ?? null),
            'hpRegen' => $number($stats['regenHP'] ?? null) ?? 0.0,
            'manaRegen' => $number($stats['regenMana'] ?? null) ?? 0.0,
            'armor' => $number($stats['def'] ?? null),
            'damageBase' => $number($attack['dmgplus1'] ?? null) ?? 0.0,
            'dice' => $number($attack['dice1'] ?? null) ?? 0.0,
            'sides' => $number($attack['sides1'] ?? null) ?? 0.0,
            'attackCooldown' => $number($attack['cool1'] ?? null) ?? 0.0,
            'moveSpeed' => $number($hero->base_stats['stats']['spd'] ?? null),
        ];
    }

    /**
     * Effects of every listed item of the version.
     *
     * @return list<array<string, mixed>>
     */
    public function items(GameVersion|int $version): array
    {
        $id = $version instanceof GameVersion ? $version->id : $version;

        return Cache::rememberForever(
            "simulator:items:{$id}:{$this->revision->current()}",
            fn (): array => $this->readItems($id),
        );
    }

    /** @return array<string, float|int>|null */
    private function readConstants(int $versionId): ?array
    {
        $data = Mechanic::query()->forVersion($versionId)->where('key', 'constants_resolved')->value('data');
        $values = is_array($data) ? ($data['constants'] ?? []) : [];
        $result = [];

        foreach (self::CONSTANTS as $name => $key) {
            $value = $values[$key]['value'] ?? null;

            if (! is_numeric($value)) {
                return null;
            }

            $result[$name] = $name === 'maxLevel' ? (int) $value : (float) $value;
        }

        $limits = $this->attackSpeedLimits($versionId);

        return $limits === null ? null : [...$result, ...$limits];
    }

    /** @return array{minAttackSpeed: float, maxAttackSpeed: float}|null */
    private function attackSpeedLimits(int $versionId): ?array
    {
        $data = Mechanic::query()->forVersion($versionId)->where('key', 'formulas')->value('data');
        $expression = '';

        foreach (is_array($data) ? ($data['formulas'] ?? []) : [] as $formula) {
            if (is_array($formula) && ($formula['id'] ?? null) === self::ATTACK_SPEED_LIMITS) {
                $expression = (string) ($formula['expression'] ?? '');
            }
        }

        if (preg_match_all('/([+-]?\d+(?:\.\d+)?)\s*%/', $expression, $matches) !== 2) {
            return null;
        }

        [$first, $second] = array_map(fn (string $percent): float => (float) $percent / 100, $matches[1]);

        return ['minAttackSpeed' => min($first, $second), 'maxAttackSpeed' => max($first, $second)];
    }

    /** @return list<array<string, mixed>> */
    private function readItems(int $versionId): array
    {
        $scrollRules = $this->scrollRules($versionId);

        return array_values(Item::query()
            ->forVersion($versionId)
            ->listed()
            ->where('kind', Item::KIND_ITEM)
            ->orderBy('cost')
            ->orderBy('name')
            ->get()
            ->map(function (Item $item) use ($scrollRules): array {
                $effects = $item->stats['value'] ?? [];
                $rules = $this->rules([...($effects['stated_rules'] ?? []), ...($scrollRules[$item->id] ?? [])]);

                return [
                    'code' => $item->item_code,
                    'name' => $item->name,
                    'cost' => $item->cost,
                    'icon' => $item->iconUrl(),
                    'status' => $item->stats['knowledge_status'] ?? null,
                    'bonuses' => $this->bonuses($effects['stat_bonuses'] ?? []),
                    'abilities' => array_values(array_map(fn (array $ability): array => [
                        'name' => GameText::clean($ability['name'] ?? null),
                        'cooldown' => $ability['cooldown_s'] ?? null,
                        'duration' => $ability['duration_s'] ?? null,
                    ], $effects['abilities'] ?? [])),
                    'rules' => $rules,
                    'unique' => $this->uniqueGroups($rules),
                    'scriptHandled' => ($effects['script_handled'] ?? null) === true,
                    'tooltip' => GameText::clean($effects['tooltip'] ?? null) ?? GameText::clean($item->tooltip_en),
                ];
            })
            ->all());
    }

    /**
     * Stated rules of each result's recipe scroll: the map often writes the
     * stacking note on the scroll only. 6.78c links the scroll; 6.83se names
     * it "<result> Recipe".
     *
     * @return array<int, list<mixed>>
     */
    private function scrollRules(int $versionId): array
    {
        /** @var Collection<int, Item> $scrolls */
        $scrolls = Item::query()->forVersion($versionId)->where('kind', Item::KIND_RECIPE)->get()->keyBy('id');
        $byName = $scrolls->keyBy('name');
        $result = [];

        $recipes = Recipe::query()->forVersion($versionId)->with('result:id,name')->get();

        foreach ($recipes as $recipe) {
            $scroll = $recipe->scroll_item_id !== null
                ? $scrolls->get($recipe->scroll_item_id)
                : $byName->get(($recipe->result->name ?? '').' Recipe');

            if ($scroll !== null) {
                $result[$recipe->result_item_id] = array_values([
                    ...($result[$recipe->result_item_id] ?? []),
                    ...($scroll->stats['value']['stated_rules'] ?? []),
                ]);
            }
        }

        return $result;
    }

    /**
     * @param  array<array-key, mixed>  $rules
     * @return list<string>
     */
    private function rules(array $rules): array
    {
        $texts = [];

        foreach ($rules as $rule) {
            $text = GameText::clean(is_array($rule) ? ($rule['text'] ?? null) : $rule);

            if ($text !== null) {
                $texts[$text] = true;
            }
        }

        return array_keys($texts);
    }

    /**
     * @param  list<string>  $rules
     * @return list<string>
     */
    private function uniqueGroups(array $rules): array
    {
        return array_keys(array_filter(
            self::UNIQUE_GROUPS,
            fn (string $pattern): bool => preg_grep($pattern, $rules) !== [],
        ));
    }

    /**
     * @param  array<array-key, mixed>  $bonuses
     * @return array<string, float>
     */
    private function bonuses(array $bonuses): array
    {
        $result = [];

        foreach ($bonuses as $stat => $value) {
            if (is_numeric($value) && (float) $value !== 0.0) {
                $result[(string) $stat] = (float) $value;
            }
        }

        return $result;
    }
}
