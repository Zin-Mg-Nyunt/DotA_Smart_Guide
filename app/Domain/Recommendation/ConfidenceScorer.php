<?php

namespace App\Domain\Recommendation;

/**
 * Step 6: strength of the evidence chain behind a changed item (not a
 * measured accuracy).
 */
final class ConfidenceScorer
{
    /**
     * @param  array<string, mixed>  $threat  a ThreatProfiler entry
     * @return array{score: float, label: string}
     */
    public function score(EngineRules $rules, array $threat, ?string $categoryStatus, float $fit): array
    {
        $table = $rules->table('confidence');
        // The strongest evidence among the enemies that bring the threat.
        $basis = 0.0;
        foreach ($threat['enemies'] as $enemy) {
            $basis = max($basis, (float) ($table['threat_basis'][$enemy['basis']] ?? $table['threat_basis']['OTHER']));
        }

        $score = $basis
            * (float) ($table['rule_status'][$threat['rule_status'] ?? ''] ?? 0.5)
            * (float) ($categoryStatus === null ? 0.6 : ($table['item_category'][$categoryStatus] ?? 0.6))
            * $fit;

        $label = match (true) {
            $score >= $table['high'] => 'HIGH',
            $score >= $table['medium'] => 'MEDIUM',
            default => 'LOW',
        };

        return ['score' => Numbers::round($score, 2), 'label' => $label];
    }
}
