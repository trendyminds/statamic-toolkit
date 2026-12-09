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
    /**
     * Tables whose rows are per-environment noise. Their structure is still exported.
     *
     * @var array<int, string>
     */
    protected const STRUCTURE_ONLY = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public function __invoke(): BinaryFileResponse
    {
        $db = config('database.connections.'.config('database.default'));

        abort_unless(in_array($db['driver'], ['mysql', 'mariadb'], true), 400, 'Database exports require MySQL.');

        $path = storage_path('app/private/'.Str::uuid().'.sql');
        @mkdir(dirname($path), 0755, true);

        // --skip-tz-utc keeps timestamps exactly as Laravel wrote them (UTC),
        // so they don't shift when imported into a MySQL server in another time zone.
        $base = [
            'mysqldump',
            '--host='.$db['host'],
            '--port='.$db['port'],
            '--user='.$db['username'],
            '--single-transaction',
            '--no-tablespaces',
            '--set-gtid-purged=OFF',
            '--skip-tz-utc',
        ];

        $ignore = array_map(fn ($table) => "--ignore-table={$db['database']}.{$table}", self::STRUCTURE_ONLY);

        $this->dump([...$base, ...$ignore, $db['database']], $db['password'], $path);
        $this->dump([...$base, '--no-data', $db['database'], ...self::STRUCTURE_ONLY], $db['password'], $path, append: true);

        $filename = Str::slug(config('app.name')).'-'.app()->environment().'-'.now()->format('Y-m-d-His').'.sql';

        return response()->download($path, $filename, ['Content-Type' => 'application/sql'])->deleteFileAfterSend();
    }

    /**
     * Run mysqldump and write its output to the file.
     */
    protected function dump(array $command, ?string $password, string $path, bool $append = false): void
    {
        $handle = fopen($path, $append ? 'a' : 'w');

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
