<?php

namespace App\Import;

final readonly class Manifest
{
    /**
     * @param  array<string, string>  $hashes  relative path => SHA-256
     */
    public function __construct(
        public ?string $builtAt,
        public string $sha256,
        public array $hashes,
    ) {}

    public function fileCount(): int
    {
        return count($this->hashes);
    }
}
