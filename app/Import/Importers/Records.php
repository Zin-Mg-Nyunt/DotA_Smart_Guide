<?php

namespace App\Import\Importers;

use App\Import\ImportException;

/**
 * Small helpers for reading records out of decoded package files.
 */
final class Records
{
    /**
     * The record collection at $key, as a list or an id-keyed object.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, array<string, mixed>>
     */
    public static function collection(array $data, string $key, string $file): array
    {
        $records = $data[$key] ?? null;

        if (! is_array($records)) {
            throw ImportException::inFile($file, "expected \"{$key}\" to be a list or object");
        }

        foreach ($records as $id => $record) {
            if (! is_array($record)) {
                throw ImportException::inFile($file, "record {$key}[{$id}] is not an object");
            }
        }

        /** @var array<array-key, array<string, mixed>> $records */
        return $records;
    }

    /**
     * Index records by a field (first record wins).
     *
     * @param  array<array-key, array<string, mixed>>  $records
     * @return array<string, array<string, mixed>>
     */
    public static function keyBy(array $records, string $field, string $file): array
    {
        $keyed = [];

        foreach ($records as $record) {
            $id = $record[$field] ?? null;

            if (! is_string($id) || $id === '') {
                throw ImportException::inFile($file, "record without \"{$field}\": ".mb_substr(json_encode($record) ?: '', 0, 200));
            }

            $keyed[$id] ??= $record;
        }

        return $keyed;
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public static function without(array $record, array $keys): array
    {
        return array_diff_key($record, array_flip($keys));
    }

    public static function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    public static function int(mixed $value): ?int
    {
        return is_int($value) || (is_float($value) && floor($value) === $value) || (is_string($value) && ctype_digit($value))
            ? (int) $value
            : null;
    }
}
