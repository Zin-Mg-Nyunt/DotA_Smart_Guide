<?php

namespace App\Import;

use Illuminate\Support\Facades\File;

/**
 * Writes APP-DATA-MANIFEST.json for a generated package folder (the sample
 * data). The real package is read-only and is never passed to this class.
 */
final class ManifestWriter
{
    public function write(string $root, ?string $builtAt): void
    {
        $package = new DataPackage($root);
        $entries = [];

        foreach ($package->allFiles() as $file) {
            if ($file === DataPackage::MANIFEST) {
                continue;
            }

            $entries[] = [
                'file' => $file,
                'sha256' => hash_file('sha256', $package->path($file)),
                'bytes' => filesize($package->path($file)),
            ];
        }

        File::put($package->path(DataPackage::MANIFEST), json_encode(
            ['built' => $builtAt, 'files' => count($entries), 'entries' => $entries],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        )."\n");
    }
}
