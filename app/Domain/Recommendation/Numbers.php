<?php

namespace App\Domain\Recommendation;

/**
 * Number formatting that matches the reference engine (Python), so results
 * equal examples-<v>.json exactly.
 */
final class Numbers
{
    /**
     * Python's round(): correct rounding of the binary value, ties to even.
     * PHP's round() pre-rounds and can differ (e.g. 0.285).
     */
    public static function round(float $value, int $digits): float
    {
        return (float) sprintf("%.{$digits}f", $value);
    }

    /** Python's "%d" % (share * 100): truncates toward zero. */
    public static function percent(float $share): int
    {
        return (int) ($share * 100);
    }
}
