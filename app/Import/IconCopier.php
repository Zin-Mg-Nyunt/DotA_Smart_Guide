<?php

namespace App\Import;

use Illuminate\Support\Facades\File;

/**
 * Copies the icons used by imported rows from 00-ASSETS/icons/ to the public
 * icon folder (config dota.icons_path). Files that are already identical are
 * left alone.
 */
final class IconCopier
{
    /**
     * @param  list<string>  $files  paths relative to 00-ASSETS/icons/
     */
    public function copy(DataPackage $package, array $files, string $target): int
    {
        $copied = 0;

        foreach (array_unique($files) as $file) {
            $from = $package->path(IconCatalog::ICON_ROOT.$file);
            $to = rtrim($target, '/').'/'.$file;

            if (is_file($to) && filesize($to) === filesize($from) && hash_file('xxh128', $to) === hash_file('xxh128', $from)) {
                continue;
            }

            File::ensureDirectoryExists(dirname($to));
            File::copy($from, $to);
            $copied++;
        }

        return $copied;
    }
}
