<?php
/**
 * Geração de QR Code (biblioteca PHP puro empacotada em lib/phpqrcode).
 */

require_once APP_ROOT . '/lib/phpqrcode/qrlib.php';

/** URL pública (absoluta) para consulta do ticket via QR Code. */
function ticket_public_url(string $code): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url('ticket.php?code=' . urlencode($code));
}

/** Retorna os bytes PNG de um QR Code para o texto informado. */
function qr_png_data(string $text, int $size = 6, int $margin = 2): string
{
    // Garante que nenhum aviso/erro seja escrito junto da imagem PNG.
    $prevDisplay = ini_get('display_errors');
    ini_set('display_errors', '0');
    ob_start();
    QRcode::png($text, null, QR_ECLEVEL_M, $size, $margin);
    $data = (string) ob_get_clean();
    ini_set('display_errors', $prevDisplay);
    return $data;
}

/** Retorna um data URI (base64) do QR Code, útil para <img> em e-mails/HTML. */
function qr_data_uri(string $text, int $size = 6, int $margin = 2): string
{
    return 'data:image/png;base64,' . base64_encode(qr_png_data($text, $size, $margin));
}
