<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PushSubscription extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected $hidden = ['endpoint', 'public_key', 'auth_token', 'session_hash'];

    protected function casts(): array
    {
        return ['endpoint' => 'encrypted', 'public_key' => 'encrypted', 'auth_token' => 'encrypted', 'logged_out_at' => 'datetime'];
    }
}
