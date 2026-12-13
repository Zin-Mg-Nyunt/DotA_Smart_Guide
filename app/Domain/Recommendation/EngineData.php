<?php

namespace App\Domain\Recommendation;

/**
 * Everything the engine reads for one map version, loaded once and cached
 * (see EngineDataLoader). Heroes and items are keyed by their data codes.
 */
final readonly class EngineData
{
    /**
     * @param  array<string, array{name: string, primary: string, traits: array<string, array<string, mixed>>, roles: list<string>}>  $heroes
     * @param  array<string, array<string, float>>  $matchups  me => enemy => score
     * @param  array<string, array<string, list<array<string, mixed>>>>  $builds  hero => phase => base items
     * @param  array<string, array<string, array{claim_id: string, phase: string|null, status: string|null}>>  $ownClaims  hero => item => first FOR claim
     * @param  array<string, array{claim_id: string, status: string|null, answer_items: array<string, list<array<string, mixed>>>, hook: array<string, string>}>  $threatRules
     * @param  array<string, array{name: string, cost: int, groups: array<string, float>}>  $items  items with an explanation
     */
    public function __construct(
        public string $version,
        public array $heroes,
        public array $matchups,
        public array $builds,
        public array $ownClaims,
        public array $threatRules,
        public array $items,
    ) {}

    public function hasHero(string $code): bool
    {
        return isset($this->heroes[$code], $this->builds[$code]);
    }

    public function heroName(string $code): string
    {
        return $this->heroes[$code]['name'];
    }

    public function hasTrait(string $hero, string $trait): bool
    {
        return isset($this->heroes[$hero]['traits'][$trait]);
    }

    /** @return array<string, mixed> */
    public function trait(string $hero, string $trait): array
    {
        return $this->heroes[$hero]['traits'][$trait];
    }

    /** Attribute and attack group, e.g. "ATTR_ATTACK:AGI_MELEE". */
    public function group(string $hero): string
    {
        return sprintf(
            'ATTR_ATTACK:%s_%s',
            $this->heroes[$hero]['primary'],
            $this->hasTrait($hero, 'RANGED') ? 'RANGED' : 'MELEE',
        );
    }

    /** SUPPORT, CORE or FLEX, from the hero's roles. */
    public function role(string $hero): string
    {
        $roles = $this->heroes[$hero]['roles'];
        $carry = array_intersect($roles, ['Carry', 'Semi-Carry']) !== [];

        if (in_array('Support', $roles, true) && ! $carry) {
            return 'SUPPORT';
        }

        return $carry || $this->hasTrait($hero, 'PHYSICAL_CARRY') ? 'CORE' : 'FLEX';
    }

    public function itemCost(string $item): int
    {
        return $this->items[$item]['cost'] ?? 0;
    }

    public function itemName(string $item): string
    {
        return $this->items[$item]['name'] ?? $item;
    }
}
