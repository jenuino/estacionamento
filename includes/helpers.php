<?php
/**
 * Funções utilitárias gerais.
 */

/** Escapa texto para saída em HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Monta uma URL absoluta dentro da aplicação respeitando o caminho base. */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_PATH . '/' . $path;
}

/** Redireciona para um caminho interno e encerra a execução. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Formata um valor monetário usando o símbolo configurado. */
function money($value): string
{
    $symbol = setting('currency', 'R$');
    return $symbol . ' ' . number_format((float) $value, 2, ',', '.');
}

/** Formata uma data/hora "Y-m-d H:i:s" para o padrão brasileiro. */
function dt($value, string $format = 'd/m/Y H:i'): string
{
    if (!$value) {
        return '—';
    }
    try {
        $d = new DateTime($value);
        return $d->format($format);
    } catch (Exception $e) {
        return (string) $value;
    }
}

/** Define uma mensagem temporária (flash) exibida na próxima página. */
function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

/** Recupera e limpa as mensagens flash acumuladas. */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/** Lê um campo de POST de forma segura. */
function post(string $key, $default = '')
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

/** Lê um campo de GET de forma segura. */
function get(string $key, $default = '')
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

/** Gera um código alfanumérico único para o ticket. */
function generate_ticket_code(): string
{
    do {
        $code = strtoupper(bin2hex(random_bytes(4))); // 8 caracteres
        $stmt = db()->prepare('SELECT 1 FROM tickets WHERE code = ?');
        $stmt->execute([$code]);
    } while ($stmt->fetch());
    return $code;
}

/** Rótulo amigável para o status do ticket. */
function status_label(string $status): string
{
    return [
        'aberto'    => 'Aberto',
        'fechado'   => 'Fechado (aguard. pagamento)',
        'pago'      => 'Pago',
        'cancelado' => 'Cancelado',
    ][$status] ?? $status;
}

/** Classe CSS para o badge de status. */
function status_class(string $status): string
{
    return [
        'aberto'    => 'badge-open',
        'fechado'   => 'badge-closed',
        'pago'      => 'badge-paid',
        'cancelado' => 'badge-cancel',
    ][$status] ?? '';
}
