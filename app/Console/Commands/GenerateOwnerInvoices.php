<?php

namespace App\Console\Commands;

use App\Services\OwnerBillingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class GenerateOwnerInvoices extends Command
{
    protected $signature = 'invoices:generate-owner {--dry-run : Count invoices without writing anything} {--account= : Limit to one management account ID} {--date= : Billing date to run as (Y-m-d), for testing a billing day other than today}';
    protected $description = "Generate today's owner invoices for active properties, units and rooms from each account's owner billing setting";

    public function handle(OwnerBillingService $service): int
    {
        $accountId = $this->option('account');
        if ($accountId !== null && trim($accountId) === '') {
            $this->error('--account must contain an account ID; refusing an unrestricted run.');
            return self::FAILURE;
        }
        $date = null;
        if (filled($this->option('date'))) {
            try {
                $date = Carbon::createFromFormat('!Y-m-d', $this->option('date'), config('app.timezone'));
            } catch (\Throwable) {
                $date = false;
            }
            if (! $date || $date->format('Y-m-d') !== $this->option('date')) {
                $this->error('--date must be a valid date in Y-m-d format, e.g. 2026-12-01.');
                return self::FAILURE;
            }
        }
        $count = $errors = 0;
        $service->accountsWithRules()->when($accountId !== null, fn ($q) => $q->whereKey($accountId))
            ->chunkById(50, function ($accounts) use ($service, $date, &$count, &$errors) {
                foreach ($accounts as $account) {
                    try {
                        $number = $service->generate($account, $date, dryRun: (bool) $this->option('dry-run'));
                        $count += $number;
                        if ($number) $this->line("Account {$account->id}: {$number} owner invoice(s).");
                    } catch (\Throwable $e) {
                        $errors++;
                        Log::error('Owner invoice generation failed', ['account_id' => $account->id, 'exception' => $e]);
                        $this->error("Failed account {$account->id}: {$e->getMessage()}");
                    }
                }
            });
        $this->info(($this->option('dry-run') ? 'Dry-run eligible' : 'Generated').": {$count}; errors: {$errors}.");
        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
