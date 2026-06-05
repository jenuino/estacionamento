<?php
require __DIR__ . '/includes/bootstrap.php';

$code = get('code');
if ($code === '') {
    http_response_code(400);
    exit('Código não informado.');
}

$stmt = db()->prepare('SELECT code FROM tickets WHERE code = ?');
$stmt->execute([$code]);
if (!$stmt->fetch()) {
    http_response_code(404);
    exit('Ticket não encontrado.');
}

header('Content-Type: image/png');
header('Cache-Control: no-store');
echo qr_png_data(ticket_public_url($code), 7, 2);
