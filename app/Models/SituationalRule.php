<?php

namespace App\Models;

use App\Concerns\BelongsToGameVersion;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * A threat (for example INVISIBILITY) and the items that answer it.
 *
 * @property int $id
 * @property int $game_version_id
 * @property string $threat
 * @property string $claim_code
 * @property string|null $status
 * @property array<string, list<array<string, mixed>>> $answer_items
 * @property array<string, mixed>|null $hooks
 * @property array<string, mixed>|null $detail
 */
#[WithoutTimestamps]
class SituationalRule extends Model
{
    use BelongsToGameVersion;

    protected function casts(): array
    {
        return [
            'answer_items' => 'array',
            'hooks' => 'array',
            'detail' => 'array',
        ];
    }
}
