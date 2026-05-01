<?php
 
define('APP_ROOT', __DIR__);
define('PREVENT_DIRECT_ACCESS', true);
define('ROOT_DIR', APP_ROOT . DIRECTORY_SEPARATOR);
define('APP_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);
define('PUBLIC_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);

header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");
header_remove('X-Powered-By');

require_once 'config.php';

$composer_autoload = __DIR__ . '/vendor/autoload.php';
if (is_file($composer_autoload)) {
    require_once $composer_autoload;
}

if (IS_DEV) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
}

require_once __DIR__ . '/scheme/Database.php';

require_once __DIR__ . '/scheme/helpers.php';
require_once __DIR__ . '/app/helpers/scholar_helper.php';

require_once __DIR__ . '/scheme/Router.php';
$router = new Router();

require_once  __DIR__ . '/routes.php';

$router->run();

