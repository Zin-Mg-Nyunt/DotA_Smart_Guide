<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $game_version_id
 * @property int $result_item_id
 * @property int|null $scroll_item_id
 * @property int|null $scroll_cost
 * @property int|null $total_cost
 * @property string $status
 * @property string|null $status_note
 * @property string $source MAP or INHERITED
 * @property array<string, mixed>|null $detail
 */
#[WithoutTimestamps]
class Recipe extends Model
{
    use BelongsToGameVersion;

    public const string SOURCE_MAP = 'MAP';

    public const string SOURCE_INHERITED = 'INHERITED';

    protected function casts(): array
    {
        return [
            'scroll_cost' => 'integer',
            'total_cost' => 'integer',
            'detail' => 'array',
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function result(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'result_item_id');
    }

    /** @return BelongsTo<Item, $this> */
    public function scroll(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'scroll_item_id');
    }

    /** @return HasMany<RecipeComponent, $this> */
    public function components(): HasMany
    {
        return $this->hasMany(RecipeComponent::class)->orderBy('position');
    }
}
