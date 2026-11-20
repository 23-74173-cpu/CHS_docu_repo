<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VerifySchedulerCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scheduler:verify-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify scheduler cache and lock table availability';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = env('SCHEDULER_CACHE_CONNECTION', 'mysql');

        $this->info("Checking scheduler cache store via connection: {$connection}");

        try {
            $tables = DB::connection($connection)->select("SHOW TABLES");
            $tableNames = array_column($tables, 'Tables_in_' . $connection);

            $schedulerTable = env('SCHEDULER_CACHE_TABLE', 'cache');
            $lockTable = env('SCHEDULER_CACHE_LOCK_TABLE', 'cache_locks');

            if (in_array($schedulerTable, $tableNames)) {
                $this->info("PASS: Scheduler table '{$schedulerTable}' exists.");
            } else {
                $this->error("FAIL: Scheduler table '{$schedulerTable}' not found in connection {$connection}.");
                $this->error("Available tables: " . implode(', ', $tableNames));
                return 1;
            }

            if (in_array($lockTable, $tableNames)) {
                $this->info("PASS: Lock table '{$lockTable}' exists.");
            } else {
                $this->error("FAIL: Lock table '{$lockTable}' not found in connection {$connection}.");
                $this->error("Available tables: " . implode(', ', $tableNames));
                return 1;
            }

            $this->info("All scheduler cache tables verified successfully.");
            return 0;
        } catch (\Exception $e) {
            $this->error("Failed to check scheduler cache: " . $e->getMessage());
            return 1;
        }
    }
}