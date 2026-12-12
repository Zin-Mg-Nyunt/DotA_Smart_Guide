<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * One entry of the 6.78c -> 6.83se version diff.
 *
 * @property int $id
 * @property string $entity_type hero, ability, item or constant
 * @property string $entity_code
 * @property string|null $entity_name
 * @property string $status
 * @property array<string, mixed>|null $detail
 */
#[WithoutTimestamps]
class VersionChange extends Model
{
    protected function casts(): array
    {
        return ['detail' => 'array'];
    }
}
