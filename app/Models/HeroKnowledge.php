<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Community claims, map tips and sources for one hero.
 *
 * @property int $id
 * @property int $game_version_id
 * @property int $hero_id
 * @property array<string, mixed> $data
 */
#[Table(name: 'hero_knowledge', timestamps: false)]
class HeroKnowledge extends Model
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
