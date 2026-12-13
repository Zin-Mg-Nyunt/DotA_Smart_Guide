<?php

namespace App\Domain\Recommendation;

/**
 * @phpstan-import-type Add from AnswerItemPicker
 *
 * @phpstan-type Dropped array{item: array<string, mixed>, from: string, replaced_by: string}
 *
 * Steps 4-5: put each answer item into the build (move earlier, or replace
 * the most replaceable item) and refill any phase left short.
 */
final class PhasePlacer
{
    /**
     * @param  array<string, list<array<string, mixed>>>  $build
     * @param  list<Add>  $adds
     * @return array{build: array<string, list<array<string, mixed>>>, dropped: list<Dropped>}
     */
    public function place(EngineRules $rules, array $build, array $adds): array
    {
        $dropped = [];

        foreach ($adds as $add) {
            $found = $this->find($build, $add['item_id']);

            if ($found === null) {
                $this->insert($rules, $build, $dropped, $add);

                continue;
            }

            [$phase, $index] = $found;

            if ($rules->phaseIndex($add['phase']) < $rules->phaseIndex($phase)) {
                array_splice($build[$phase], $index, 1);
                $this->insert($rules, $build, $dropped, $add, $phase);
            } else {
                // Already bought in time: keep it and say why it matters now.
                $build[$phase][$index] = [
                    ...$build[$phase][$index],
                    'changed' => true,
                    'reason' => $add['reason'],
                    'confidence' => $add['confidence'],
                    'threat' => $add['threat'],
                ];
            }
        }

        return $this->refill($rules, $build, $dropped);
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $build
     * @return array{0: string, 1: int}|null
     */
    private function find(array $build, string $item): ?array
    {
        foreach ($build as $phase => $items) {
            foreach ($items as $index => $entry) {
                if ($entry['item_id'] === $item) {
                    return [$phase, $index];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $build
     *
     * @param-out array<string, list<array<string, mixed>>>  $build
     *
     * @param  list<Dropped>  $dropped
     *
     * @param-out list<Dropped>  $dropped
     *
     * @param  Add  $add
     */
    private function insert(EngineRules $rules, array &$build, array &$dropped, array $add, ?string $movedFrom = null): void
    {
        $phase = $add['phase'];
        $new = [
            'item_id' => $add['item_id'],
            'item_name' => $add['item_name'],
            'cost' => $add['cost'],
            'source' => 'IN_GAME_RULE',
            'changed' => true,
            'reason' => $add['reason'],
            'confidence' => $add['confidence'],
            'threat' => $add['threat'],
            'refs' => $add['refs'],
            ...($movedFrom === null ? [] : ['moved_from' => $movedFrom]),
        ];

        if (count($build[$phase]) < $rules->target($phase)) {
            $build[$phase][] = $new;

            return;
        }

        $candidates = array_filter(
            $build[$phase],
            fn (array $item): bool => empty($item['changed']) && ! ($phase === 'EARLY' && $this->isFirstBoots($rules, $item['item_name'] ?? null)),
        );

        if ($candidates === []) {
            $build[$phase][] = $new;

            return;
        }

        $notOwn = array_filter($candidates, fn (array $item): bool => ($item['source'] ?? null) !== 'OWN_CLAIM');
        $candidates = $notOwn !== [] ? $notOwn : ($phase === $rules->data['final_inventory_phase'] ? $candidates : []);

        if ($candidates === []) {
            // The phase holds only the hero's own claims: keep them, allow one extra.
            $build[$phase][] = [...$new, 'overflow' => true];

            return;
        }

        $order = $rules->list('replace_order');
        $rank = $rules->table('status_rank');
        $key = fn (array $item): array => [
            in_array($item['source'] ?? null, $order, true) ? array_search($item['source'], $order, true) : 0,
            -($rank[$item['knowledge_status'] ?? 'UNKNOWN'] ?? 4),
        ];

        // Stable sort, keys keep the build position of each candidate.
        uasort($candidates, fn (array $a, array $b): int => $key($a) <=> $key($b));
        $index = array_key_first($candidates);
        $out = $build[$phase][$index];

        array_splice($build[$phase], $index, 1);
        $dropped[] = ['item' => $out, 'from' => $phase, 'replaced_by' => $add['item_name']];
        $build[$phase][] = $new;
    }

    /**
     * Fill short phases from the dropped items, those dropped from the same
     * phase first, so no phase is ever incomplete.
     *
     * @param  array<string, list<array<string, mixed>>>  $build
     * @param  list<Dropped>  $dropped
     * @return array{build: array<string, list<array<string, mixed>>>, dropped: list<Dropped>}
     */
    private function refill(EngineRules $rules, array $build, array $dropped): array
    {
        foreach ($rules->phaseOrder() as $phase) {
            $have = [];
            foreach ($build as $items) {
                foreach ($items as $item) {
                    $have[$item['item_id']] = true;
                }
            }

            // Stable: dropped from this phase first, then the rest in order.
            $ordered = array_keys($dropped);
            usort($ordered, fn (int $a, int $b): int => (int) ($dropped[$a]['from'] !== $phase) <=> (int) ($dropped[$b]['from'] !== $phase));
            $used = [];

            foreach ($ordered as $index) {
                if (count($build[$phase]) >= $rules->target($phase)) {
                    break;
                }

                $item = $dropped[$index]['item'];

                if (! isset($have[$item['item_id']])) {
                    $used[$index] = true;
                    $build[$phase][] = [...$item, 'changed' => false, 'refilled' => true];
                    $have[$item['item_id']] = true;
                }
            }

            $dropped = array_values(array_filter($dropped, fn (int $index): bool => ! isset($used[$index]), ARRAY_FILTER_USE_KEY));
        }

        return ['build' => $build, 'dropped' => $dropped];
    }

    private function isFirstBoots(EngineRules $rules, ?string $name): bool
    {
        foreach ($rules->list('first_boots_names') as $boots) {
            if (str_contains((string) $name, $boots)) {
                return true;
            }
        }

        return false;
    }
}
