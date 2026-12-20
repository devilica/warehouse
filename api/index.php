<?php

$host = $_SERVER['HTTP_HOST'] ?? '';
$onVercel = getenv('VERCEL')
    || getenv('VERCEL_ENV')
    || getenv('VERCEL_URL')
    || is_dir('/var/task')
    || str_contains($host, 'vercel.app');

// Project settings may still point at MySQL, file cache, or database sessions.
// The hosted demo always uses writable /tmp paths.
if ($onVercel) {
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
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
    }

    if (! is_file('/tmp/wms.sqlite')) {
        touch('/tmp/wms.sqlite');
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
