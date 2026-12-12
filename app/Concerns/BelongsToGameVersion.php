<?php

namespace App\Concerns;

use App\Models\GameVersion;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For knowledge models: every knowledge query is scoped by game_version_id.
 */
trait BelongsToGameVersion
{
    /** @return BelongsTo<GameVersion, $this> */
    public function gameVersion(): BelongsTo
    {
        return $this->belongsTo(GameVersion::class);
    }

    /** @param  Builder<static>  $query */
    #[Scope]
    protected function forVersion(Builder $query, GameVersion|int $version): void
    {
        $query->where(
            $this->qualifyColumn('game_version_id'),
            $version instanceof GameVersion ? $version->id : $version,
        );
    }
}
