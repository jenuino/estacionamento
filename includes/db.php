<?php
/**
 * Conexão PDO com o MySQL.
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = $GLOBALS['app_config'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $c['db_host'],
        $c['db_port'],
        $c['db_name'],
        $c['db_charset']
    );

    try {
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        $msg = !empty($c['debug']) ? $e->getMessage() : 'Erro de conexão com o banco de dados.';
        die(
            '<div style="font-family:sans-serif;max-width:560px;margin:40px auto;padding:20px;'
            . 'border:1px solid #e2b; border-radius:8px;background:#fff5f7">'
            . '<h2>Não foi possível conectar ao banco de dados</h2>'
            . '<p>' . htmlspecialchars($msg) . '</p>'
            . '<p>Verifique se o MySQL do XAMPP está ativo e se o banco <code>'
            . htmlspecialchars($c['db_name']) . '</code> foi importado a partir de <code>sql/schema.sql</code>.</p>'
            . '</div>'
        );
    }

    return $pdo;
}
