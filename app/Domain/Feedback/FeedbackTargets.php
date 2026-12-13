<?php

namespace App\Domain\Feedback;

use App\Domain\Catalog\HeroPresenter;
use App\Models\Ability;
use App\Models\EngineConfig;
use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;

/**
 * What a feedback target code points at, in one map version.
 */
final readonly class FeedbackTargets
{
    private const array BUILD_PHASES = ['START', 'EARLY', 'CORE', 'LATE'];

    public function __construct(private HeroPresenter $heroes) {}

    /**
     * A readable name of the target, or null when the version has no such
     * target.
     */
    public function name(GameVersion $version, string $type, string $code): ?string
    {
        return match ($type) {
            'hero', 'hero_stats', 'simulator' => $this->hero($version, $code)?->name,
            'ability' => $this->ability($version, $code),
            'item', 'recipe', 'match_item' => $this->item($version, $code),
            'build_item' => $this->buildItem($version, $code),
            'matchup' => $this->matchup($version, $code),
            'match_threat' => $this->threat($code),
            default => null,
        };
    }

    private function hero(GameVersion $version, string $code): ?Hero
    {
        return Hero::query()->forVersion($version)->where('hero_code', $code)->first();
    }

    private function ability(GameVersion $version, string $code): ?string
    {
        $ability = Ability::query()->forVersion($version)->where('ability_code', $code)->first();

        return $ability === null ? null : ($ability->name ?? $code);
    }

    private function item(GameVersion $version, string $code): ?string
    {
        return Item::query()->forVersion($version)->where('item_code', $code)->first()?->name;
    }

    /** Code form: hero/phase/position, for example Ewar/CORE/2. */
    private function buildItem(GameVersion $version, string $code): ?string
    {
        $parts = explode('/', $code);

        if (count($parts) !== 3 || ! in_array($parts[1], self::BUILD_PHASES, true) || ! ctype_digit($parts[2])) {
            return null;
        }

        $hero = $this->hero($version, $parts[0]);
        $item = $hero === null ? null : ($this->heroes->builds($hero)[$parts[1]][(int) $parts[2]] ?? null);

        return $item === null ? null : "{$hero->name} · {$parts[1]} · {$item['name']}";
    }

    /** Code form: hero/other hero. */
    private function matchup(GameVersion $version, string $code): ?string
    {
        $parts = explode('/', $code);

        if (count($parts) !== 2) {
            return null;
        }

        $hero = $this->hero($version, $parts[0]);
        $other = $this->hero($version, $parts[1]);

        return $hero === null || $other === null ? null : "{$hero->name} vs {$other->name}";
    }

    private function threat(string $code): ?string
    {
        $rules = EngineConfig::query()->where('key', EngineConfig::INGAME_RULES)->first()?->data;

        return isset($rules['threats'][$code]) ? $code : null;
    }
}
