<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/mailer.php';
require_role('operador', 'admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('operator/index.php');
}
csrf_check();

$code = post('code');
$to = post('to');

$stmt = db()->prepare('SELECT * FROM tickets WHERE code = ? LIMIT 1');
$stmt->execute([$code]);
$ticket = $stmt->fetch();

if (!$ticket) {
    set_flash('Ticket não encontrado.', 'error');
    redirect('operator/index.php');
}

try {
    send_ticket_email($ticket, $to);
    db()->prepare('UPDATE tickets SET email_sent_at = ?, client_email = ? WHERE id = ?')
        ->execute([date('Y-m-d H:i:s'), $to, $ticket['id']]);
    set_flash("E-mail enviado para {$to}.", 'success');
} catch (Throwable $e) {
    set_flash('Falha ao enviar e-mail: ' . $e->getMessage(), 'error');
}
redirect('operator/receipt.php?code=' . urlencode($code));
