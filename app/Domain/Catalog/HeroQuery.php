<?php

namespace App\Domain\Catalog;

use App\Models\GameVersion;
use App\Models\Hero;
use Illuminate\Support\Facades\Cache;

/**
 * Hero lookups, always scoped to one map version.
 */
final readonly class HeroQuery
{
    public function __construct(private DatasetRevision $revision) {}

    /**
     * The hero list (about 112 light rows), filtered in the browser.
     *
     * @return list<array<string, mixed>>
     */
    public function list(GameVersion $version): array
    {
        return Cache::rememberForever(
            "catalog:heroes:{$version->id}:{$this->revision->current()}",
            fn (): array => array_values(Hero::query()
                ->forVersion($version)
                ->orderBy('name')
                ->get(['id', 'hero_code', 'name', 'faction', 'aliases', 'primary_attribute', 'attack_type', 'roles', 'icon_path'])
                ->map(fn (Hero $hero): array => [
                    'code' => $hero->hero_code,
                    'name' => $hero->name,
                    'aliases' => $hero->aliases,
                    'attribute' => $hero->primary_attribute,
                    'attackType' => $hero->attack_type,
                    'faction' => $hero->faction,
                    'roles' => array_map(
                        fn (array $role): array => ['en' => $role['en'] ?? '', 'my' => $role['my'] ?? null],
                        $hero->roles ?? [],
                    ),
                    'icon' => $hero->iconUrl(),
                ])
                ->all()),
        );
    }

    public function findOrFail(?GameVersion $version, string $code): Hero
    {
        abort_if($version === null, 404);

        return Hero::query()->forVersion($version)->where('hero_code', $code)->firstOrFail();
    }
}
