<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A git commit that became (part of) a What's New draft. Kept after merge or delete so it is never imported twice. */
class ReleaseCommit extends Model
{
    protected $fillable = ['hash', 'release_id', 'release_change_id', 'subject', 'committed_at'];

    protected $casts = ['committed_at' => 'datetime'];

    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    public function shortHash(): string
    {
        return substr($this->hash, 0, 7);
    }
}
