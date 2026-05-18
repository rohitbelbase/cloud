<?php
/**
 * Main application configuration.
 * Local secret values are loaded from the .env file if it exists.
 */

function loadEnvFile($filePath)
{
    if (!file_exists($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        $value = trim($value, "\"'");

        if ($name !== '') {
            $_ENV[$name] = $value;
        }
    }
}

function envValue($name, $defaultValue)
{
    if (isset($_ENV[$name]) && $_ENV[$name] !== '') {
        return $_ENV[$name];
    }

    $environmentValue = getenv($name);

    return $environmentValue !== false && $environmentValue !== '' ? $environmentValue : $defaultValue;
}

loadEnvFile(__DIR__ . '/../.env');

define('DB_HOST', envValue('DB_HOST', 'localhost'));
define('DB_NAME', envValue('DB_NAME', 'construction_dashboard'));
define('DB_USER', envValue('DB_USER', 'root'));
define('DB_PASS', envValue('DB_PASS', ''));
define('OPENWEATHER_API_KEY', envValue('OPENWEATHER_API_KEY', 'ADD_YOUR_API_KEY_HERE'));
define('SITE_NAME', 'Construction Project Dashboard');
?>
