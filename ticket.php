<?php
/**
 * Consulta pública de ticket (acessada pelo QR Code). Não exige login.
 */
require __DIR__ . '/includes/bootstrap.php';

$code = get('code');
$ticket = null;
if ($code !== '') {
    $stmt = db()->prepare(
        'SELECT t.*, tf.name AS tariff_name, tf.price_per_minute
         FROM tickets t JOIN tariffs tf ON tf.id = t.tariff_id
         WHERE t.code = ? LIMIT 1'
    );
    $stmt->execute([$code]);
    $ticket = $stmt->fetch();
}

// Para tickets em aberto, calcula uma prévia do valor até agora.
$preview = null;
if ($ticket && $ticket['status'] === 'aberto') {
    $tariff = get_tariff((int) $ticket['tariff_id']);
    $preview = compute_charge($ticket['entry_at'], date('Y-m-d H:i:s'), $tariff);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket <?= e($code) ?> · <?= e(setting('company_name', 'Estacionamento')) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="content" style="max-width:420px;margin-top:24px">
    <?php if (!$ticket): ?>
        <div class="card text-center">
            <div class="login-logo">❓</div>
            <h2>Ticket não encontrado</h2>
            <p class="muted">Verifique o código informado.</p>
        </div>
    <?php else: ?>
        <div class="card receipt">
            <h2><?= e(setting('company_name', 'Estacionamento')) ?></h2>
            <p class="center muted">Comprovante de Estacionamento</p>
            <div class="center" style="margin:10px 0">
                <span class="badge <?= e(status_class($ticket['status'])) ?>"><?= e(status_label($ticket['status'])) ?></span>
            </div>
            <table>
                <tr><td>Código</td><td><b><?= e($ticket['code']) ?></b></td></tr>
                <tr><td>Placa</td><td><?= e($ticket['plate']) ?></td></tr>
                <?php if ($ticket['model']): ?><tr><td>Veículo</td><td><?= e($ticket['model']) ?></td></tr><?php endif; ?>
                <tr><td>Tarifa</td><td><?= e($ticket['tariff_name']) ?></td></tr>
                <tr><td>Entrada</td><td><?= e(dt($ticket['entry_at'])) ?></td></tr>
                <tr><td>Saída</td><td><?= e(dt($ticket['exit_at'])) ?></td></tr>
            </table>

            <?php if ($preview): ?>
                <p class="center muted" style="margin-top:10px">Tempo até agora: <?= e(format_duration($preview['real_minutes'])) ?></p>
                <p class="big-amount"><?= e(money($preview['amount'])) ?></p>
                <p class="center muted" style="font-size:.75rem">* valor parcial estimado (em andamento)</p>
            <?php else: ?>
                <p class="total center" style="margin-top:10px">Total: <?= e($ticket['amount'] !== null ? money($ticket['amount']) : '—') ?></p>
                <?php if ($ticket['real_minutes'] !== null): ?>
                    <p class="center muted">Permanência: <?= e(format_duration((int) $ticket['real_minutes'])) ?></p>
                <?php endif; ?>
            <?php endif; ?>

            <div class="center qr" style="margin-top:14px">
                <img src="<?= e(url('qr.php?code=' . urlencode($ticket['code']))) ?>" alt="QR Code do ticket">
            </div>
        </div>
        <button class="btn btn-secondary no-print" onclick="window.print()">🖨️ Imprimir</button>
    <?php endif; ?>
</div>
</body>
</html>
