<?php

// This file is the Vercel front controller. Local requests use public/index.php.
$_SERVER['WMS_VERCEL'] = '1';
$_ENV['WMS_VERCEL'] = '1';
putenv('WMS_VERCEL=1');

foreach ([
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => '/tmp/wms.sqlite',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'cookie',
    'LOG_CHANNEL' => 'stderr',
    'VIEW_COMPILED_PATH' => '/tmp/views',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

putenv('DB_URL');
unset($_ENV['DB_URL'], $_SERVER['DB_URL']);

foreach (['/tmp/views', '/tmp/cache'] as $directory) {
    if (! is_dir($directory) && ! mkdir($directory, 0777, true) && ! is_dir($directory)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Unable to create '.$directory;
        exit;
    }
}

$sourceDatabase = __DIR__.'/../database/demo.sqlite';
$runtimeDatabase = '/tmp/wms.sqlite';

if (! is_file($sourceDatabase)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Prepared demo database database/demo.sqlite is missing.';
    exit;
}

if (! is_file($runtimeDatabase) || filesize($runtimeDatabase) === 0) {
    if (! copy($sourceDatabase, $runtimeDatabase)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Unable to copy the demo SQLite database to /tmp/wms.sqlite.';
        exit;
    }
}

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH) ?? '/';

// Vercel strips /api when routing to api/index.php.
if (str_starts_with($path, '/v1')) {
    $_SERVER['REQUEST_URI'] = '/api'.$uri;
}

// Symfony derives pathInfo from SCRIPT_NAME; api/index.php would strip /api again.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';
unset($_SERVER['PATH_INFO'], $_SERVER['ORIG_PATH_INFO']);

chdir(__DIR__.'/../public');
require __DIR__.'/../public/index.php';
