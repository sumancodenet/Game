<?php
/**
 * config/env.php — Minimal .env loader (no Composer dependency).
 *
 * Looks for a .env file in the project root (or one level above it) and
 * loads KEY=VALUE pairs into $_ENV / getenv(). Existing real environment
 * variables always win, so Apache SetEnv / system env still work.
 *
 * The .env file is gitignored and blocked from web access by .htaccess.
 */

if (!function_exists('load_env_file')) {
    function load_env_file(): void
    {
        $candidates = [
            dirname(__DIR__) . '/.env',
            dirname(__DIR__, 2) . '/.env',
        ];

        foreach ($candidates as $file) {
            if (!is_file($file) || !is_readable($file)) {
                continue;
            }
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ((array)$lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                if ($key === '') {
                    continue;
                }
                // Strip matching surrounding quotes.
                $len = strlen($value);
                if ($len >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[$len - 1] === $value[0]) {
                    $value = substr($value, 1, -1);
                }
                // Real environment variables take precedence over the file.
                if (getenv($key) !== false || isset($_ENV[$key])) {
                    continue;
                }
                $_ENV[$key] = $value;
                putenv($key . '=' . $value);
            }
            break; // first readable .env wins
        }
    }
}

load_env_file();
