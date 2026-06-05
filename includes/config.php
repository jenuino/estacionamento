<?php
/**
 * Configuração de banco de dados (compatível com XAMPP).
 *
 * Para personalizar sem alterar este arquivo, crie um "config.local.php"
 * na mesma pasta retornando um array com as chaves que deseja sobrescrever.
 */

$config = [
    // Conexão MySQL (padrão XAMPP: usuário "root" sem senha)
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'estacionamento',
    'db_user' => 'root',
    'db_pass' => '',
    'db_charset' => 'utf8mb4',

    // Exibir erros detalhados (deixe true em ambiente local/desenvolvimento)
    'debug' => true,
];

// Sobrescrita opcional por ambiente (não versionada)
$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $override = require $localFile;
    if (is_array($override)) {
        $config = array_merge($config, $override);
    }
}

return $config;
