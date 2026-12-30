<?php

namespace App\Support;

/**
 * Exchanges the code on the disk while a request still runs on the old code. From the first move on, no other class
 * may be loaded, because it would come from the new version. So this class uses nothing but PHP's own functions.
 */
class Swap
{
    /** Whole parts that move at once. Uploads, .env, storage, public/index.php and public/.htaccess belong to the site and stay. */
    private const PARTS = ['app', 'config', 'database/migrations', 'lang', 'resources', 'routes', 'vendor', 'bootstrap/app.php', 'bootstrap/providers.php', 'artisan', 'composer.json', 'composer.lock', 'version.json'];

    private const KEPT = ['index.php', '.htaccess'];

    /** @var string[] */
    private array $moved = [];

    public function __construct(
        private string $base,
        private string $public,
        private string $ready,
        private string $previous,
        private string $storage,
        private string $state,
    ) {}

    /** @return bool whether the new version is in use. If not, the old one is back. */
    public function run(string $url, string $token, string $version): bool
    {
        ignore_user_abort(true);
        @set_time_limit(600);
        $this->remove($this->previous);
        @mkdir($this->previous.'/bootstrap', 0700, true);
        @mkdir($this->previous.'/database', 0700, true);

        // Styles and pictures have new names in every version, so they are added first and the old ones stay.
        $reason = $this->copy($this->ready.'/public', $this->public) ? null : 'The new styles and pictures could not be copied.';
        $reason ??= $this->exchange();
        $reason ??= $this->ask($url, $token, $version);

        if ($reason !== null) {
            $this->undo();
        }
        $this->forgetCompiled();
        @unlink($this->storage.'/framework/down');
        @unlink($this->storage.'/framework/maintenance.php');
        $state = json_decode((string) @file_get_contents($this->state), true) ?: [];
        file_put_contents($this->state, json_encode(['token' => null, 'result' => $reason === null ? 'done' : 'undone', 'reason' => $reason] + $state));
        $this->remove($this->ready);

        return $reason === null;
    }

    private function exchange(): ?string
    {
        foreach (self::PARTS as $part) {
            if (! file_exists("$this->ready/$part")) {
                continue;
            }
            if (file_exists("$this->base/$part") && ! @rename("$this->base/$part", "$this->previous/$part")) {
                return "The old $part could not be moved.";
            }
            $this->moved[] = $part;
            if (! @rename("$this->ready/$part", "$this->base/$part")) {
                return "The new $part could not be put in place.";
            }
        }
        $this->forgetCompiled();

        return null;
    }

    private function undo(): void
    {
        foreach (array_reverse($this->moved) as $part) {
            $this->remove("$this->base/$part");
            if (file_exists("$this->previous/$part")) {
                @rename("$this->previous/$part", "$this->base/$part");
            }
        }
        // The page addresses its styles through this list.
        if (is_file("$this->previous/manifest.json")) {
            @copy("$this->previous/manifest.json", "$this->public/build/manifest.json");
        }
    }

    /** The new version must start, change the database and say its own name. */
    private function ask(string $url, string $token, string $version): ?string
    {
        // PHP may look at a changed file only every few seconds.
        sleep(PHP_SAPI === 'cli' ? 0 : 4);
        $call = curl_init($url);
        curl_setopt_array($call, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_HTTPHEADER => ["X-Update-Token: $token"], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 300, CURLOPT_CONNECTTIMEOUT => 20]);
        $answer = curl_exec($call);
        $status = curl_getinfo($call, CURLINFO_RESPONSE_CODE);

        return $status === 200 && trim((string) $answer) === $version ? null : "The new version did not start (answer $status).";
    }

    private function forgetCompiled(): void
    {
        foreach (['config', 'packages', 'services', 'events'] as $name) {
            @unlink("$this->base/bootstrap/cache/$name.php");
        }
        array_map('unlink', glob("$this->base/bootstrap/cache/routes-*.php") ?: []);
        array_map('unlink', glob("$this->storage/framework/views/*.php") ?: []);
        clearstatcache(true);
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private function copy(string $from, string $to): bool
    {
        if (is_file("$to/build/manifest.json")) {
            @copy("$to/build/manifest.json", "$this->previous/manifest.json");
        }
        foreach ($this->files($from) as $file) {
            if (in_array($file, self::KEPT, true) || $file === 'build/manifest.json') {
                continue;
            }
            @mkdir(dirname("$to/$file"), 0755, true);
            if (! @copy("$from/$file", "$to/$file")) {
                return false;
            }
        }

        // Last, because it points at the files above.
        return ! is_file("$from/build/manifest.json") || @copy("$from/build/manifest.json", "$to/build/manifest.json");
    }

    /** @return string[] */
    private function files(string $folder, string $inside = ''): array
    {
        $files = [];
        foreach (array_diff(scandir($folder.'/'.$inside) ?: [], ['.', '..']) as $name) {
            $path = $inside === '' ? $name : "$inside/$name";
            $files = is_dir("$folder/$path") ? [...$files, ...$this->files($folder, $path)] : [...$files, $path];
        }

        return $files;
    }

    private function remove(string $path): void
    {
        if (is_dir($path) && ! is_link($path)) {
            foreach (array_diff(scandir($path) ?: [], ['.', '..']) as $name) {
                $this->remove("$path/$name");
            }
            @rmdir($path);
        } elseif (file_exists($path) || is_link($path)) {
            @unlink($path);
        }
    }
}
