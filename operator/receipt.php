<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('operador', 'admin');

$code = get('code');
$stmt = db()->prepare(
    'SELECT t.*, tf.name AS tariff_name FROM tickets t
     JOIN tariffs tf ON tf.id = t.tariff_id WHERE t.code = ? LIMIT 1'
);
$stmt->execute([$code]);
$ticket = $stmt->fetch();

if (!$ticket) {
    set_flash('Ticket não encontrado.', 'error');
    redirect('operator/index.php');
}

$isOpen = $ticket['status'] === 'aberto';
$pageTitle = 'Comprovante ' . $ticket['code'];
require __DIR__ . '/../includes/layout_header.php';
?>
<h1 class="no-print"><?= $isOpen ? '🎫 Comprovante de Entrada' : '🧾 Comprovante' ?></h1>

<div class="card receipt">
    <h2><?= e(setting('company_name', 'Estacionamento')) ?></h2>
    <?php if (setting('company_address')): ?><p class="center muted"><?= e(setting('company_address')) ?></p><?php endif; ?>
    <?php if (setting('company_phone')): ?><p class="center muted">Tel: <?= e(setting('company_phone')) ?></p><?php endif; ?>
    <p class="center">
        <span class="badge <?= e(status_class($ticket['status'])) ?>"><?= e(status_label($ticket['status'])) ?></span>
    </p>
    <table>
        <tr><td>Código</td><td><b><?= e($ticket['code']) ?></b></td></tr>
        <tr><td>Placa</td><td><?= e($ticket['plate']) ?></td></tr>
        <?php if ($ticket['model']): ?><tr><td>Veículo</td><td><?= e($ticket['model']) ?></td></tr><?php endif; ?>
        <tr><td>Tarifa</td><td><?= e($ticket['tariff_name']) ?></td></tr>
        <tr><td>Entrada</td><td><?= e(dt($ticket['entry_at'])) ?></td></tr>
        <?php if (!$isOpen): ?>
            <tr><td>Saída</td><td><?= e(dt($ticket['exit_at'])) ?></td></tr>
            <tr><td>Permanência</td><td><?= e(format_duration((int) $ticket['real_minutes'])) ?></td></tr>
            <?php if ($ticket['payment_method']): ?><tr><td>Pagamento</td><td><?= e(ucfirst($ticket['payment_method'])) ?></td></tr><?php endif; ?>
        <?php endif; ?>
    </table>

    <?php if (!$isOpen): ?>
        <p class="total center"><?= e(money($ticket['amount'])) ?></p>
    <?php else: ?>
        <p class="center muted" style="margin-top:8px">Guarde este comprovante para a saída.</p>
    <?php endif; ?>

    <div class="center qr" style="margin-top:12px">
        <img src="<?= e(url('qr.php?code=' . urlencode($ticket['code']))) ?>" alt="QR Code">
        <p class="muted" style="font-size:.7rem">Consulte com este QR Code</p>
    </div>
</div>

<div class="btn-row no-print">
    <button class="btn btn-secondary" onclick="window.print()">🖨️ Imprimir</button>
    <?php if ($isOpen): ?>
        <a class="btn btn-success" href="<?= e(url('operator/exit.php?code=' . urlencode($ticket['code']))) ?>">Registrar saída</a>
    <?php endif; ?>
    <a class="btn btn-outline" href="<?= e(url('operator/index.php')) ?>">Voltar ao pátio</a>
</div>

<div class="card no-print">
    <h3>✉️ Enviar por e-mail</h3>
    <?php if (setting('mail_enabled', '0') !== '1'): ?>
        <p class="muted">O envio de e-mail está desativado. Configure o SMTP em
            <a href="<?= e(url('admin/settings.php')) ?>">Configurações</a> (acesso admin).</p>
    <?php else: ?>
        <form method="post" action="<?= e(url('operator/send_email.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="code" value="<?= e($ticket['code']) ?>">
            <div class="field">
                <label for="to">E-mail do destinatário</label>
                <input type="email" id="to" name="to" required value="<?= e($ticket['client_email']) ?>" placeholder="cliente@exemplo.com">
            </div>
            <button class="btn" type="submit">Enviar QR Code por e-mail</button>
        </form>
        <?php if ($ticket['email_sent_at']): ?>
            <p class="help">Último envio: <?= e(dt($ticket['email_sent_at'])) ?></p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
