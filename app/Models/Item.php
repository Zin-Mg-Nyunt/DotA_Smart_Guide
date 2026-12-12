<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An item object of the map. Only rows with is_purchasable = true (shop items
 * and recipe scrolls) belong in the app's item list; the others exist so that
 * recipes and shops can refer to them.
 *
 * @property int $id
 * @property int $game_version_id
 * @property string $item_code
 * @property string $name
 * @property int|null $cost
 * @property string $kind item or recipe
 * @property bool $is_purchasable
 * @property bool $is_standard
 * @property string $existence_status OK or CONFLICTED
 * @property array<string, mixed>|null $stats simulator_effects claim
 * @property string|null $tooltip_en
 * @property array<string, mixed>|null $explanation
 * @property array<string, mixed>|null $guide
 * @property array<string, mixed>|null $script_mechanics
 * @property array<string, mixed>|null $object_data
 * @property list<array<string, mixed>>|null $sold_at
 * @property string|null $icon_path
 * @property string|null $icon_source
 */
#[WithoutTimestamps]
class Item extends Model
{
    use BelongsToGameVersion;

    public const string KIND_ITEM = 'item';

    public const string KIND_RECIPE = 'recipe';

    protected function casts(): array
    {
        return [
            'cost' => 'integer',
            'is_purchasable' => 'boolean',
            'is_standard' => 'boolean',
            'stats' => 'array',
            'explanation' => 'array',
            'guide' => 'array',
            'script_mechanics' => 'array',
            'object_data' => 'array',
            'sold_at' => 'array',
        ];
    }

    /**
     * Items shown in the item list and search.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->where('is_purchasable', true)->where('is_standard', true);
    }

    /** @return BelongsToMany<Shop, $this> */
    public function shops(): BelongsToMany
    {
        return $this->belongsToMany(Shop::class, 'shop_items')->withPivot(['slot', 'status']);
    }

    /** @return HasMany<Recipe, $this> */
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class, 'result_item_id');
    }

    /** @return HasOne<ItemUsage, $this> */
    public function usage(): HasOne
    {
        return $this->hasOne(ItemUsage::class);
    }

    /** Root-relative URL of the copied icon, or null when there is none. */
    public function iconUrl(): ?string
    {
        return $this->icon_path !== null ? '/'.$this->icon_path : null;
    }
}
