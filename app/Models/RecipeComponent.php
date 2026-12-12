<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One component of a recipe. Components that share an alt_group are
 * alternatives ("one of"). item_id is null when the data could not resolve
 * the component name to an item; the UI shows it as unresolved.
 *
 * @property int $id
 * @property int $recipe_id
 * @property int|null $item_id
 * @property string $component_name
 * @property int $quantity
 * @property int|null $alt_group
 * @property int $position
 */
#[WithoutTimestamps]
class RecipeComponent extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'alt_group' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<Recipe, $this> */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
