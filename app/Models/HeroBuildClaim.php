<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * All build claims of one hero, with evidence. Used by the engine "fit" step.
 *
 * @property int $id
 * @property int $game_version_id
 * @property int $hero_id
 * @property array<string, mixed> $data
 */
#[WithoutTimestamps]
class HeroBuildClaim extends Model
{
    use BelongsToGameVersion;

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    /** @return BelongsTo<Hero, $this> */
    public function hero(): BelongsTo
    {
        return $this->belongsTo(Hero::class);
    }
}
