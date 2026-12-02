<?php

namespace App\Models;

use App\Enums\SourceType;
use App\Enums\SyncStatus;
use App\Enums\Visibility;
use Database\Factories\RepositoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A documentation source: one branch (optionally one sub folder) of a Git repository.
 *
 * @property SourceType $source_type
 * @property Visibility $visibility
 * @property SyncStatus|null $last_sync_status
 */
#[Fillable([
    'name', 'slug', 'description', 'source_type', 'source', 'branch', 'docs_path',
    'visibility', 'webhook_secret', 'access_token',
])]
#[Hidden(['webhook_secret', 'access_token'])]
class Repository extends Model
{
    /** @use HasFactory<RepositoryFactory> */
    use HasFactory;

    protected $attributes = [
        'branch' => 'main',
        'docs_path' => '',
        'visibility' => 'private',
    ];

    protected function casts(): array
    {
        return [
            'source_type' => SourceType::class,
            'visibility' => Visibility::class,
            'last_sync_status' => SyncStatus::class,
            'webhook_secret' => 'encrypted',
            'access_token' => 'encrypted',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Repository $repository) {
            $repository->slug ??= Str::slug($repository->name);
            $repository->docs_path = trim((string) $repository->docs_path, '/');
        });

        static::updating(function (Repository $repository) {
            $repository->docs_path = trim((string) $repository->docs_path, '/');
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<SyncRun, $this> */
    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class)->latest('started_at');
    }

    /** @return HasMany<Document, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function isPublic(): bool
    {
        return $this->visibility === Visibility::Public;
    }

    public function isSynced(): bool
    {
        return $this->current_commit !== null;
    }

    public function shortCommit(): ?string
    {
        return $this->current_commit ? substr($this->current_commit, 0, 8) : null;
    }

    /**
     * Repositories the given user may see.
     *
     * @param  Builder<Repository>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if ($user === null) {
            $query->where('visibility', Visibility::Public->value);
        }
    }

    /**
     * Repositories whose last sync is older than the given number of minutes.
     *
     * @param  Builder<Repository>  $query
     */
    public function scopeStale(Builder $query, int $minutes): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNull('synced_at')
            ->orWhere('synced_at', '<', now()->subMinutes($minutes)));
    }
}
