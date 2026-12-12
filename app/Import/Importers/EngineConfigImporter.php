<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\DataPackage;
use App\Import\ImportReport;
use App\Models\EngineConfig;
use Illuminate\Support\Facades\DB;

/**
 * in-game-recommendation/ingame-rules.json -> engine_configs (ingame_rules).
 */
final readonly class EngineConfigImporter implements SharedImporter
{
    public const string RULES = '04-BUILD-KNOWLEDGE/in-game-recommendation/ingame-rules.json';

    public function __construct(private BulkInserter $inserter) {}

    public function import(DataPackage $package, ImportReport $report): void
    {
        $rules = $package->json(self::RULES);

        DB::table('engine_configs')->delete();
        $report->count(ImportReport::SHARED, 'engine_configs', $this->inserter->insert('engine_configs', [[
            'key' => EngineConfig::INGAME_RULES,
            'data' => $rules,
        ]]));
    }
}
