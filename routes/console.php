<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ==========================================
// SCHEDULED TASKS - Attendance Automation
// ==========================================

// Auto-sync all online machines every 30 minutes during work hours (07:00-17:00)
Schedule::command('attendance:auto-sync --offline-threshold=7 --chunk=50 --max-pending-per-machine=1 --global-pending-limit=150')
    ->everyThirtyMinutes()
    ->between('07:00', '17:00')
    ->weekdays()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(25)
    ->name('attendance-auto-sync')
    ->description('Auto-sync attendance logs from all online machines');

// Auto-process today's logs every hour during work hours
Schedule::command('attendance:auto-process --chunk=100 --max-records=800')
    ->hourly()
    ->between('08:00', '18:00')
    ->weekdays()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(55)
    ->name('attendance-auto-process')
    ->description('Auto-process today\'s attendance logs to records');

// Auto-fix machine time drift every day at 00:30 (after midnight)
Schedule::command('attendance:auto-fix-time --threshold=60')
    ->dailyAt('00:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(120)
    ->name('attendance-auto-fix-time')
    ->description('Auto-fix machines with time drift > 60 seconds');

// Mark stale sent commands as timeout every minute
Schedule::command('attendance:mark-command-timeouts --minutes=2 --chunk=50')
    ->everyMinute()
    ->withoutOverlapping(1)
    ->name('mark-attendance-command-timeouts')
    ->description('Mark stale sent attendance machine commands as failed');

// Cleanup old completed/failed command history during low traffic hours
Schedule::command('attendance:cleanup-command-history --days=60 --chunk=200 --max-batches=8')
    ->dailyAt('03:10')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(10)
    ->name('cleanup-attendance-command-history')
    ->description('Delete old attendance machine command history in safe batches');

// Check machine time sync status every 2 hours during work hours
Schedule::call(function () {
    $machineIds = \App\Models\AttendanceMachine::query()
        ->where('last_heard_at', '>=', now()->subMinutes(5))
        ->pluck('id');

    if ($machineIds->isEmpty()) {
        return;
    }

    $existingPendingMachineIds = \App\Models\AttendanceMachineCommand::query()
        ->whereIn('attendance_machine_id', $machineIds)
        ->where('command', 'DATA QUERY INFO')
        ->whereIn('status', ['pending', 'sent'])
        ->distinct()
        ->pluck('attendance_machine_id')
        ->all();

    $existingLookup = array_flip($existingPendingMachineIds);
    $queued = 0;

    foreach ($machineIds as $machineId) {
        if (isset($existingLookup[$machineId])) {
            continue;
        }

        \App\Models\AttendanceMachineCommand::create([
                'attendance_machine_id' => $machineId,
                'command' => 'DATA QUERY INFO',
                'status' => 'pending',
        ]);
        $queued++;
    }

    if ($queued > 0) {
        \Illuminate\Support\Facades\Log::info('Scheduled DATA QUERY INFO commands queued', [
            'queued' => $queued,
        ]);
    }
})->everyTwoHours()
    ->between('07:00', '17:00')
    ->weekdays()
    ->timezone('Asia/Jakarta')
    ->name('check-machine-time-sync')
    ->withoutOverlapping(30)
    ->description('Check time sync status on all online machines');

// Cleanup old attendance logs (> 1 year) every month on the 1st at 02:00
Schedule::call(function () {
    $cutoffDate = now()->subYear();
    $chunkSize = 500;
    $maxBatches = 20;
    $deletedTotal = 0;

    for ($batch = 1; $batch <= $maxBatches; $batch++) {
        $ids = \App\Models\AttendanceMachineLog::query()
            ->where('timestamp', '<', $cutoffDate)
            ->orderBy('id')
            ->limit($chunkSize)
            ->pluck('id');

        if ($ids->isEmpty()) {
            break;
        }

        $deleted = \App\Models\AttendanceMachineLog::query()
            ->whereIn('id', $ids)
            ->forceDelete();

        $deletedTotal += $deleted;

        if ($ids->count() < $chunkSize) {
            break;
        }
    }

    if ($deletedTotal > 0) {
        \Illuminate\Support\Facades\Log::info('Scheduled cleanup: deleted old attendance logs in batches.', [
            'deleted' => $deletedTotal,
            'cutoff' => $cutoffDate->toDateTimeString(),
        ]);
    }
})->monthlyOn(1, '02:00')
    ->timezone('Asia/Jakarta')
    ->name('cleanup-old-logs')
    ->withoutOverlapping(120)
    ->description('Cleanup attendance logs older than 1 year');

// Cleanup old machine communications logs to keep table size controlled on shared hosting
Schedule::call(function () {
    $cutoffDate = now()->subDays(14);
    $chunkSize = 500;
    $maxBatches = 20;
    $deletedTotal = 0;

    for ($batch = 1; $batch <= $maxBatches; $batch++) {
        $ids = \App\Models\AttendanceMachineCommunication::query()
            ->where('created_at', '<', $cutoffDate)
            ->orderBy('id')
            ->limit($chunkSize)
            ->pluck('id');

        if ($ids->isEmpty()) {
            break;
        }

        $deleted = \App\Models\AttendanceMachineCommunication::query()
            ->whereIn('id', $ids)
            ->delete();

        $deletedTotal += $deleted;

        if ($ids->count() < $chunkSize) {
            break;
        }
    }

    if ($deletedTotal > 0) {
        \Illuminate\Support\Facades\Log::info('Scheduled cleanup: deleted old attendance machine communications.', [
            'deleted' => $deletedTotal,
            'cutoff' => $cutoffDate->toDateTimeString(),
        ]);
    }
})->dailyAt('03:40')
    ->timezone('Asia/Jakarta')
    ->name('cleanup-attendance-machine-communications')
    ->withoutOverlapping(30)
    ->description('Cleanup attendance machine communications older than 14 days');

// Mark offline machines - Update status of machines not heard from in 5 minutes
Schedule::call(function () {
    \App\Models\AttendanceMachine::where('last_heard_at', '<', now()->subMinutes(5))
        ->where('status', 'online')
        ->update(['status' => 'offline']);
})->everyFiveMinutes()
    ->name('mark-offline-machines')
    ->withoutOverlapping(4)
    ->description('Mark machines as offline if not heard from in 5 minutes');
