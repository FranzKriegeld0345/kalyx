<?php

declare(strict_types=1);

// Router script for `kalyx serve` (PHP's built-in server). Files in public/ are served as
// they are, everything else goes to public/index.php, like the nginx setup in production.

$root = (string) realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '.'));
$path = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
$file = realpath($root . $path);

if ($file !== false && is_file($file) && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && !str_ends_with($file, '.php')) {
    return false;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . DIRECTORY_SEPARATOR . 'index.php';

require $root . DIRECTORY_SEPARATOR . 'index.php';
