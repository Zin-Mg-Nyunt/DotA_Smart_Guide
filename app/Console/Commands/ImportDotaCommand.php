<?php

namespace App\Console\Commands;

use App\Import\DotaImporter;
use App\Import\ImportException;
use App\Import\ImportOptions;
use App\Import\ImportReport;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('dota:import
    {--path= : Data package folder (default: DOTA_DATA_PATH)}
    {--game-version=* : Map version(s) to import, e.g. 6.83se (default: every version in the package)}
    {--dry-run : Check and map everything, then roll back}')]
#[Description('Import the DotA knowledge package into the database')]
class ImportDotaCommand extends Command
{
    public function handle(DotaImporter $importer): int
    {
        $path = (string) ($this->option('path') ?: config('dota.data_path'));
        $dryRun = (bool) $this->option('dry-run');
        $started = microtime(true);

        $this->components->info(($dryRun ? 'Dry run: ' : 'Importing ').$path);

        try {
            $report = $importer->run(new ImportOptions(
                path: $path,
                versions: array_values(array_map('strval', (array) $this->option('game-version'))),
                dryRun: $dryRun,
            ));
        } catch (ImportException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->printReport($report);

        $this->components->info(sprintf(
            '%s in %.1fs, peak memory %d MB.',
            $dryRun ? 'Dry run finished (nothing written)' : 'Import finished',
            microtime(true) - $started,
            intdiv(memory_get_peak_usage(true), 1024 * 1024),
        ));

        return self::SUCCESS;
    }

    private function printReport(ImportReport $report): void
    {
        $rows = [];
        foreach ($report->counts() as $scope => $tables) {
            foreach ($tables as $table => $count) {
                $rows[] = [$scope, $table, number_format($count)];
            }
        }

        $this->table(['Scope', 'Table', 'Rows'], $rows);

        if ($report->warningCount() === 0) {
            return;
        }

        $this->components->warn("{$report->warningCount()} warnings:");

        foreach (array_slice($report->warnings(), 0, 30) as $warning) {
            $this->line("  {$warning}");
        }

        if ($report->warningCount() > 30) {
            $this->line('  ... the full list is stored in dataset_imports.warnings');
        }
    }
}
