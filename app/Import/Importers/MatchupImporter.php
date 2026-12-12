<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;
use App\Import\Json;
use Illuminate\Support\Facades\DB;

/**
 * matchup-table.json -> hero_matchups (inserted one hero at a time),
 * heroes.matchup_summary, and mechanics "matchup_rules" (reason templates
 * and score scale).
 */
final readonly class MatchupImporter implements VersionImporter
{
    public const string MECHANICS_KEY = 'matchup_rules';

    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $file = $context->layout->path('matchup_table');
        $table = $context->json('matchup_table');

        foreach (Records::collection($table, 'pairs', $file) as $heroCode => $opponents) {
            $heroId = $context->heroId((string) $heroCode);

            if ($heroId === null) {
                $context->warn("hero_matchups: unknown hero {$heroCode} skipped");

                continue;
            }

            $rows = [];
            foreach ($opponents as $opponentCode => $pair) {
                $opponentId = $context->heroId((string) $opponentCode);

                if ($opponentId === null || ! is_array($pair) || ! is_numeric($pair['score'] ?? null)) {
                    $context->warn("hero_matchups: {$heroCode} vs {$opponentCode} skipped (unknown hero or no score)");

                    continue;
                }

                $rows[] = [
                    'game_version_id' => $context->gameVersionId,
                    'hero_id' => $heroId,
                    'opponent_id' => $opponentId,
                    'score' => round((float) $pair['score'], 1),
                    'label' => Records::string($pair['label'] ?? null) ?? 'UNKNOWN',
                    'basis' => Records::string($pair['basis'] ?? null) ?? 'UNKNOWN',
                    'detail' => Records::without($pair, ['score', 'label', 'basis']),
                ];
            }

            $context->count('hero_matchups', $this->inserter->insert('hero_matchups', $rows));
        }

        $summaries = Records::collection($table, 'hero_summary', $file);
        foreach ($summaries as $heroCode => $summary) {
            $heroId = $context->heroId((string) $heroCode);

            if ($heroId !== null) {
                DB::table('heroes')->where('id', $heroId)->update(['matchup_summary' => Json::encode($summary)]);
            }
        }

        $context->count('mechanics', $this->inserter->insert('mechanics', [[
            'game_version_id' => $context->gameVersionId,
            'key' => self::MECHANICS_KEY,
            'data' => Records::without($table, ['pairs', 'hero_summary', 'game_version_id']),
        ]]));
    }
}
