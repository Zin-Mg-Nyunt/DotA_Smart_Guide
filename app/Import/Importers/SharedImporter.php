<?php

namespace App\Import\Importers;

use App\Import\DataPackage;
use App\Import\ImportReport;

/**
 * Imports data that is not tied to one map version (sources, engine config,
 * version diff).
 */
interface SharedImporter
{
    public function import(DataPackage $package, ImportReport $report): void;
}
