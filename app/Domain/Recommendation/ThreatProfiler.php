<?php

namespace App\Domain\Recommendation;

/**
 * Step 1: which threats the enemy lineup brings, with a weight per threat.
 */
final class ThreatProfiler
{
    /**
     * @param  list<string>  $enemies
     * @return list<array{threat: string, weight: float, enemies: list<array<string, mixed>>, rule: string, rule_status: string|null}>
     */
    public function profile(EngineData $data, EngineRules $rules, string $me, array $enemies): array
    {
        $result = [];

        foreach ($rules->threats() as $threat => $settings) {
            $rule = $data->threatRules[$threat] ?? null;

            if ($rule === null) {
                continue;
            }

            $hits = $this->enemiesBringing($data, $me, $enemies, $rule['hook'], $settings['traits'] ?? []);

            if ($hits === []) {
                continue;
            }

            $weight = count($hits);
            foreach ($hits as $hit) {
                if ($hit['matchup_vs_me'] <= -1.5) {
                    $weight += $rules->weight('enemy_counters_me');
                }
            }

            $weight += $this->personalAdjustment($data, $me, $settings['personal'] ?? []);

            if (isset($settings['only_if_me']) && ! $this->hasAny($data, $me, $settings['only_if_me'])) {
                continue;
            }

            if ($weight >= $settings['min_weight']) {
                $result[] = [
                    'threat' => $threat,
                    'weight' => Numbers::round($weight, 1),
                    'enemies' => $hits,
                    'rule' => $rule['claim_id'],
                    'rule_status' => $rule['status'],
                ];
            }
        }

        // Stable: equal weights keep the order of the rules file.
        usort($result, fn (array $a, array $b): int => $b['weight'] <=> $a['weight']);

        return $result;
    }

    /**
     * An enemy brings the threat if the rule's hook names it, else if it has
     * one of the threat's traits.
     *
     * @param  list<string>  $enemies
     * @param  array<string, string>  $hook
     * @param  list<string>  $traits
     * @return list<array<string, mixed>>
     */
    private function enemiesBringing(EngineData $data, string $me, array $enemies, array $hook, array $traits): array
    {
        $hits = [];

        foreach ($enemies as $enemy) {
            $basis = null;

            if (isset($hook[$enemy])) {
                $basis = ['MAP_CLAIM', $hook[$enemy]];
            } else {
                foreach ($traits as $trait) {
                    if ($data->hasTrait($enemy, $trait)) {
                        $basis = [$data->trait($enemy, $trait)['basis'] ?? 'TRAIT', $trait];
                        break;
                    }
                }
            }

            if ($basis !== null) {
                $hits[] = [
                    'hero_id' => $enemy,
                    'name' => $data->heroName($enemy),
                    'basis' => $basis[0],
                    'detail' => $basis[1],
                    'matchup_vs_me' => $data->matchups[$me][$enemy],
                ];
            }
        }

        return $hits;
    }

    /**
     * "CHANNELER": +n when I have the trait; "NOT_A|B": +n when I have none.
     *
     * @param  array<string, int|float>  $personal
     */
    private function personalAdjustment(EngineData $data, string $me, array $personal): float
    {
        $add = 0.0;

        foreach ($personal as $condition => $value) {
            $negated = str_starts_with($condition, 'NOT_');
            $traits = explode('|', $negated ? substr($condition, 4) : $condition);

            if ($this->hasAny($data, $me, $traits) !== $negated) {
                $add += $value;
            }
        }

        return $add;
    }

    /** @param  list<string>  $traits */
    private function hasAny(EngineData $data, string $hero, array $traits): bool
    {
        foreach ($traits as $trait) {
            if ($data->hasTrait($hero, $trait)) {
                return true;
            }
        }

        return false;
    }
}
