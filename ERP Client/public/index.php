<?php

declare(strict_types=1);

define('ERP_ROOT', dirname(__DIR__));

// Serve existing static assets when running via PHP built-in server
if (PHP_SAPI === 'cli-server') {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $uri;
    if ($uri !== '/' && is_file($file)) {
        return false;
    }
}

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\'            => ERP_ROOT . '/app/',
        'Database\\Seeds\\' => ERP_ROOT . '/database/seeds/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
            $file = $baseDir . $rel . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require ERP_ROOT . '/app/Support/Helpers.php';

use App\Core\Application;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

Application::boot();
Session::start();

$router = new Router();
require ERP_ROOT . '/routes/web.php';
require ERP_ROOT . '/routes/api.php';

$request = new Request();
$router->dispatch($request);
