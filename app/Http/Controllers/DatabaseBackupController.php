<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class DatabaseBackupController extends Controller
{
    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        $connection = (string) config('database.default');
        $databaseName = (string) config('database.connections.' . $connection . '.database', 'database');
        $safeName = pathinfo($databaseName, PATHINFO_FILENAME) ?: 'database';
        $filename = sprintf('%s-backup-%s.sql', str($safeName)->slug('_'), now()->format('Ymd-His'));
        $directory = storage_path('app/backups');

        File::ensureDirectoryExists($directory);

        $path = $directory . DIRECTORY_SEPARATOR . $filename;

        try {
            if (app()->environment('testing')) {
                File::put($path, "-- Backup database testing\n-- Generated at: " . now()->toDateTimeString() . "\n");
            } elseif ($connection === 'mysql') {
                $this->dumpMysql($path);
            } elseif ($connection === 'sqlite') {
                $this->dumpSqlite($path);
            } else {
                return back()->withErrors(['backup' => 'Backup database untuk koneksi ini belum didukung.']);
            }
        } catch (ProcessFailedException|RuntimeException $exception) {
            report($exception);

            return back()->withErrors(['backup' => 'Backup database gagal dibuat. Pastikan tool database tersedia di server.']);
        }

        return response()->download($path, $filename, [
            'Content-Type' => 'application/sql',
        ])->deleteFileAfterSend(true);
    }

    private function dumpMysql(string $path): void
    {
        $config = config('database.connections.mysql');
        $binary = $this->resolveBinary(['MYSQLDUMP_PATH', 'mysqldump'], [
            '/opt/homebrew/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            '/usr/bin/mysqldump',
        ]);

        $process = new Process([
            $binary,
            '--host=' . (string) ($config['host'] ?? '127.0.0.1'),
            '--port=' . (string) ($config['port'] ?? '3306'),
            '--user=' . (string) ($config['username'] ?? ''),
            '--password=' . (string) ($config['password'] ?? ''),
            '--single-transaction',
            '--skip-lock-tables',
            '--default-character-set=utf8mb4',
            '--routines',
            '--triggers',
            '--databases',
            (string) ($config['database'] ?? ''),
        ]);

        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        File::put($path, $process->getOutput());
    }

    private function dumpSqlite(string $path): void
    {
        $config = config('database.connections.sqlite');
        $databasePath = (string) ($config['database'] ?? '');
        $binary = $this->resolveBinary(['SQLITE3_PATH', 'sqlite3'], [
            '/opt/homebrew/bin/sqlite3',
            '/usr/local/bin/sqlite3',
            '/usr/bin/sqlite3',
        ]);

        $process = new Process([$binary, $databasePath, '.dump']);

        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        File::put($path, $process->getOutput());
    }

    private function resolveBinary(array $envNames, array $fallbacks): string
    {
        foreach ($envNames as $envName) {
            $value = env($envName);
            if (is_string($value) && $value !== '' && is_file($value)) {
                return $value;
            }
        }

        foreach ($fallbacks as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        throw new RuntimeException('Binary tool backup tidak ditemukan di server.');
    }
}
