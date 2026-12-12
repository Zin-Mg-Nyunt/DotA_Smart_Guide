<?php

namespace App\Import\Importers;

use App\Import\ImportContext;

/**
 * Imports one kind of data for one map version. Runs inside the version's
 * transaction, after that version's old rows were deleted.
 */
interface VersionImporter
{
    public function import(ImportContext $context): void;
}
