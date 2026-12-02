<?php

namespace App\Models;

use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log entry of one sync attempt.
 *
 * @property SyncStatus $status
 * @property SyncTrigger $trigger
 */
#[Fillable(['trigger', 'status', 'commit', 'document_count', 'message', 'started_at', 'finished_at'])]
class SyncRun extends Model
{
    use MassPrunable;

    protected function casts(): array
    {
        return [
            'trigger' => SyncTrigger::class,
            'status' => SyncStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class);
    }

    public function finish(SyncStatus $status, ?string $message = null, array $attributes = []): self
    {
        $this->fill([
            'status' => $status,
            'message' => $message !== null ? mb_substr($message, 0, 4000) : null,
            'finished_at' => now(),
            ...$attributes,
        ])->save();

        return $this;
    }

    public function durationInSeconds(): ?float
    {
        return $this->finished_at
            ? round($this->started_at->diffInMilliseconds($this->finished_at) / 1000, 1)
            : null;
    }

    /** @return Builder<SyncRun> */
    public function prunable(): Builder
    {
        return static::where('started_at', '<', now()->subDays(config('mdview.sync_run_retention_days')));
    }
}
