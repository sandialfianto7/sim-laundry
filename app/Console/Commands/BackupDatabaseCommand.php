<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'laundry:backup {--keep=14 : Jumlah file backup terbaru yang dipertahankan}';

    protected $description = 'Buat cadangan basis data MySQL SIM Laundry ke direktori non-publik';

    public function handle(): int
    {
        if (config('database.default') !== 'mysql') {
            $this->error('Perintah backup hanya mendukung koneksi MySQL.');
            return self::FAILURE;
        }

        $conn = config('database.connections.mysql');
        $backupDir = config('laundry.backup_path', storage_path('app/private/backups'));
        File::ensureDirectoryExists($backupDir, 0750, true);

        $filename = sprintf('sim_laundry_%s.sql', now('Asia/Jakarta')->format('Ymd_His'));
        $filePath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        $mysqldump = $this->resolveMysqldumpBinary();
        if (! $mysqldump) {
            $this->error('Biner mysqldump tidak ditemukan di PATH atau instalasi MySQL standar.');
            return self::FAILURE;
        }

        $args = [
            $mysqldump,
            '--single-transaction',
            '--routines',
            '--triggers',
            '--host=' . ($conn['host'] ?? '127.0.0.1'),
            '--port=' . ($conn['port'] ?? 3306),
            '--user=' . ($conn['username'] ?? 'root'),
        ];

        $env = [];
        if (! empty($conn['password'])) {
            $env['MYSQL_PWD'] = $conn['password'];
        }

        $args[] = $conn['database'];

        $process = new Process($args, null, $env, null, 120);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error('Gagal menjalankan mysqldump: ' . trim($process->getErrorOutput()));
            return self::FAILURE;
        }

        File::put($filePath, $process->getOutput());
        $this->info("Backup tersimpan aman (non-publik): {$filePath}");

        $this->pruneOldBackups($backupDir, max(1, (int) $this->option('keep')));

        return self::SUCCESS;
    }

    private function resolveMysqldumpBinary(): ?string
    {
        $candidates = [
            'mysqldump',
            'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe',
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === 'mysqldump') {
                $probe = new Process(['where', 'mysqldump']);
                $probe->run();
                if ($probe->isSuccessful()) {
                    return 'mysqldump';
                }
            } elseif (file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function pruneOldBackups(string $dir, int $keep): void
    {
        $files = collect(File::files($dir))
            ->filter(fn ($f) => $f->getExtension() === 'sql')
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        foreach ($files->slice($keep) as $oldFile) {
            File::delete($oldFile->getPathname());
        }
    }
}
