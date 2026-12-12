<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;

/**
 * player-knowledge/heroes/<hero_id>.json -> hero_knowledge (one row per hero).
 */
final readonly class HeroKnowledgeImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $rows = (function () use ($context): \Generator {
            foreach ($context->package->filesIn($context->layout->path('player_knowledge_heroes'), 'json') as $file) {
                $record = $context->package->json($file);
                $heroId = $context->heroId($record['hero_id'] ?? null);

                if ($heroId === null) {
                    $context->warn("hero_knowledge: {$file} names an unknown hero");

                    continue;
                }

                yield [
                    'game_version_id' => $context->gameVersionId,
                    'hero_id' => $heroId,
                    'data' => Records::without($record, ['hero_id', 'game_version_id']),
                ];
            }
        })();

        $context->count('hero_knowledge', $this->inserter->insert('hero_knowledge', $rows));
    }
}
