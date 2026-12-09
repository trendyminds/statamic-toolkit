<?php

namespace Trendyminds\StatamicToolkit\Http\Controllers;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Downloads a copy of the database as a .sql file for importing locally.
 * Used by the "Database Export" CP utility.
 */
class DatabaseExportController
{
    public function __invoke(): BinaryFileResponse
    {
        $db = config('database.connections.'.config('database.default'));

        abort_unless(in_array($db['driver'], ['mysql', 'mariadb'], true), 400, 'Database exports require MySQL.');

        $path = storage_path('app/private/'.Str::uuid().'.sql');
        @mkdir(dirname($path), 0755, true);

        // Every table, rows included. --skip-tz-utc keeps TIMESTAMP values exactly as
        // stored, so they don't shift when imported into a MySQL server in another time zone.
        $command = [
            'mysqldump',
            '--host='.$db['host'],
            '--port='.$db['port'],
            '--user='.$db['username'],
            '--single-transaction',
            '--no-tablespaces',
            '--set-gtid-purged=OFF',
            '--skip-tz-utc',
            $db['database'],
        ];

        $this->dump($command, $db['password'], $path);

        $filename = Str::slug(config('app.name')).'-'.app()->environment().'-'.now()->format('Y-m-d-His').'.sql';

        return response()->download($path, $filename, ['Content-Type' => 'application/sql'])->deleteFileAfterSend();
    }

    /**
     * Run mysqldump and write its output to the file.
     */
    protected function dump(array $command, ?string $password, string $path): void
    {
        $handle = fopen($path, 'w');

        $result = Process::env(['MYSQL_PWD' => (string) $password])
            ->timeout(300)
            ->run($command, function (string $type, string $output) use ($handle) {
                if ($type === 'out') {
                    fwrite($handle, $output);
                }
            });

        fclose($handle);

        if ($result->failed()) {
            @unlink($path);

            throw new RuntimeException('Database export failed: '.$result->errorOutput());
        }
    }
}
