<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('UPLOAD_PATH', __DIR__ . '/uploads');

require APP_PATH . '/core/helpers.php';

date_default_timezone_set(config('timezone'));
if (config('debug')) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }

spl_autoload_register(function (string $class) {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $f = APP_PATH . "/$dir/$class.php";
        if (is_file($f)) { require $f; return; }
    }
});

session_name(config('security.session_name'));
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

try {
    (new App())->run();
} catch (Throwable $e) {
    http_response_code(500);
    error_log((string)$e);
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><body style="font-family:sans-serif;padding:2rem">';
    echo '<h1>Something went wrong</h1>';
    echo config('debug') ? '<pre>' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>'
                         : '<p>Please try again later.</p>';
}
