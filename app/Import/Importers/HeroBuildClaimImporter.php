<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;

/**
 * hero-builds-r3 (6.78c) / hero-builds-r2 (6.83se) -> hero_build_claims.
 */
final readonly class HeroBuildClaimImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $file = $context->layout->path('hero_build_claims');
        $rows = [];

        foreach (Records::collection($context->json('hero_build_claims'), 'heroes', $file) as $key => $record) {
            $heroCode = Records::string($record['hero_id'] ?? null) ?? (string) $key;
            $heroId = $context->heroId($heroCode);

            if ($heroId === null) {
                $context->warn("hero_build_claims: unknown hero {$heroCode} skipped");

                continue;
            }

            $rows[] = [
                'game_version_id' => $context->gameVersionId,
                'hero_id' => $heroId,
                'data' => Records::without($record, ['hero_id', 'hero_name', 'game_version_id']),
            ];
        }

        $context->count('hero_build_claims', $this->inserter->insert('hero_build_claims', $rows));
    }
}
