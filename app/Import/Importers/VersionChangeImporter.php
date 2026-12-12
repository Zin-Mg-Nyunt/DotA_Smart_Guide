<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\DataPackage;
use App\Import\ImportReport;
use Illuminate\Support\Facades\DB;

/**
 * version-diff-6.78c-to-6.83se.json -> version_changes. Items are keyed by
 * name in the diff; the entity code is the item id when the diff has one.
 */
final readonly class VersionChangeImporter implements SharedImporter
{
    public const string DIFF = '05-VERIFICATION/6.83se/version-diff-6.78c-to-6.83se.json';

    /** @var array<string, string> diff section => entity type */
    private const array SECTIONS = [
        'heroes' => 'hero',
        'abilities' => 'ability',
        'items' => 'item',
        'constants' => 'constant',
    ];

    public function __construct(private BulkInserter $inserter) {}

    public function import(DataPackage $package, ImportReport $report): void
    {
        $diff = $package->json(self::DIFF);
        $rows = [];

        foreach (self::SECTIONS as $section => $type) {
            foreach (Records::collection($diff, $section, self::DIFF) as $key => $entry) {
                $key = (string) $key;
                $code = $type === 'item'
                    ? (Records::string($entry['item_id_6.83se'] ?? null) ?? Records::string($entry['item_id_6.78c'] ?? null) ?? $key)
                    : $key;

                $rows[] = [
                    'entity_type' => $type,
                    'entity_code' => mb_substr($code, 0, 64),
                    'entity_name' => Records::string($entry['name'] ?? null) ?? ($type === 'item' && $key !== '' ? $key : null),
                    'status' => Records::string($entry['status'] ?? null) ?? 'UNKNOWN',
                    'detail' => Records::without($entry, ['status', 'name']),
                ];
            }
        }

        DB::table('version_changes')->delete();
        $report->count(ImportReport::SHARED, 'version_changes', $this->inserter->insert('version_changes', $rows));
    }
}
