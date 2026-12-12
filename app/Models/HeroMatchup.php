<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hero vs opponent. A score above 0 means the hero is favoured.
 *
 * @property int $game_version_id
 * @property int $hero_id
 * @property int $opponent_id
 * @property string $score
 * @property string $label
 * @property string $basis
 * @property array<string, mixed>|null $detail
 */
#[Table(key: false, incrementing: false, timestamps: false)]
class HeroMatchup extends Model
{
    use BelongsToGameVersion;

    protected function casts(): array
    {
        return [
            'score' => 'decimal:1',
            'detail' => 'array',
        ];
    }

    /** @return BelongsTo<Hero, $this> */
    public function hero(): BelongsTo
    {
        return $this->belongsTo(Hero::class);
    }

    /** @return BelongsTo<Hero, $this> */
    public function opponent(): BelongsTo
    {
        return $this->belongsTo(Hero::class, 'opponent_id');
    }
}
