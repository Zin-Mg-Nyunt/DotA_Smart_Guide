<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;

/**
 * item-usage-index (claims per hero) + item guide good_for.groups (share per
 * hero group) -> item_usage.
 */
final readonly class ItemUsageImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $usage = Records::collection($context->json('item_usage'), 'items', $context->layout->path('item_usage'));
        $guide = Records::collection($context->json('item_guide'), 'items', $context->layout->path('item_guide'));

        $codes = array_unique([
            ...array_map('strval', array_keys($usage)),
            ...array_map('strval', array_keys($guide)),
        ]);

        $rows = [];
        foreach ($codes as $code) {
            $itemId = $context->itemId($code);
            $record = $usage[$code] ?? [];
            $groups = $guide[$code]['good_for']['value']['groups'] ?? null;

            if ($record === [] && ! is_array($groups)) {
                continue;
            }

            if ($itemId === null) {
                $context->warn("item_usage: unknown item {$code} skipped");

                continue;
            }

            $rows[] = [
                'game_version_id' => $context->gameVersionId,
                'item_id' => $itemId,
                'hero_groups' => is_array($groups) ? $groups : null,
                'recommended_for' => is_array($record['recommended_for'] ?? null) ? $record['recommended_for'] : null,
                'advised_against_for' => is_array($record['advised_against_for'] ?? null) ? $record['advised_against_for'] : null,
                'phase_counts' => is_array($record['phase_counts'] ?? null) ? $record['phase_counts'] : null,
            ];
        }

        $context->count('item_usage', $this->inserter->insert('item_usage', $rows));
    }
}
