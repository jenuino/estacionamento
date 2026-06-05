<?php
/**
 * Bootstrap da aplicação: carrega configuração, conexão, helpers e sessão.
 * Todo arquivo PHP da aplicação deve dar require neste arquivo primeiro.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

define('APP_ROOT', dirname(__DIR__));

$GLOBALS['app_config'] = require __DIR__ . '/config.php';

if (!empty($GLOBALS['app_config']['debug'])) {
    // E_DEPRECATED é omitido para evitar ruído das bibliotecas empacotadas
    // (ex.: phpqrcode), cujos avisos poderiam corromper a saída PNG.
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Caminho base da aplicação na URL (ex.: "/estacionamento" no XAMPP, "" no
// servidor embutido do PHP). Calculado a partir do DOCUMENT_ROOT.
$basePath = '';
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']);
    $appRoot = str_replace('\\', '/', APP_ROOT);
    if ($docRoot && strpos($appRoot, $docRoot) === 0) {
        $basePath = rtrim(substr($appRoot, strlen($docRoot)), '/');
    }
}
define('BASE_PATH', $basePath);

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/settings.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/billing.php';
require __DIR__ . '/qrcode.php';
require __DIR__ . '/auth.php';

// Define o fuso horário a partir das configurações (default: America/Sao_Paulo)
date_default_timezone_set(setting('timezone', 'America/Sao_Paulo'));
