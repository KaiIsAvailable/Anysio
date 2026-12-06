<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\WaterHistoryImportService;
use Illuminate\Console\Command;

class ImportWaterHistory extends Command
{
    protected $signature = 'utilities:import-water-history
        {file? : .xlsx or .csv water bill export (Read Date, Unit Number, Previous, Current, Usage, Bill Amount, Charge Date, Notes)}
        {--account= : Management account (user) ID that owns the units}
        {--dry-run : Show what would be imported without saving}
        {--list : List this account\'s imports (batch IDs) that can be reverted}
        {--revert= : Undo one import by its batch ID: delete its readings and restore the meters}';

    protected $description = 'One-time import of water readings already billed outside Anysio; creates unit water meters and saves the readings as history that is never invoiced';

    public function handle(WaterHistoryImportService $service): int
    {
        $manager = filled($this->option('account')) ? User::find($this->option('account')) : null;
        if (!$manager) {
            $this->error('--account must be an existing management account (user) ID.');
            return self::FAILURE;
        }
        if ($this->option('list')) return $this->listBatches($service, $manager);
        if (filled($this->option('revert'))) return $this->revert($service, $manager, $this->option('revert'));
        $path = (string) $this->argument('file');
        try {
            $rows = $service->readFile($path, pathinfo($path, PATHINFO_EXTENSION));
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $plan = $service->plan($manager, $rows);
        $readings = array_sum(array_map(fn ($unit) => count($unit['readings']), $plan['units']));
        $newMeters = count(array_filter($plan['units'], fn ($unit) => !$unit['meter']));
        $this->info(count($plan['units'])." unit(s) ready: {$readings} reading(s), {$newMeters} new water meter(s).");
        if ($plan['skipped']) {
            $this->warn(count($plan['skipped']).' row group(s) skipped:');
            $this->table(['CSV line(s)', 'Unit no', 'Reason'], $plan['skipped']);
        }
        if ($this->option('dry-run')) {
            $this->line('Dry run: nothing was saved.');
            return self::SUCCESS;
        }
        if (!$plan['units']) return self::SUCCESS;
        if ($this->input->isInteractive() && !$this->confirm('Save these readings now?')) {
            $this->line('Cancelled: nothing was saved.');
            return self::SUCCESS;
        }
        try {
            $result = $service->import($manager, $plan);
        } catch (\Throwable $e) {
            $this->error('Import failed, nothing was saved: '.$e->getMessage());
            return self::FAILURE;
        }
        $this->info("Saved {$result['count']} reading(s). They show in Utilities as history and are never invoiced.");
        $this->line("Batch ID: {$result['batch']}  (undo with --account={$manager->id} --revert={$result['batch']})");
        return self::SUCCESS;
    }

    private function listBatches(WaterHistoryImportService $service, User $manager): int
    {
        $batches = $service->batches($manager);
        if ($batches->isEmpty()) {
            $this->line('No imports found for this account.');
            return self::SUCCESS;
        }
        $this->table(['Batch ID', 'Imported at', 'Readings', 'Meters'], $batches->map(fn ($b) => [$b['batch'],
            $b['imported_at'] ? \Carbon\Carbon::parse($b['imported_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') : '', $b['readings'], $b['meters']])->all());
        return self::SUCCESS;
    }

    private function revert(WaterHistoryImportService $service, User $manager, string $batch): int
    {
        $found = $service->batches($manager)->firstWhere('batch', $batch);
        if (!$found) {
            $this->error("No import with batch ID {$batch} in this account. Use --list to see them.");
            return self::FAILURE;
        }
        $this->warn("This deletes {$found['readings']} imported reading(s) on {$found['meters']} meter(s), removes meters the import created and restores the others.");
        if ($this->input->isInteractive() && !$this->confirm('Revert this import?')) {
            $this->line('Cancelled: nothing was changed.');
            return self::SUCCESS;
        }
        try {
            $result = $service->revert($manager, $batch);
        } catch (\Throwable $e) {
            $this->error('Revert failed, nothing was changed: '.$e->getMessage());
            return self::FAILURE;
        }
        $this->info("Reverted: deleted {$result['readings']} reading(s), removed {$result['meters_removed']} meter(s) created by the import.");
        return self::SUCCESS;
    }
}
