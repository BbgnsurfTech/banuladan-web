<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Brings the newest version from GitHub. GitHub only makes a release after every test has passed, and packs it
 * with everything the site needs, so the hosting account needs no Composer, npm or command line.
 *
 * The steps are: a backup, fetch() the release and check it, install() it with Swap. The new version then answers
 * finish() in a fresh PHP process. If it does not answer well, Swap puts the old version back.
 */
class Updates
{
    private const NEEDS = ['app', 'bootstrap/app.php', 'config', 'database/migrations', 'lang', 'public/build/manifest.json', 'resources', 'routes', 'vendor/autoload.php', 'artisan'];

    /** @return array{version: string, build: int, date: ?string} */
    public static function installed(): array
    {
        $about = json_decode((string) @file_get_contents(base_path('version.json')), true) ?: [];

        return ['version' => $about['version'] ?? 'development', 'build' => (int) ($about['build'] ?? 0), 'date' => $about['date'] ?? null];
    }

    /** What GitHub said at the last check. */
    public static function known(): ?array
    {
        return Cache::get('updates.latest');
    }

    public static function available(): ?array
    {
        $latest = self::known();

        return $latest && $latest['build'] > self::installed()['build'] ? $latest : null;
    }

    /** Asks GitHub for the newest release. A plain file is read, because GitHub's API has a low limit that shared servers use up. */
    public static function check(): array
    {
        $answer = Http::timeout(20)->get('https://github.com/'.config('family.repository').'/releases/latest/download/version.json');
        if ($answer->status() === 404) {
            throw new RuntimeException(__('GitHub has no finished version yet.'));
        }
        $latest = $answer->throw()->json();
        if (! is_array($latest) || ! preg_match('/^v[0-9.]+$/', $latest['version'] ?? '') || ! is_int($latest['build'] ?? null)
            || ! preg_match('/^[0-9a-f]{64}$/', $latest['sha256'] ?? '')) {
            throw new RuntimeException(__('GitHub gave an answer that could not be read.'));
        }
        $latest = [
            'version' => $latest['version'], 'build' => $latest['build'], 'sha256' => $latest['sha256'], 'date' => $latest['date'] ?? null,
            'php' => (string) ($latest['php'] ?? '8.3.0'), 'changes' => array_slice(array_filter((array) ($latest['changes'] ?? []), 'is_string'), 0, 30),
            'checked_at' => now()->toIso8601String(),
        ];
        Cache::forever('updates.latest', $latest);

        return $latest;
    }

    public static function checkedLongAgo(): bool
    {
        $latest = self::known();

        return ! $latest || Carbon::parse($latest['checked_at'])->lessThan(now()->subDay());
    }

    /** @return string[] what stands in the way of an update from this page, in plain words */
    public static function obstacles(string $url): array
    {
        $found = [];
        if (is_link(base_path('storage')) || is_link(base_path('.env'))) {
            return [__('GitHub already sends every new version to this site by itself, so there is nothing to do here.')];
        }
        if (is_dir(base_path('.git'))) {
            return [__('This is a copy for programmers. Update it with git.')];
        }
        if (! class_exists(ZipArchive::class)) {
            $found[] = __('PHP has no "zip" extension. Switch it on in cPanel, Select PHP Version, Extensions.');
        }
        foreach ([base_path(), base_path('app'), base_path('bootstrap'), base_path('database'), base_path('vendor'), public_path(), storage_path('app/private')] as $folder) {
            if (! is_writable($folder)) {
                $found[] = __('The site may not write in the folder :folder.', ['folder' => basename($folder)]);
            }
        }
        $free = @disk_free_space(base_path());
        if ($free && $free < 300 * 1024 * 1024) {
            $found[] = __('There is less than 300 MB of free space.');
        }
        try {
            $reached = Http::timeout(15)->get("$url/up/version")->body() === basename(base_path());
        } catch (Throwable) {
            $reached = false;
        }
        if (! $reached) {
            $found[] = __('The site cannot open its own address, so it could not check a new version. Ask the hosting company to allow this.');
        }

        return $found;
    }

