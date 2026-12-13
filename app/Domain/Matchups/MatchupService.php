<?php

namespace App\Domain\Matchups;

use App\Models\Hero;
use App\Models\HeroMatchup;
use App\Models\Mechanic;

/**
 * Hero A against hero B: the precomputed score with its reasons in both
 * directions, rendered from the data's templates (matchup-table.md).
 */
final class MatchupService
{
    private const string RULES_KEY = 'matchup_rules';

    /**
     * @return array{score: float, label: string, labelMy: string|null, basis: string, needsRecheck: bool, reasons: array{a: list<array{en: string, my: string}>, b: list<array{en: string, my: string}>}}|null
     */
    public function compare(Hero $a, Hero $b): ?array
    {
        $pair = HeroMatchup::query()
            ->forVersion($a->game_version_id)
            ->where('hero_id', $a->id)
            ->where('opponent_id', $b->id)
            ->first();

        if ($pair === null) {
            return null;
        }

        $rules = Mechanic::query()->forVersion($a->game_version_id)->where('key', self::RULES_KEY)->value('data') ?? [];
        $templates = array_column($rules['rules'] ?? [], null, 'rule_id');
        $detail = $pair->detail ?? [];

        return [
            'score' => (float) $pair->score,
            'label' => $pair->label,
            'labelMy' => $rules['label_my'][$pair->label] ?? null,
            'basis' => $pair->basis,
            'needsRecheck' => (bool) ($detail['needs_recheck'] ?? false),
            'reasons' => [
                'a' => $this->reasons($detail['a_edges'] ?? [], $detail['community_for_a'] ?? [], $templates, $a->name, $b->name),
                'b' => $this->reasons($detail['b_edges'] ?? [], $detail['community_for_b'] ?? [], $templates, $b->name, $a->name),
            ],
        ];
    }

    /**
     * Why $winner is favoured over $loser. On every edge a_abilities belong
     * to the favoured hero.
     *
     * @param  list<array<string, mixed>>  $edges
     * @param  list<array<string, mixed>>  $community
     * @param  array<string, array<string, mixed>>  $templates
     * @return list<array{en: string, my: string}>
     */
    private function reasons(array $edges, array $community, array $templates, string $winner, string $loser): array
    {
        $result = [];

        foreach ($edges as $edge) {
            $template = $templates[$edge['rule'] ?? ''] ?? null;

            if ($template === null) {
                continue;
            }

            $values = [
                '{A}' => $winner,
                '{B}' => $loser,
                '{a}' => implode(', ', $edge['a_abilities'] ?? []) ?: '-',
                '{b}' => implode(', ', $edge['b_abilities'] ?? []) ?: '-',
            ];

            $result[] = ['en' => strtr($template['template_en'], $values), 'my' => strtr($template['template_my'], $values)];
        }

        foreach ($community as $line) {
            $source = (string) ($line['source_id'] ?? '?');
            $result[] = [
                'en' => "DotA 1 community source {$source} names {$winner} as a counter to {$loser}.",
                'my' => "DotA 1 community source {$source} က {$winner} ကို {$loser} ရဲ့ counter လို့ ဖော်ပြထားတယ်။",
            ];
        }

        return $result;
    }
}
