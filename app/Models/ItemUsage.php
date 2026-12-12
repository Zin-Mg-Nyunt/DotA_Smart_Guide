<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Which heroes and hero groups use an item.
 *
 * @property int $id
 * @property int $game_version_id
 * @property int $item_id
 * @property list<array<string, mixed>>|null $hero_groups
 * @property list<array<string, mixed>>|null $recommended_for
 * @property list<array<string, mixed>>|null $advised_against_for
 * @property array<string, int>|null $phase_counts
 */
#[Table(name: 'item_usage', timestamps: false)]
class ItemUsage extends Model
{
    use BelongsToGameVersion;

    protected function casts(): array
    {
        return [
            'hero_groups' => 'array',
            'recommended_for' => 'array',
            'advised_against_for' => 'array',
            'phase_counts' => 'array',
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
