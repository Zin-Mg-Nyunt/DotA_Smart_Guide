<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * User feedback on a hero, item or recommendation. Stores the target code,
 * not a foreign key, so it survives dota:import.
 *
 * @property int $id
 * @property int|null $user_id Null once the account is deleted
 * @property int|null $game_version_id
 * @property string $target_type
 * @property string $target_code
 * @property string $type wrong_data, translation, bad_advice or other
 * @property string $comment
 * @property array<string, mixed>|null $context
 * @property string $status new, reviewed, fixed or wont_fix
 * @property string|null $admin_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'feedback')]
#[Fillable(['game_version_id', 'target_type', 'target_code', 'type', 'comment', 'context'])]
class Feedback extends Model
{
    protected $attributes = [
        'status' => 'new',
    ];

    protected function casts(): array
    {
        return ['context' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<GameVersion, $this> */
    public function gameVersion(): BelongsTo
    {
        return $this->belongsTo(GameVersion::class);
    }
}
