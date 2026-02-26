<?php
/**
 * TollTrack Pro — Environment & Configuration Loader
 * Loads .env file and initializes application
 */

// Load environment variables
function loadEnv(string $filePath = '.env'): void {
    if (!file_exists($filePath)) {
        // Try .env.example if .env doesn't exist
        if (file_exists('.env.example')) {
            copy('.env.example', '.env');
        } else {
            error_log("Warning: .env file not found");
            return;
        }
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Remove quotes if present
        if (in_array($value[0] ?? null, ['"', "'"])) {
            $value = substr($value, 1, -1);
        }

        $_ENV[$key] = $value;
        putenv("{$key}={$value}");
    }
}

// Load .env on first inclusion
if (empty($_ENV)) {
    loadEnv(__DIR__ . '/../.env');
}
?>
