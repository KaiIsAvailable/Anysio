<?php

namespace App\Models;

use App\Enums\HandbookBook;
use App\Services\HandbookService;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HandbookChapter extends Model
{
    use HasUlids, SoftDeletes, Auditable;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    /** Fields kept in each revision snapshot. */
    public const CONTENT_FIELDS = ['book', 'slug', 'title', 'area', 'sort_order', 'summary', 'body', 'sections', 'routes', 'status'];

    protected $fillable = [
        'book', 'slug', 'title', 'area', 'sort_order', 'summary', 'body',
        'sections', 'routes', 'status', 'published_at', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'book' => HandbookBook::class,
        'sort_order' => 'integer',
        'sections' => 'array',
        'routes' => 'array',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Any change invalidates the cached reader catalogue.
        $flush = fn () => HandbookService::flush();
        static::saved($flush);
        static::deleted($flush);
        static::restored($flush);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(HandbookChapterRevision::class)->latest('id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function key(): string
    {
        return $this->book->value.'/'.$this->slug;
    }

    public function snapshot(): array
    {
        return collect(self::CONTENT_FIELDS)->mapWithKeys(fn ($field) => [
            $field => $field === 'book' ? $this->book?->value : $this->{$field},
        ])->all();
    }
}
