<?php

namespace App\Domain\Catalog;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A token that changes on every successful dota:import. Knowledge caches put
 * it in their keys, so a new import makes old cache entries unreachable
 * without flushing the whole cache store.
 */
final class DatasetRevision
{
    private const string KEY = 'dota:dataset-revision';

    public function current(): string
    {
        return (string) Cache::rememberForever(self::KEY, fn (): string => (string) Str::uuid());
    }

    public function bump(): string
    {
        $revision = (string) Str::uuid();
        Cache::forever(self::KEY, $revision);

        return $revision;
    }
}
