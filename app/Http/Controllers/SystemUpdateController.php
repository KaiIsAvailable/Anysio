<?php

namespace App\Http\Controllers;

use Database\Seeders\{HandbookSeeder, WhatsNewSeeder};
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\{Artisan, Cache, Log};
use Throwable;

/**
 * Super admin "Run Migrations" button: brings the database up to date, then reloads the
 * content that ships with the code (Handbook chapters and What's New updates).
 */
class SystemUpdateController extends Controller
{
    /** Seeders run after every migration, in this order. Each one is safe to run again. */
    public const SEEDERS = [HandbookSeeder::class, WhatsNewSeeder::class];

    public function __invoke(): RedirectResponse
    {
        $lock = Cache::lock('system-update', 600);
        if (!$lock->get()) {
            return redirect()->route('dashboard')->with('error', 'An update is already running. Try again in a few minutes.');
        }

        @set_time_limit(600);
        $step = 'Migration';

        try {
            Artisan::call('migrate', ['--force' => true]);

            foreach (self::SEEDERS as $seeder) {
                $step = class_basename($seeder);
                Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
            }
        } catch (Throwable $e) {
            Log::error('System update failed', ['step' => $step, 'exception' => $e]);

            return redirect()->route('dashboard')->with('error', "{$step} failed: {$e->getMessage()}");
        } finally {
            $lock->release();
        }

        return redirect()->route('dashboard')->with('success', 'Migrations ran, and the Handbook and What\'s New were reloaded.');
    }
}
