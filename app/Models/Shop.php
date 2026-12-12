<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $game_version_id
 * @property string $shop_code
 * @property string $name
 * @property array<string, mixed>|null $data
 */
#[WithoutTimestamps]
class Shop extends Model
{
    use BelongsToGameVersion;

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    /** @return BelongsToMany<Item, $this> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'shop_items')
            ->withPivot(['slot', 'status'])
            ->orderByPivot('slot');
    }
}
