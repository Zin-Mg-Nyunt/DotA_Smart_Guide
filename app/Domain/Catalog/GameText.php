<?php

namespace App\Domain\Catalog;

/**
 * Cleans Warcraft III text: color codes (|cAARRGGBB ... |r), |n line breaks
 * and the quotes around some object strings.
 */
final class GameText
{
    public static function clean(mixed $text): ?string
    {
        if (! is_string($text)) {
            return null;
        }

        $text = (string) preg_replace('/\|c[0-9a-fA-F]{8}|\|r/', '', $text);
        $text = str_ireplace('|n', "\n", $text);
        $text = trim($text, " \t\n\r\"");

        return $text !== '' ? $text : null;
    }

    /** The first non-empty cleaned string of a value that may be a list per level. */
    public static function first(mixed $value): ?string
    {
        foreach (is_array($value) ? $value : [$value] as $entry) {
            $clean = self::clean($entry);

            if ($clean !== null) {
                return $clean;
            }
        }

        return null;
    }
}
