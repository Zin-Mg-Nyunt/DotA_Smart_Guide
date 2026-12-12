<?php

namespace App\Import;

use JsonException;

/**
 * Read-only access to a knowledge package folder. Paths are relative to the
 * package root, as written in APP-DATA-MANIFEST.json.
 */
final readonly class DataPackage
{
    public const string MANIFEST = 'APP-DATA-MANIFEST.json';

    public string $root;

    public function __construct(string $root)
    {
        $real = realpath($root);

        if ($real === false || ! is_dir($real)) {
            throw new ImportException("Data package folder not found: {$root}");
        }

        $this->root = $real;
    }

    public function path(string $relative): string
    {
        return $this->root.DIRECTORY_SEPARATOR.ltrim($relative, '/');
    }

    public function exists(string $relative): bool
    {
        return is_file($this->path($relative));
    }

    public function isDirectory(string $relative): bool
    {
        return is_dir($this->path($relative));
    }

    /**
     * Decode a JSON file of the package into arrays.
     *
     * @return array<array-key, mixed>
     */
    public function json(string $relative): array
    {
        if (! $this->exists($relative)) {
            throw ImportException::inFile($relative, 'file is missing');
        }

        try {
            $data = json_decode((string) file_get_contents($this->path($relative)), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw ImportException::inFile($relative, 'invalid JSON ('.$e->getMessage().')');
        }

        if (! is_array($data)) {
            throw ImportException::inFile($relative, 'expected a JSON object or array');
        }

        return $data;
    }

    public function text(string $relative): string
    {
        if (! $this->exists($relative)) {
            throw ImportException::inFile($relative, 'file is missing');
        }

        return (string) file_get_contents($this->path($relative));
    }

    /**
     * Relative paths of the files directly inside a package folder.
     *
     * @return list<string>
     */
    public function filesIn(string $relativeDirectory, string $extension): array
    {
        $files = glob($this->path(rtrim($relativeDirectory, '/')).'/*.'.$extension) ?: [];
        sort($files);

        return array_map(
            fn (string $file): string => rtrim($relativeDirectory, '/').'/'.basename($file),
            $files,
        );
    }

    /**
     * Every file of the package, relative to the root.
     *
     * @return list<string>
     */
    public function allFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            if ($file->isFile()) {
                $files[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($this->root) + 1));
            }
        }

        sort($files);

        return $files;
    }
}
