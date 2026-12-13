<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * An ability object of the map (hero, unit or item ability). Heroes link to
 * their abilities through hero_abilities, because some abilities (Attribute
 * Bonus) are shared by many heroes.
 *
 * @property int $id
 * @property int $game_version_id
 * @property string $ability_code
 * @property string|null $name
 * @property array{my: string|null, en: string|null}|null $description
 * @property string|null $translation_status
 * @property int|null $required_level
 * @property int|null $max_level
 * @property array<string, mixed>|null $static
 * @property array<string, mixed>|null $text
 * @property list<array<string, mixed>>|null $per_level
 * @property array<string, mixed>|null $labelled_values
 * @property string|null $status
 * @property string|null $icon_path
 * @property string|null $icon_source
 * @property array<string, mixed>|null $status_detail
 */
#[WithoutTimestamps]
class Ability extends Model
{
    use BelongsToGameVersion;

    protected function casts(): array
    {
        return [
            'description' => 'array',
            'static' => 'array',
            'text' => 'array',
            'per_level' => 'array',
            'labelled_values' => 'array',
            'status_detail' => 'array',
        ];
    }

    public function iconUrl(): ?string
    {
        return $this->icon_path !== null ? '/'.$this->icon_path : null;
    }

    /** @return BelongsToMany<Hero, $this> */
    public function heroes(): BelongsToMany
    {
        return $this->belongsToMany(Hero::class, 'hero_abilities')
            ->withPivot(['slot_position', 'required_level', 'max_level', 'level_skip', 'behavior']);
    }
}
