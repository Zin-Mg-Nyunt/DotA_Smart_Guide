<?php

namespace App\Import;

use RuntimeException;

/**
 * The data package cannot be imported (hash mismatch, missing file, broken
 * structure). The import stops and the previous data stays in place.
 */
class ImportException extends RuntimeException
{
    public static function inFile(string $file, string $message): self
    {
        return new self("{$file}: {$message}");
    }
}
