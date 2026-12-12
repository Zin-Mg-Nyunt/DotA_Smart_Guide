<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * A cited source (S-xxx). Shared by both map versions.
 *
 * @property int $id
 * @property string $source_code
 * @property string $title
 * @property string|null $url
 * @property string|null $era
 * @property string|null $notes
 * @property array<string, mixed>|null $data
 */
#[WithoutTimestamps]
class Source extends Model
{
    protected function casts(): array
    {
        return ['data' => 'array'];
    }
}
