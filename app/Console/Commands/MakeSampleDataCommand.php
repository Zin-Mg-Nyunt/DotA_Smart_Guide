<?php

namespace App\Console\Commands;

use App\Import\ImportException;
use App\Import\Sample\SampleBuilder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('dota:make-sample
    {--path= : Full data package folder (default: DOTA_DATA_PATH)}
    {--output= : Folder for the sample (default: database/sample-data)}')]
#[Description('Regenerate the small public sample package from the full data (development only)')]
class MakeSampleDataCommand extends Command
{
    public function handle(SampleBuilder $builder): int
    {
        if ($this->laravel->isProduction()) {
            $this->components->error('dota:make-sample is a development command.');

            return self::FAILURE;
        }

        $output = (string) ($this->option('output') ?: database_path('sample-data'));

        try {
            $result = $builder->build((string) ($this->option('path') ?: config('dota.data_path')), $output);
        } catch (ImportException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Wrote {$result['files']} files ({$result['heroes']} heroes, {$result['items']} items) to {$output}.");

        return self::SUCCESS;
    }
}
