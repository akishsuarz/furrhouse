<?php

namespace App\Console\Commands;

use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

// Finds the problems that only show up on a real server: classes that do not exist, file names with the wrong
// capital letters (Windows ignores them, Hostinger's Linux does not), PHP extensions and settings.
class CheckDeployment extends Command
{
    protected $signature = 'deploy:check';

    protected $description = 'Check the project for problems that break on a real server';

    public function handle(): int
    {
        $problems = 0;

        $problems += $this->checkFileNames();
        $problems += $this->checkMissingClasses();
        $problems += $this->checkViewNames();
        $problems += $this->checkEnvironment();

        $this->newLine();

        if ($problems === 0) {
            $this->info('✔ Everything checked is fine.');

            return self::SUCCESS;
        }

        $this->error("✖ {$problems} problem(s) found (see the ✖ lines above).");

        return self::FAILURE;
    }

    private function files(string $dir, string $ext): array
    {
        if (!is_dir($dir)) {
            return [];
        }

        $out = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (str_ends_with($file->getFilename(), $ext)) {
                $out[] = str_replace('\\', '/', $file->getPathname());
            }
        }

        return $out;
    }

    private function relative(string $path): string
    {
        return ltrim(str_replace(str_replace('\\', '/', base_path()), '', $path), '/');
    }

    // 1. Every class must live in a file with exactly the right name and folder.
    private function checkFileNames(): int
    {
        $this->info('1. File and class names');
        $bad = 0;

        foreach ($this->files(app_path(), '.php') as $path) {
            $code = file_get_contents($path);

            if (!preg_match('/^namespace\s+([^;]+);/m', $code, $ns) || !preg_match('/^(?:final\s+|abstract\s+)?(?:class|trait|interface|enum)\s+(\w+)/m', $code, $cls)) {
                continue;
            }

            $expected = str_replace('\\', '/', app_path(str_replace('\\', '/', preg_replace('/^App\\\\?/', '', $ns[1])) . '/' . $cls[1] . '.php'));
            $expected = preg_replace('#/+#', '/', $expected);

            if ($path !== $expected) {
                $bad++;
                $this->error('   ✖ ' . $this->relative($path) . ' declares ' . $ns[1] . '\\' . $cls[1] . ' and should be ' . $this->relative($expected));
            }
        }

        if (!$bad) {
            $this->line('   ✔ every class is in the right file');
        }

        return $bad;
    }

    // 2. Every App\... class used anywhere must exist.
    private function checkMissingClasses(): int
    {
        $this->info('2. Classes that are used');
        $used = [];

        $files = array_merge(
            $this->files(app_path(), '.php'),
            $this->files(base_path('routes'), '.php'),
            $this->files(resource_path('views'), '.blade.php')
        );

        foreach ($files as $path) {
            foreach (preg_split('/\R/', file_get_contents($path)) as $line) {
                if (preg_match('/^\s*(namespace|\*|\/\/)/', $line)) {
                    continue;
                }

                if (preg_match_all('/(?<![A-Za-z0-9_])\\\\?(App\\\\(?:[A-Za-z0-9_]+\\\\)+[A-Za-z0-9_]+)/', $line, $m)) {
                    foreach ($m[1] as $class) {
                        $used[$class][] = $this->relative($path);
                    }
                }
            }
        }

        $bad = 0;

        foreach ($used as $class => $where) {
            if (class_exists($class) || interface_exists($class) || trait_exists($class) || enum_exists($class)) {
                continue;
            }

            // A namespace (a folder), not a class.
            if (is_dir(app_path(str_replace('\\', '/', preg_replace('/^App\\\\/', '', $class))))) {
                continue;
            }

            $bad++;
            $this->error("   ✖ {$class} does not exist. Used in: " . implode(', ', array_slice(array_unique($where), 0, 3)));
        }

        if (!$bad) {
            $this->line('   ✔ every class that is used exists');
        }

        return $bad;
    }

    // 3. Every view name must match a file, capital letters included.
    private function checkViewNames(): int
    {
        $this->info('3. View names');
        $bad = 0;
        $seen = [];

        $files = array_merge(
            $this->files(app_path(), '.php'),
            $this->files(base_path('routes'), '.php'),
            $this->files(resource_path('views'), '.blade.php')
        );

        foreach ($files as $path) {
            if (!preg_match_all("/(?:view\(|@extends\(|@include\(|@includeIf\(|@includeWhen\([^,]+,)\s*'([A-Za-z0-9_.\-]+)'/", file_get_contents($path), $m)) {
                continue;
            }

            foreach ($m[1] as $view) {
                if (isset($seen[$view]) || str_contains($view, '::')) {
                    continue;
                }
                $seen[$view] = true;

                if (!$this->existsExactly(resource_path('views'), explode('.', $view), '.blade.php')) {
                    $bad++;
                    $this->error("   ✖ the view \"{$view}\" has no file called resources/views/" . str_replace('.', '/', $view) . '.blade.php (used in ' . $this->relative($path) . ')');
                }
            }
        }

        if (!$bad) {
            $this->line('   ✔ every view name matches its file');
        }

        return $bad;
    }

    private function existsExactly(string $base, array $parts, string $suffix): bool
    {
        $dir = $base;

        foreach ($parts as $i => $part) {
            $name = $i === count($parts) - 1 ? $part . $suffix : $part;

            if (!is_dir($dir) || !in_array($name, scandir($dir), true)) {
                return false;
            }

            $dir .= '/' . $name;
        }

        return true;
    }

    // 4. PHP, extensions and settings.
    private function checkEnvironment(): int
    {
        $this->info('4. PHP and settings');
        $bad = 0;

        $this->line('   PHP ' . PHP_VERSION . ' · environment: ' . config('app.env') . ' · debug: ' . (config('app.debug') ? 'ON' : 'off'));

        foreach (['mbstring', 'openssl', 'pdo_mysql', 'fileinfo', 'gd', 'zip', 'curl', 'xml', 'ctype', 'json'] as $ext) {
            if (extension_loaded($ext)) {
                continue;
            }
            $bad++;
            $this->error("   ✖ the PHP extension \"{$ext}\" is not enabled" . (in_array($ext, ['gd', 'zip'], true) ? ' (needed for Excel and PDF files)' : ''));
        }

        if (!config('app.key')) {
            $bad++;
            $this->error('   ✖ APP_KEY is empty (run: php artisan key:generate)');
        }

        try {
            DB::connection()->getPdo();
            $this->line('   ✔ the database connects');
        } catch (\Throwable $e) {
            $bad++;
            $this->error('   ✖ the database does not connect: ' . $e->getMessage());
        }

        foreach ([storage_path('app'), storage_path('framework'), storage_path('logs'), base_path('bootstrap/cache')] as $dir) {
            if (!is_dir($dir) || !is_writable($dir)) {
                $bad++;
                $this->error('   ✖ not writable: ' . $this->relative(str_replace('\\', '/', $dir)));
            }
        }

        if (config('mail.default') === 'log') {
            $this->warn('   ! MAIL_MAILER is "log": emails are only written to the log, not sent');
        }
        if (!config('services.gemini.key')) {
            $this->warn('   ! no Gemini key found: the AI chat will use its fallback');
        }
        $this->line('   Payment mode: ' . config('clinic.payment_mode') . ' · timezone: ' . config('app.timezone'));

        if (config('app.env') === 'production' && config('app.debug')) {
            $bad++;
            $this->error('   ✖ APP_DEBUG must be false on the live site');
        }

        return $bad;
    }
}