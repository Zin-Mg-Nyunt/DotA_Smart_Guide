<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One run of dota:import.
 *
 * @property int $id
 * @property string|null $manifest_built_at
 * @property string|null $manifest_sha256
 * @property int $files
 * @property list<string> $versions
 * @property string $status
 * @property array<string, array<string, int>>|null $counts
 * @property list<string>|null $warnings
 * @property string|null $error
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 */
#[Fillable(['manifest_built_at', 'manifest_sha256', 'files', 'versions', 'status', 'counts', 'warnings', 'error', 'started_at', 'finished_at'])]
class DatasetImport extends Model
{
    public const string STATUS_RUNNING = 'running';

    public const string STATUS_SUCCEEDED = 'succeeded';

    public const string STATUS_FAILED = 'failed';

    protected function casts(): array
    {
        return [
            'versions' => 'array',
            'counts' => 'array',
            'warnings' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
