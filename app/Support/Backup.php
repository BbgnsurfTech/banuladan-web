<?php

namespace App\Support;

use FilesystemIterator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Copies of the whole record in one zip file: every table as lines of JSON, and the files the family added.
 * It is written in PHP only, because shared hosting often has no mysqldump and no command line.
 * A backup holds everyone's names and details, so it stays in private storage.
 */
class Backup
{
    /** These come back by themselves, or would let old sessions in again. */
    private const LEFT_OUT = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'devices', 'phone_notes'];

    private const NAME = '/^\d{8}-\d{6}-(manual|auto|update|restore)-[a-z0-9]{12}\.zip$/';

    public static function folder(): string
    {
        $folder = storage_path('app/private/backups');
        if (! is_dir($folder)) {
            File::makeDirectory($folder, 0700, true, true);
        }
        // In case the web server is ever pointed at the whole folder instead of "public".
        if (! is_file("$folder/.htaccess")) {
            File::put("$folder/.htaccess", "Require all denied\n");
        }

        return $folder;
    }

    /** @return array<int, array{name: string, why: string, made_at: Carbon, size: int}> newest first */
    public static function all(): array
    {
        return collect(File::files(self::folder()))
            ->filter(fn ($file) => preg_match(self::NAME, $file->getFilename()))
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'why' => explode('-', $file->getFilename())[2],
                'made_at' => Carbon::createFromFormat('Ymd-His', substr($file->getFilename(), 0, 15), 'UTC'),
                'size' => $file->getSize(),
            ])->sortByDesc('name')->values()->all();
    }

    /** The full path of a backup, only when the name is one of ours. */
    public static function path(string $name): string
    {
        $path = self::folder().'/'.$name;
        abort_unless(preg_match(self::NAME, $name) && is_file($path), 404);

        return $path;
    }

    /**
     * @param  string  $why  manual, auto, update or restore
     * @param  bool  $voices  also the voice recordings. They are large, so automatic backups leave them out, or the disk would soon be full
     * @return string the name of the new file
     */
    public static function make(string $why, bool $voices = false): string
    {
        self::needsZip();
        @set_time_limit(300);
        $name = now('UTC')->format('Ymd-His')."-$why-".Str::lower(Str::random(12)).'.zip';
        $work = storage_path('app/private/backups/work-'.Str::random(8));
        File::makeDirectory($work, 0700, true);

        try {
            $tables = DB::transaction(fn () => collect(self::tables())->mapWithKeys(fn ($table) => [$table => self::write($table, "$work/$table.jsonl")])->all());
            $about = [
                'format' => 1,
                'made_at' => now('UTC')->toIso8601String(),
                'version' => Updates::installed()['version'],
                'migrations' => DB::table('migrations')->orderBy('id')->pluck('migration')->all(),
                'tables' => $tables,
            ];

            $zip = new ZipArchive;
            $partial = "$work/backup.zip";
            if ($zip->open($partial, ZipArchive::CREATE) !== true) {
                throw new RuntimeException(__('The backup file could not be started.'));
            }
            $zip->addFromString('about.json', json_encode($about, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            foreach (array_keys($tables) as $table) {
                $zip->addFile("$work/$table.jsonl", "tables/$table.jsonl");
            }
            foreach (self::familyFiles($voices) as $inside => $file) {
                $zip->addFile($file, $inside);
            }
            if (! $zip->close()) {
                throw new RuntimeException(__('The backup file could not be written. The disk may be full.'));
            }
            chmod($partial, 0600);
            rename($partial, self::folder()."/$name");
        } finally {
            File::deleteDirectory($work);
        }
        self::tidy();

        return $name;
    }

    /** Puts the record back as it was. What is there now is copied first. */
    public static function restore(string $path): void
    {
        self::needsZip();
        @set_time_limit(600);
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(__('This is not a backup file.'));
        }

        try {
            $about = json_decode((string) $zip->getFromName('about.json'), true);
            if (($about['format'] ?? null) !== 1 || ! is_array($about['tables'] ?? null)) {
                throw new RuntimeException(__('This is not a backup of this platform.'));
            }
            if (array_diff($about['migrations'] ?? [], DB::table('migrations')->pluck('migration')->all())) {
                throw new RuntimeException(__('This backup was made by a newer version. Update the site first.'));
            }
            foreach (array_keys($about['tables']) as $table) {
                if ($zip->locateName("tables/$table.jsonl") === false) {
                    throw new RuntimeException(__('Part of this backup is missing.'));
                }
            }
            self::make('restore');

            Schema::withoutForeignKeyConstraints(fn () => DB::transaction(function () use ($zip, $about) {
                if (DB::getDriverName() === 'sqlite') {
                    DB::statement('PRAGMA defer_foreign_keys = ON');
                }
                $now = self::tables();
                foreach ($now as $table) {
                    DB::table($table)->delete();
                }
                foreach (array_intersect(array_keys($about['tables']), $now) as $table) {
                    self::read($zip, $table, $about['tables'][$table]);
                }
            }));
            self::putFilesBack($zip);
        } finally {
            $zip->close();
        }
        // Everyone signs in again, because the accounts may be older than their sessions.
        DB::table('sessions')->delete();
        // The same for the phones that got notifications.
        DB::table('phone_notes')->delete();
        DB::table('devices')->delete();
        Cache::flush();
    }

    /** Makes the automatic backup when it is time. Called by the scheduler, and when an administrator opens a page. */
    public static function whenDue(): bool
    {
        $days = ['day' => 1, 'week' => 7][config('family.backups.every')] ?? null;
        $last = collect(self::all())->firstWhere('why', 'auto')['made_at'] ?? null;
        // A little early is fine, so that a daily backup does not slip an hour every day.
        if (! $days || ($last && $last->greaterThan(now()->subDays($days)->addHour()))) {
            return false;
        }

        return (bool) Cache::lock('automatic-backup', 600)->get(fn () => self::make('auto'));
    }

    /** Old backups go, except the ones that someone made by hand. */
    private static function tidy(): void
    {
        collect(self::all())->where('why', '!=', 'manual')->slice(max(2, (int) config('family.backups.keep')))
            ->each(fn ($backup) => File::delete(self::folder().'/'.$backup['name']));
        // Left behind when the server stopped halfway.
        foreach (File::directories(self::folder()) as $folder) {
            if (str_starts_with(basename($folder), 'work-') && filemtime($folder) < time() - 86400) {
                File::deleteDirectory($folder);
            }
        }
    }

    /** @return string[] */
    private static function tables(): array
    {
        $all = array_column(Schema::getTables(Schema::getCurrentSchemaName()), 'name');

        return array_values(array_diff(array_filter($all, fn ($table) => ! str_starts_with($table, 'sqlite_')), self::LEFT_OUT));
    }

    private static function write(string $table, string $file): int
    {
        $out = fopen($file, 'w');
        $order = Schema::hasColumn($table, 'id') ? 'id' : Schema::getColumnListing($table)[0];
        $rows = 0;
        foreach (DB::table($table)->orderBy($order)->lazy(500) as $row) {
            if (fwrite($out, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)."\n") === false) {
                throw new RuntimeException(__('The backup could not be written. The disk may be full.'));
            }
            $rows++;
        }
        fclose($out);

        return $rows;
    }

    private static function read(ZipArchive $zip, string $table, int $expected): void
    {
        $columns = array_flip(Schema::getColumnListing($table));
        $in = $zip->getStream("tables/$table.jsonl");
        $rows = [];
        $count = 0;
        while (($line = fgets($in)) !== false) {
            $rows[] = array_intersect_key(json_decode($line, true, flags: JSON_THROW_ON_ERROR), $columns);
            $count++;
            if (count($rows) === 100) {
                DB::table($table)->insert($rows);
                $rows = [];
            }
        }
        fclose($in);
        if ($rows) {
            DB::table($table)->insert($rows);
        }
        if ($count !== $expected) {
            throw new RuntimeException(__('This backup is damaged. Nothing was changed.'));
        }
    }

    /** @return array<string, string> the name in the backup, and where the file is */
    private static function familyFiles(bool $voices): array
    {
        $files = [];
        $left = ['backups', 'updates', 'livewire-tmp', ...($voices ? [] : ['voices'])];
        foreach (['private', 'public'] as $part) {
            $root = storage_path("app/$part");
            if (! is_dir($root)) {
                continue;
            }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
                $inside = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                if ($file->isFile() && $file->getFilename() !== '.gitignore' && ! str_starts_with($inside, 'voices/parts/') && ! ($part === 'private' && in_array(explode('/', $inside)[0], $left, true))) {
                    $files["files/$part/$inside"] = $file->getPathname();
                }
            }
        }

        return $files;
    }

    private static function putFilesBack(ZipArchive $zip): void
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $inside = $zip->getNameIndex($i);
            if (preg_match('#^files/(private|public)/(?!backups/|updates/)(.+)$#', $inside, $part) && ! str_contains($inside, '..') && ! str_ends_with($inside, '/')) {
                $to = storage_path("app/$part[1]/$part[2]");
                File::ensureDirectoryExists(dirname($to));
                File::put($to, $zip->getFromIndex($i));
            }
        }
    }

    private static function needsZip(): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(__('PHP has no "zip" extension. Switch it on in cPanel, Select PHP Version, Extensions.'));
        }
    }
}
