<?php

namespace App\Models;

use App\Enums\ReleaseAudience;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One What's New update, numbered 1, 2, 3… (update numbers, not the system version), with the changes it brings. */
class Release extends Model
{
    use HasUlids, Auditable;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    /** Whole update numbers: 1, 2, 3… */
    public const VERSION_PATTERN = '/^[1-9]\d{0,4}$/';

    protected $fillable = ['version', 'title', 'summary', 'status', 'published_at', 'created_by', 'updated_by'];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function changes(): HasMany
    {
        return $this->hasMany(ReleaseChange::class)->orderBy('sort_order');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)->whereNotNull('published_at');
    }

    /** @param ReleaseAudience[] $audiences */
    public function scopeVisibleTo(Builder $query, array $audiences): Builder
    {
        return $query->published()->whereHas('changes', fn (Builder $q) => $q->forAudiences($audiences));
    }

    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('created_at');
    }

    /** The next update number after the highest one used. Drafts get theirs when they are published. */
    public static function nextVersion(): string
    {
        $numbers = self::whereNotNull('version')->pluck('version')
            ->filter(fn ($v) => preg_match(self::VERSION_PATTERN, $v))->map(fn ($v) => (int) $v);

        return (string) (($numbers->max() ?? 0) + 1);
    }

    public function label(): string
    {
        return $this->version ? "Update {$this->version}" : 'Draft';
    }
}
