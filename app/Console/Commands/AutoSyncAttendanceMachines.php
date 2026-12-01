<?php

namespace App\Console\Commands;

use App\Models\AttendanceMachine;
use App\Models\AttendanceMachineCommand;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AutoSyncAttendanceMachines extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:auto-sync
                            {--all : Sync all machines regardless of online status}
                            {--offline-threshold=5 : Online threshold in minutes}
                            {--chunk=100 : Number of machines processed per batch}
                            {--max-pending-per-machine=2 : Max pending/sent commands per machine}
                            {--global-pending-limit=500 : Skip enqueue when global pending/sent is too high}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically sync attendance logs from all online machines';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting automatic attendance machine sync...');
        $offlineThreshold = max(1, (int) $this->option('offline-threshold'));
        $chunkSize = max(25, (int) $this->option('chunk'));
        $maxPendingPerMachine = max(1, (int) $this->option('max-pending-per-machine'));
        $globalPendingLimit = max(50, (int) $this->option('global-pending-limit'));

        $pauseUntilTs = (int) Cache::get('attendance:adms:sync_paused_until_ts', 0);
        if (!$this->option('all') && $pauseUntilTs > now()->timestamp) {
            $remainingMinutes = (int) ceil(($pauseUntilTs - now()->timestamp) / 60);
            $this->warn("Sync temporarily paused due to ADMS connectivity issue. Retry in ~{$remainingMinutes} minute(s).");
            return self::SUCCESS;
        }

        $globalPendingCount = AttendanceMachineCommand::query()
            ->whereIn('status', ['pending', 'sent'])
            ->count();

        if ($globalPendingCount >= $globalPendingLimit) {
            Log::warning('ADMS sync skipped due to backlog guard', [
                'global_pending_count' => $globalPendingCount,
                'global_pending_limit' => $globalPendingLimit,
            ]);
            $this->warn("Backlog guard active. Pending/sent command count: {$globalPendingCount} (limit: {$globalPendingLimit}).");
            return self::SUCCESS;
        }

        // Get machines based on option
        $machineQuery = AttendanceMachine::query()->select(['id', 'name', 'last_heard_at']);

        if ($this->option('all')) {
            $totalMachines = (clone $machineQuery)->count();
            $this->info('Syncing ALL machines (online and offline)...');
        } else {
            // Only sync machines that are online (heard from in last 5 minutes)
            $totalTrackedMachines = AttendanceMachine::query()->count();
            $machineQuery->where('last_heard_at', '>=', now()->subMinutes($offlineThreshold));
            $totalMachines = (clone $machineQuery)->count();

            if ($totalTrackedMachines > 0 && $totalMachines === 0) {
                $pauseUntil = now()->addMinutes(15);
                Cache::put('attendance:adms:sync_paused_until_ts', $pauseUntil->timestamp, $pauseUntil);

                Log::warning('ADMS sync skipped because all tracked machines are offline', [
                    'tracked_machines' => $totalTrackedMachines,
                    'offline_threshold_minutes' => $offlineThreshold,
                    'pause_until' => $pauseUntil->toDateTimeString(),
                ]);
                $this->warn('All tracked machines are offline. Sync paused for 15 minutes to prevent process storms.');
                return self::SUCCESS;
            }

            $this->info('Syncing only ONLINE machines...');
        }

        if ($totalMachines === 0) {
            $this->warn('No machines found to sync.');
            return self::SUCCESS;
        }

        $count = 0;
        $processedMachines = 0;
        $machineQuery->orderBy('id');

        $bar = $this->output->createProgressBar($totalMachines);
        $bar->start();

        $machineQuery->chunkById($chunkSize, function ($machines) use (&$count, &$processedMachines, $maxPendingPerMachine, $bar) {
            foreach ($machines as $machine) {
                $pendingCount = AttendanceMachineCommand::query()
                    ->where('attendance_machine_id', $machine->id)
                    ->whereIn('status', ['pending', 'sent'])
                    ->count();

                if ($pendingCount < $maxPendingPerMachine) {
                    $hasSyncPending = AttendanceMachineCommand::query()
                        ->where('attendance_machine_id', $machine->id)
                        ->where('command', 'DATA QUERY ATTLOG')
                        ->whereIn('status', ['pending', 'sent'])
                        ->exists();

                    if (!$hasSyncPending) {
                        AttendanceMachineCommand::create([
                            'attendance_machine_id' => $machine->id,
                            'command' => 'DATA QUERY ATTLOG',
                            'status' => 'pending',
                        ]);
                        $count++;
                    }
                }

                $processedMachines++;
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);
        $this->info("✅ Sync command sent to {$count} machines.");
        $this->info("Total machines processed: {$processedMachines}");

        if (!$this->option('all')) {
            Cache::forget('attendance:adms:sync_paused_until_ts');
        }

        return self::SUCCESS;
    }
}
