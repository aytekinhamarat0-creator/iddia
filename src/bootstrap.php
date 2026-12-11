<?php
declare(strict_types=1);
ini_set('serialize_precision', '-1'); // JSON'da 1.28 gibi kısa ondalık

define('ROOT', dirname(__DIR__));
define('SRC', ROOT . '/src');
define('STORAGE', ROOT . '/storage');
define('VERSION', '3.3.1');
const SCHEMA_VERSION = 14;

date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

spl_autoload_register(function (string $c) {
    $f = SRC . '/' . $c . '.php';
    if (is_file($f)) require $f;
});
require SRC . '/helpers.php';

if (!is_file(ROOT . '/config.php')) {
    if (PHP_SAPI === 'cli') exit("Kurulum yapılmamış.\n");
    header('Location: install.php');
    exit;
}
$GLOBALS['config'] = require ROOT . '/config.php';
ini_set('display_errors', !empty($GLOBALS['config']['debug']) ? '1' : '0');
error_reporting(E_ALL);

foreach ([STORAGE, STORAGE . '/cache'] as $d) if (!is_dir($d)) @mkdir($d, 0775, true);

if ((int)setting('schema_version', 0) < SCHEMA_VERSION) {
    DB::migrate();
    setting_set('schema_version', SCHEMA_VERSION);
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('oranlab');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']), 'lifetime' => 60 * 60 * 24 * 30]);
    session_start();
}
