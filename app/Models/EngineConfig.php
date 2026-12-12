<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * Imported engine settings (for example `ingame_rules`). Engine numbers are
 * read from here, never hard-coded.
 *
 * @property int $id
 * @property string $key
 * @property array<string, mixed> $data
 */
#[WithoutTimestamps]
class EngineConfig extends Model
{
    public const string INGAME_RULES = 'ingame_rules';

    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
