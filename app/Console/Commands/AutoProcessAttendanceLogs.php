<?php

namespace App\Console\Commands;

use App\Models\AttendanceMachineLog;
use App\Models\AttendanceMachine;
use App\Models\Employee;
use App\Models\EmployeeAttendanceRecord;
use Illuminate\Console\Command;

class AutoProcessAttendanceLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:auto-process
                            {--date= : Process logs for specific date (Y-m-d format)}
                            {--chunk=300 : Number of logs processed per batch}
                            {--max-records=3000 : Maximum logs processed per run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically process attendance machine logs to attendance records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $date = $this->option('date') ? \Carbon\Carbon::parse($this->option('date')) : today();
        $chunkSize = max(50, (int) $this->option('chunk'));
        $maxRecords = max(100, (int) $this->option('max-records'));

        $this->info("Processing attendance logs for: {$date->format('Y-m-d')}");
        $this->info("Chunk size: {$chunkSize}; max records/run: {$maxRecords}");

        $query = AttendanceMachineLog::query()
            ->select(['id', 'attendance_machine_id', 'pin', 'timestamp', 'type'])
            ->whereDate('timestamp', $date)
            ->orderBy('id');

        $totalLogs = (clone $query)->count();

        if ($totalLogs === 0) {
            $this->warn('No logs found for this date.');
            return self::SUCCESS;
        }

        $targetTotal = min($totalLogs, $maxRecords);
        $count = 0;
        $stateByType = [
            '0' => 'check_in',
            '1' => 'check_out',
            '2' => 'break_out',
            '3' => 'break_in',
            '4' => 'ot_in',
            '5' => 'ot_out',
        ];
        $employeeNameCache = [];

        $bar = $this->output->createProgressBar($targetTotal);
        $bar->start();

        $query->chunkById($chunkSize, function ($logs) use (
            &$count,
            $maxRecords,
            &$employeeNameCache,
            $stateByType,
            $bar
        ) {
            if ($count >= $maxRecords) {
                return false;
            }

            $remaining = $maxRecords - $count;
            if ($logs->count() > $remaining) {
                $logs = $logs->take($remaining);
            }

            $machineIds = $logs->pluck('attendance_machine_id')
                ->filter()
                ->unique()
                ->values()
                ->all();

            $machinesById = [];
            if (!empty($machineIds)) {
                $machinesById = AttendanceMachine::query()
                    ->select(['id', 'name', 'master_office_location_id'])
                    ->whereIn('id', $machineIds)
                    ->get()
                    ->keyBy('id')
                    ->all();
            }

            $pinsToLoad = $logs->pluck('pin')
                ->filter()
                ->unique()
                ->reject(fn($pin) => array_key_exists($pin, $employeeNameCache))
                ->values()
                ->all();

            if (!empty($pinsToLoad)) {
                $names = Employee::query()
                    ->whereIn('pin', $pinsToLoad)
                    ->pluck('name', 'pin')
                    ->all();

                foreach ($pinsToLoad as $pin) {
                    $employeeNameCache[$pin] = $names[$pin] ?? null;
                }
            }

            foreach ($logs as $record) {
                $state = $stateByType[(string) $record->type] ?? 'check_in';
                $machine = $record->attendance_machine_id
                    ? ($machinesById[$record->attendance_machine_id] ?? null)
                    : null;

                EmployeeAttendanceRecord::updateOrCreate(
                    ['pin' => $record->pin, 'attendance_time' => $record->timestamp->toDateTimeString(), 'state' => $state],
                    [
                        'employee_name' => ($employeeNameCache[$record->pin] ?? null) ?: "Unknown (PIN: {$record->pin})",
                        'attendance_status' => 'on_time',
                        'device' => $machine?->name,
                        'office_location_id' => $machine?->master_office_location_id,
                    ]
                );

                $count++;
                $bar->advance();
            }

            if ($count >= $maxRecords) {
                return false;
            }
        });

        $bar->finish();
        $this->newLine(2);
        if ($count < $totalLogs) {
            $this->warn("Processed {$count} of {$totalLogs} logs (run limit reached).");
        } else {
            $this->info("✅ Processed {$count} attendance logs.");
        }

        return self::SUCCESS;
    }
}
