<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;

/**
 * formulas, gameplay constants and damage tables -> mechanics.
 */
final readonly class MechanicsImporter implements VersionImporter
{
    /** @var array<string, string> mechanics key => layout kind */
    private const array DOCUMENTS = [
        'formulas' => 'formulas',
        'constants' => 'gameplay_constants',
        'constants_resolved' => 'gameplay_constants_resolved',
        'damage_tables' => 'damage_tables',
    ];

    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $rows = [];

        foreach (self::DOCUMENTS as $key => $kind) {
            $rows[] = [
                'game_version_id' => $context->gameVersionId,
                'key' => $key,
                'data' => $context->json($kind),
            ];
        }

        $context->count('mechanics', $this->inserter->insert('mechanics', $rows));
    }
}
