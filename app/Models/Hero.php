<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $game_version_id
 * @property string $hero_code
 * @property string $name
 * @property string|null $faction
 * @property list<string> $aliases
 * @property string $primary_attribute STR, AGI or INT
 * @property string $attack_type MELEE or RANGED
 * @property array<string, mixed> $base_stats
 * @property array<string, mixed>|null $derived_stats
 * @property array<string, mixed>|null $profile
 * @property array<string, mixed>|null $traits
 * @property list<array<string, mixed>>|null $roles
 * @property array<string, mixed>|null $explanation
 * @property array<string, mixed>|null $matchup_summary
 * @property string|null $icon_path
 * @property string|null $icon_source
 */
#[WithoutTimestamps]
class Hero extends Model
{
    use BelongsToGameVersion;

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'base_stats' => 'array',
            'derived_stats' => 'array',
            'profile' => 'array',
            'traits' => 'array',
            'roles' => 'array',
            'explanation' => 'array',
            'matchup_summary' => 'array',
        ];
    }

    /** @return BelongsToMany<Ability, $this> */
    public function abilities(): BelongsToMany
    {
        return $this->belongsToMany(Ability::class, 'hero_abilities')
            ->withPivot(['slot_position', 'required_level', 'max_level', 'level_skip', 'behavior'])
            ->orderByPivot('slot_position');
    }

    /** @return HasOne<HeroKnowledge, $this> */
    public function knowledge(): HasOne
    {
        return $this->hasOne(HeroKnowledge::class);
    }

    /** @return HasMany<HeroBuild, $this> */
    public function builds(): HasMany
    {
        return $this->hasMany(HeroBuild::class);
    }

    /** @return HasOne<HeroBuildClaim, $this> */
    public function buildClaims(): HasOne
    {
        return $this->hasOne(HeroBuildClaim::class);
    }

    /** @return HasMany<HeroMatchup, $this> */
    public function matchups(): HasMany
    {
        return $this->hasMany(HeroMatchup::class);
    }

    /** Root-relative URL of the copied icon, or null when there is none. */
    public function iconUrl(): ?string
    {
        return $this->icon_path !== null ? '/'.$this->icon_path : null;
    }
}
