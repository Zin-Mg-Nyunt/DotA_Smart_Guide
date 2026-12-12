<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One item of a hero's complete build (START 4 / EARLY 3 / CORE 3 / LATE 6).
 *
 * @property int $id
 * @property int $game_version_id
 * @property int $hero_id
 * @property string $phase
 * @property int $position
 * @property int $item_id
 * @property string $source OWN_CLAIM, DERIVED_RULE, ROLE_TIMING, AI_BUILD or TEMPLATE
 * @property string|null $knowledge_status
 * @property string|null $reason
 * @property string|null $ref
 */
#[WithoutTimestamps]
class HeroBuild extends Model
{
    use BelongsToGameVersion;

    public const array PHASES = ['START', 'EARLY', 'CORE', 'LATE'];

    /** @return BelongsTo<Hero, $this> */
    public function hero(): BelongsTo
    {
        return $this->belongsTo(Hero::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
