<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HandbookChapterRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['handbook_chapter_id', 'data', 'user_id'];

    protected $casts = ['data' => 'array'];

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(HandbookChapter::class, 'handbook_chapter_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
