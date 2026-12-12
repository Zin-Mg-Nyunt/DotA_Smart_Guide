<?php

namespace App\Import;

final readonly class ImportOptions
{
    /**
     * @param  list<string>  $versions  version codes; empty = every version in the package
     */
    public function __construct(
        public string $path,
        public array $versions = [],
        public bool $dryRun = false,
    ) {}
}
