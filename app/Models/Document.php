<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One file of the current snapshot of a repository (Markdown document or asset).
 */
#[Fillable(['kind', 'path', 'name', 'title', 'body', 'front_matter', 'size'])]
class Document extends Model
{
    public const KIND_DOCUMENT = 'document';

    public const KIND_ASSET = 'asset';

    protected function casts(): array
    {
        return [
            'front_matter' => 'array',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class);
    }

    /** @param Builder<Document> $query */
    public function scopeDocuments(Builder $query): void
    {
        $query->where('kind', self::KIND_DOCUMENT);
    }

    public function directory(): string
    {
        $dir = dirname($this->path);

        return $dir === '.' ? '' : $dir;
    }
}
