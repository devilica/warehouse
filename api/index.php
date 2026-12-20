<?php

// Project settings may still point at the old remote database.
// The hosted demo always uses a writable SQLite file under /tmp.
if (getenv('VERCEL') || getenv('VERCEL_ENV') || getenv('VERCEL_URL')) {
    foreach ([
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => '/tmp/wms.sqlite',
        'DB_URL' => '',
    ] as $key => $value) {
        putenv($key.'='.$value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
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
