<?php

namespace App\Domain\Recommendation;

use App\Models\EngineConfig;
use RuntimeException;

/**
 * The imported ingame-rules.json. Every threshold, weight and table of the
 * engine is read from here; none is written in code.
 */
final readonly class EngineRules
{
    /** @param  array<string, mixed>  $data */
    public function __construct(public array $data) {}

    public static function load(): self
    {
        $data = EngineConfig::query()->where('key', EngineConfig::INGAME_RULES)->value('data');

        if (! is_array($data)) {
            throw new RuntimeException('engine_configs has no ingame_rules: run dota:import.');
        }

        return new self($data);
    }

    /** @return array<string, array<string, mixed>> threat => settings, in file order */
    public function threats(): array
    {
        return $this->data['threats'];
    }

    /** @return list<string> */
    public function phaseOrder(): array
    {
        return $this->data['phase_order'];
    }

    public function target(string $phase): int
    {
        return (int) $this->data['targets'][$phase];
    }

    public function phaseIndex(string $phase): int
    {
        return (int) array_search($phase, $this->phaseOrder(), true);
    }

    public function weight(string $key): float
    {
        return (float) $this->data['weights'][$key];
    }

    /** @return array<string, mixed> */
    public function roleCost(string $role): array
    {
        return $this->data['role_cost'][$role];
    }

    /** @return list<string> */
    public function list(string $key): array
    {
        return array_values($this->data[$key] ?? []);
    }

    /** @return array<string, mixed> */
    public function table(string $key): array
    {
        return $this->data[$key] ?? [];
    }
}
