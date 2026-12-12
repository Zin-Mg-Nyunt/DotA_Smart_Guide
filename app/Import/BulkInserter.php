<?php

namespace App\Import;

use Illuminate\Support\Facades\DB;

/**
 * Inserts rows in chunks of at most 500 rows or about 4 MB of SQL, whichever
 * comes first, so large JSON columns stay below max_allowed_packet. Array
 * values are stored as JSON.
 */
final class BulkInserter
{
    public const int CHUNK_ROWS = 500;

    private const int CHUNK_BYTES = 4 * 1024 * 1024;

    /**
     * @param  iterable<array<string, mixed>>  $rows
     */
    public function insert(string $table, iterable $rows): int
    {
        $chunk = [];
        $bytes = 0;
        $total = 0;

        foreach ($rows as $row) {
            $encoded = $this->encode($row);
            $size = $this->size($encoded);

            if ($chunk !== [] && (count($chunk) >= self::CHUNK_ROWS || $bytes + $size > self::CHUNK_BYTES)) {
                $total += $this->flush($table, $chunk);
                $chunk = [];
                $bytes = 0;
            }

            $chunk[] = $encoded;
            $bytes += $size;
        }

        return $total + $this->flush($table, $chunk);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, scalar|null>
     */
    public function encode(array $row): array
    {
        return array_map(
            fn (mixed $value): mixed => is_array($value) ? Json::encode($value) : $value,
            $row,
        );
    }

    /** @param  list<array<string, scalar|null>>  $chunk */
    private function flush(string $table, array $chunk): int
    {
        if ($chunk === []) {
            return 0;
        }

        DB::table($table)->insert($chunk);

        return count($chunk);
    }

    /** @param  array<string, scalar|null>  $row */
    private function size(array $row): int
    {
        $size = 0;
        foreach ($row as $value) {
            $size += is_string($value) ? strlen($value) : 16;
        }

        return $size;
    }
}