    /** Downloads the release, checks that it is exactly what the tests approved, and unpacks it beside the site. */
    public static function fetch(): string
    {
        @set_time_limit(600);
        $latest = self::check();
        if ($latest['build'] <= self::installed()['build']) {
            throw new RuntimeException(__('This site already has the newest version.'));
        }
        if (version_compare(PHP_VERSION, $latest['php'], '<')) {
            throw new RuntimeException(__('The new version needs PHP :version or newer. Change it in cPanel, Select PHP Version.', ['version' => $latest['php']]));
        }

        $folder = self::folder();
        $file = "$folder/site.zip";
        File::deleteDirectory("$folder/ready");
        Http::timeout(400)->connectTimeout(20)->sink($file)
            ->get('https://github.com/'.config('family.repository')."/releases/download/{$latest['version']}/site.zip")->throw();
        if (! hash_equals($latest['sha256'], (string) hash_file('sha256', $file))) {
            File::delete($file);
            throw new RuntimeException(__('The download is damaged or is not the tested version. Nothing was changed. Please try again.'));
        }
        self::unpack($file, "$folder/ready");
        File::delete($file);

        $inside = json_decode((string) @file_get_contents("$folder/ready/version.json"), true);
        if (($inside['version'] ?? null) !== $latest['version']) {
            File::deleteDirectory("$folder/ready");
            throw new RuntimeException(__('The download holds another version than expected. Nothing was changed.'));
        }

        return $latest['version'];
    }

    public static function unpack(string $file, string $to): void
    {
        $zip = new ZipArchive;
        if ($zip->open($file, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(__('The download could not be opened.'));
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with($name, '/') || str_contains($name, '\\') || in_array('..', explode('/', $name), true)) {
                $zip->close();
                throw new RuntimeException(__('The download has a file outside its folder. Nothing was changed.'));
            }
        }
        File::ensureDirectoryExists($to, 0755);
        $done = $zip->extractTo($to);
        $zip->close();
        foreach (self::NEEDS as $part) {
            if (! $done || ! file_exists("$to/$part")) {
                File::deleteDirectory($to);
                throw new RuntimeException(__('The download could not be unpacked. The disk may be full. Nothing was changed.'));
            }
        }
    }

    /** Puts the fetched version in place. After this returns, the running code is no longer the code on the disk. */
    public static function install(string $url): bool
    {
        $ready = self::folder().'/ready';
        $about = json_decode((string) @file_get_contents("$ready/version.json"), true);
        if (! isset($about['version'])) {
            throw new RuntimeException(__('No version is ready. Start the update again.'));
        }
        $token = Str::random(48);
        self::remember(['version' => $about['version'], 'token' => hash('sha256', $token), 'from' => self::installed()['version'], 'result' => 'started']);
        Artisan::call('down', ['--render' => 'errors.503', '--retry' => 60, '--refresh' => 20]);

        return (new Swap(base_path(), public_path(), $ready, self::folder().'/previous', storage_path(), self::folder().'/state.json'))
            ->run("$url/up/update", $token, $about['version']);
    }

    /** Runs inside the new version, in a new process, while visitors see the "being updated" page. */
    public static function finish(string $token): ?string
    {
        $state = self::last();
        if (($state['result'] ?? null) !== 'started' || ! hash_equals($state['token'] ?? '', hash('sha256', $token))) {
            return null;
        }
        @set_time_limit(300);
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('view:clear');
        Cache::forget('updates.latest');

        return self::installed()['version'];
    }

    /** How the last update went: version, from, result (started, done or undone) and reason. */
    public static function last(): array
    {
        return json_decode((string) @file_get_contents(self::folder().'/state.json'), true) ?: [];
    }

    private static function remember(array $state): void
    {
        File::put(self::folder().'/state.json', json_encode($state));
    }

    public static function folder(): string
    {
        $folder = storage_path('app/private/updates');
        File::ensureDirectoryExists($folder, 0700);

        return $folder;
    }
}
