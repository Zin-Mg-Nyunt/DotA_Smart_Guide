<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;
use App\Models\HeroBuild;

/**
 * complete-builds.json -> hero_builds (START 4 / EARLY 3 / CORE 3 / LATE 6).
 */
final readonly class HeroBuildImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $file = $context->layout->path('complete_builds');
        $data = $context->json('complete_builds');

        if (($data['incomplete'] ?? []) !== []) {
            $context->warn('hero_builds: the package lists incomplete builds: '.json_encode($data['incomplete']));
        }

        $rows = [];
        foreach (Records::collection($data, 'heroes', $file) as $key => $build) {
            $heroCode = Records::string($build['hero_id'] ?? null) ?? (string) $key;
            $heroId = $context->heroId($heroCode);

            if ($heroId === null) {
                $context->warn("hero_builds: unknown hero {$heroCode} skipped");

                continue;
            }

            foreach (HeroBuild::PHASES as $phase) {
                $items = $build['phases'][$phase]['items'] ?? [];

                foreach (is_array($items) ? array_values($items) : [] as $index => $item) {
                    $itemId = is_array($item) ? $context->itemId($item['item_id'] ?? null) : null;

                    if ($itemId === null) {
                        $context->warn("hero_builds: {$heroCode} {$phase} item ".(is_array($item) ? ($item['item_id'] ?? '?') : '?').' is unknown; skipped');

                        continue;
                    }

                    $rows[] = [
                        'game_version_id' => $context->gameVersionId,
                        'hero_id' => $heroId,
                        'phase' => $phase,
                        'position' => $index + 1,
                        'item_id' => $itemId,
                        'source' => Records::string($item['source'] ?? null) ?? 'UNKNOWN',
                        'knowledge_status' => Records::string($item['knowledge_status'] ?? null),
                        'reason' => is_scalar($item['reason'] ?? null) ? (string) $item['reason'] : null,
                        'ref' => Records::string($item['ref'] ?? null),
                    ];
                }
            }
        }

        $context->count('hero_builds', $this->inserter->insert('hero_builds', $rows));
    }
}
