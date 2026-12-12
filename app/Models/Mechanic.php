<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-version mechanics documents: formulas, constants, constants_resolved,
 * damage_tables and matchup_rules.
 *
 * @property int $id
 * @property int $game_version_id
 * @property string $key
 * @property array<string, mixed> $data
 */
#[WithoutTimestamps]
class Mechanic extends Model
{
    use BelongsToGameVersion;

    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
