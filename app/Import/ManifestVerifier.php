<?php

namespace App\Import;

/**
 * Checks every file of the package against APP-DATA-MANIFEST.json before
 * anything is written. Any mismatch stops the import.
 */
final class ManifestVerifier
{
    private const int MAX_LISTED = 10;

    public function verify(DataPackage $package): Manifest
    {
        $raw = $package->json(DataPackage::MANIFEST);
        $entries = $raw['entries'] ?? null;

        if (! is_array($entries) || $entries === []) {
            throw ImportException::inFile(DataPackage::MANIFEST, 'has no entries');
        }

        $hashes = [];
        foreach ($entries as $entry) {
            $file = $entry['file'] ?? null;
            $hash = $entry['sha256'] ?? null;

            if (! is_string($file) || ! is_string($hash) || ! $this->isSafePath($file)) {
                throw ImportException::inFile(DataPackage::MANIFEST, 'has an invalid entry: '.Json::encode($entry));
            }

            $hashes[$file] = strtolower($hash);
        }

        $problems = [];

        foreach ($hashes as $file => $hash) {
            if (! $package->exists($file)) {
                $problems[] = "missing: {$file}";
            } elseif (hash_file('sha256', $package->path($file)) !== $hash) {
                $problems[] = "hash mismatch: {$file}";
            }
        }

        foreach ($package->allFiles() as $file) {
            if ($file !== DataPackage::MANIFEST && ! isset($hashes[$file])) {
                $problems[] = "not in manifest: {$file}";
            }
        }

        if ($problems !== []) {
            $shown = array_slice($problems, 0, self::MAX_LISTED);
            $more = count($problems) - count($shown);

            throw new ImportException(
                'Manifest check failed ('.count($problems).' problems): '.implode('; ', $shown).($more > 0 ? "; and {$more} more" : ''),
            );
        }

        return new Manifest(
            builtAt: isset($raw['built']) ? (string) $raw['built'] : null,
            sha256: (string) hash_file('sha256', $package->path(DataPackage::MANIFEST)),
            hashes: $hashes,
        );
    }

    private function isSafePath(string $file): bool
    {
        return $file !== ''
            && ! str_starts_with($file, '/')
            && ! str_contains($file, '\\')
            && ! in_array('..', explode('/', $file), true);
    }
}
