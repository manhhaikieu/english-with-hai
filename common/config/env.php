<?php

/**
 * Loads root .env values without overriding variables supplied by the server.
 * Production platforms may therefore use either a .env file or native env vars.
 */
$envFile = dirname(__DIR__, 2) . '/.env';
if (!is_file($envFile) || !is_readable($envFile)) {
    return;
}

$values = parse_ini_file($envFile, false, INI_SCANNER_RAW);
if (!is_array($values)) {
    throw new RuntimeException('Unable to parse the root .env file.');
}

foreach ($values as $name => $value) {
    if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $name) || getenv($name) !== false) {
        continue;
    }

    $value = (string)$value;
    putenv($name . '=' . $value);
    $_ENV[$name]    = $value;
    $_SERVER[$name] = $value;
}
