<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'db:backup
        {--if-missing-today : Only create a backup if none exists for today}
        {--keep=30 : Number of recent backup files to retain}';

    protected $description = 'Create a safe, timestamped backup of the SQLite database in storage/app/backups';

    public function handle(): int
    {
        $dbPath = config('database.connections.sqlite.database', database_path('database.sqlite'));

        if (! $dbPath || $dbPath === ':memory:' || ! File::exists($dbPath)) {
            $this->error("SQLite database file not found at: {$dbPath}");

            return self::FAILURE;
        }

        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $todayPrefix = 'buildledger_backup_' . now()->format('Y-m-d');

        if ($this->option('if-missing-today')) {
            $existingToday = collect(File::files($backupDir))
                ->first(fn ($file) => str_starts_with($file->getFilename(), $todayPrefix));

            if ($existingToday) {
                $this->info('Backup already exists for today: ' . $existingToday->getFilename());

                return self::SUCCESS;
            }
        }

        $filename = $todayPrefix . '_' . now()->format('H-i-s') . '.sqlite';
        $destination = $backupDir . DIRECTORY_SEPARATOR . $filename;

        try {
            // Use SQLite VACUUM INTO for an atomic, lock-safe consistent snapshot
            $escapedPath = str_replace("'", "''", $destination);
            DB::connection('sqlite')->statement("VACUUM INTO '{$escapedPath}'");
        } catch (Throwable $e) {
            // Safe fallback to filesystem copy if VACUUM INTO is unavailable
            if (! File::copy($dbPath, $destination)) {
                Log::error('BuildLedger database backup failed: ' . $e->getMessage());
                $this->error('Database backup failed: ' . $e->getMessage());

                return self::FAILURE;
            }
        }

        $this->pruneOldBackups($backupDir, max(1, (int) $this->option('keep')));

        $sizeKb = round(File::size($destination) / 1024, 1);
        $message = "Database backup created: {$filename} ({$sizeKb} KB)";
        Log::info('[BuildLedger Backup] ' . $message);
        $this->info($message);

        return self::SUCCESS;
    }

    private function pruneOldBackups(string $backupDir, int $keep): void
    {
        $files = collect(File::files($backupDir))
            ->filter(fn ($file) => str_starts_with($file->getFilename(), 'buildledger_backup_') && $file->getExtension() === 'sqlite')
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->values();

        foreach ($files->slice($keep) as $oldFile) {
            File::delete($oldFile->getPathname());
        }
    }
}
