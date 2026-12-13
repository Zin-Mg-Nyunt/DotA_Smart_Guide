<?php

namespace App\Import;

/**
 * Where each kind of data lives for one map version. The two version folders
 * hold the same kinds of data, but some file names differ (revision suffixes,
 * inherited files), so the mapping is written out here.
 */
final readonly class VersionLayout
{
    public const string V678C = '6.78c-ai-1.4e';

    public const string V683SE = '6.83se';

    /** @var array<string, array<string, string|null>> */
    private const array FILES = [
        self::V678C => [
            'heroes' => '02-HERO-KNOWLEDGE/{v}/heroes.json',
            'hero_profiles' => '02-HERO-KNOWLEDGE/{v}/hero-profiles.json',
            'hero_traits' => '02-HERO-KNOWLEDGE/{v}/hero-traits.json',
            'hero_explanations' => '02-HERO-KNOWLEDGE/{v}/hero-explanations.json',
            'hero_derived_stats' => '01-GAME-MECHANICS/{v}/hero-derived-stats.json',
            'ability_database' => '02-HERO-KNOWLEDGE/{v}/ability-database.json',
            'labelled_ability_values' => '01-GAME-MECHANICS/{v}/labelled-ability-values.json',
            'skill_explanations' => '02-HERO-KNOWLEDGE/{v}/skill-explanations.json',
            'player_knowledge_heroes' => '02-HERO-KNOWLEDGE/{v}/player-knowledge/heroes',
            'items' => '03-ITEM-KNOWLEDGE/{v}/items.json',
            'items_recipe_results' => null,
            'item_explanations' => '03-ITEM-KNOWLEDGE/{v}/player-knowledge/item-explanations.json',
            'item_guide' => '03-ITEM-KNOWLEDGE/{v}/player-knowledge/item-guide.json',
            'item_script_mechanics' => '03-ITEM-KNOWLEDGE/{v}/item-script-mechanics.json',
            'shops' => '03-ITEM-KNOWLEDGE/{v}/shops.json',
            'recipes' => '03-ITEM-KNOWLEDGE/{v}/recipes.json',
            'recipes_resolved' => null,
            'recipes_inherited' => null,
            'complete_builds' => '04-BUILD-KNOWLEDGE/{v}/complete-builds.json',
            'hero_build_claims' => '04-BUILD-KNOWLEDGE/{v}/hero-builds/hero-builds-r3.json',
            'situational_items' => '04-BUILD-KNOWLEDGE/{v}/situational-items.json',
            'item_usage' => '03-ITEM-KNOWLEDGE/{v}/player-knowledge/item-usage-index-r3.json',
            'matchup_table' => '04-BUILD-KNOWLEDGE/{v}/matchup-table.json',
            'formulas' => '01-GAME-MECHANICS/{v}/formulas.json',
            'gameplay_constants' => '01-GAME-MECHANICS/{v}/gameplay-constants.json',
            'gameplay_constants_resolved' => '01-GAME-MECHANICS/{v}/gameplay-constants-resolved.json',
            'damage_tables' => '01-GAME-MECHANICS/{v}/damage-tables.json',
            'icon_index' => '00-ASSETS/icons/icon-index-{v}.json',
        ],
        self::V683SE => [
            'heroes' => '02-HERO-KNOWLEDGE/{v}/heroes.json',
            'hero_profiles' => '02-HERO-KNOWLEDGE/{v}/hero-profiles.json',
            'hero_traits' => '02-HERO-KNOWLEDGE/{v}/hero-traits.json',
            'hero_explanations' => '02-HERO-KNOWLEDGE/{v}/hero-explanations.json',
            'hero_derived_stats' => '01-GAME-MECHANICS/{v}/hero-derived-stats.json',
            'ability_database' => '02-HERO-KNOWLEDGE/{v}/ability-database.json',
            'labelled_ability_values' => '01-GAME-MECHANICS/{v}/labelled-ability-values.json',
            'skill_explanations' => '02-HERO-KNOWLEDGE/{v}/skill-explanations.json',
            'player_knowledge_heroes' => '02-HERO-KNOWLEDGE/{v}/player-knowledge/heroes',
            'items' => '03-ITEM-KNOWLEDGE/{v}/items.json',
            'items_recipe_results' => '03-ITEM-KNOWLEDGE/{v}/items-recipe-results.json',
            'item_explanations' => '03-ITEM-KNOWLEDGE/{v}/player-knowledge/item-explanations.json',
            'item_guide' => '03-ITEM-KNOWLEDGE/{v}/player-knowledge/item-guide-r2.json',
            'item_script_mechanics' => '03-ITEM-KNOWLEDGE/{v}/item-script-mechanics-inherited.json',
            'shops' => '03-ITEM-KNOWLEDGE/{v}/shops.json',
            'recipes' => null,
            'recipes_resolved' => '03-ITEM-KNOWLEDGE/{v}/recipes-resolved.json',
            'recipes_inherited' => '03-ITEM-KNOWLEDGE/{v}/recipes-inherited.json',
            'complete_builds' => '04-BUILD-KNOWLEDGE/{v}/complete-builds.json',
            'hero_build_claims' => '04-BUILD-KNOWLEDGE/{v}/hero-builds/hero-builds-r2.json',
            'situational_items' => '04-BUILD-KNOWLEDGE/{v}/situational-items.json',
            'item_usage' => '03-ITEM-KNOWLEDGE/{v}/player-knowledge/item-usage-index.json',
            'matchup_table' => '04-BUILD-KNOWLEDGE/{v}/matchup-table.json',
            'formulas' => '01-GAME-MECHANICS/{v}/formulas.json',
            'gameplay_constants' => '01-GAME-MECHANICS/{v}/gameplay-constants.json',
            'gameplay_constants_resolved' => '01-GAME-MECHANICS/{v}/gameplay-constants-resolved.json',
            'damage_tables' => '01-GAME-MECHANICS/{v}/damage-tables.json',
            'icon_index' => '00-ASSETS/icons/icon-index-{v}.json',
        ],
    ];

    /** Folder whose presence tells that a version is in the package. */
    private const string MARKER = '02-HERO-KNOWLEDGE/{v}';

    private function __construct(public string $version) {}

    public static function for(string $version): self
    {
        if (! isset(self::FILES[$version])) {
            throw new ImportException("Unknown map version: {$version}");
        }

        return new self($version);
    }

    /** @return list<string> */
    public static function knownVersions(): array
    {
        return array_keys(self::FILES);
    }

    public static function isPresentIn(DataPackage $package, string $version): bool
    {
        return $package->isDirectory(str_replace('{v}', $version, self::MARKER));
    }

    /**
     * Relative path of a data kind. Throws when the kind does not exist for
     * this version; use has() first for optional kinds.
     */
    public function path(string $kind): string
    {
        $path = self::FILES[$this->version][$kind] ?? null;

        if ($path === null) {
            throw new ImportException("No '{$kind}' file for version {$this->version}");
        }

        return str_replace('{v}', $this->version, $path);
    }

    public function has(string $kind): bool
    {
        return (self::FILES[$this->version][$kind] ?? null) !== null;
    }
}
