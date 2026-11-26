<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class NotificationSchema
{
    public static function create(): void
    {
        Schema::create('notifications', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('created_by')->nullable();
            $t->string('type'); $t->string('title'); $t->json('data')->nullable(); $t->timestamps();
        });
        Schema::create('notification_recipients', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('notification_id'); $t->string('user_id');
            $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $t) {
                $t->id(); $t->string('user_id'); $t->string('key'); $t->json('value');
                $t->boolean('is_active')->default(true); $t->timestamps();
            });
        }
        config(['webpush.public_key' => null]);
    }
}
