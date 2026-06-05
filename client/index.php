<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('cliente', 'admin');

$u = current_user();
$stmt = db()->prepare(
    'SELECT t.*, tf.name AS tariff_name FROM tickets t
     JOIN tariffs tf ON tf.id = t.tariff_id
     WHERE t.client_id = ? OR t.client_email = ?
     ORDER BY t.entry_at DESC LIMIT 200'
);
$stmt->execute([$u['id'], $u['email']]);
$tickets = $stmt->fetchAll();

$pageTitle = 'Meus Tickets';
require __DIR__ . '/../includes/layout_header.php';
?>
<h1>🎫 Meus Tickets</h1>

<?php if (!$tickets): ?>
    <div class="card">
        <p class="muted">Você ainda não possui tickets. Quando o operador informar seu e-mail
        (<b><?= e($u['email']) ?></b>) na entrada, os tickets aparecerão aqui.</p>
    </div>
<?php else: ?>
    <?php foreach ($tickets as $t): ?>
        <div class="card">
            <div class="btn-row" style="justify-content:space-between;align-items:center">
                <div>
                    <b style="font-size:1.1rem"><?= e($t['plate']) ?></b>
                    <span class="badge <?= e(status_class($t['status'])) ?>"><?= e(status_label($t['status'])) ?></span>
                </div>
                <div><?= e($t['amount'] !== null ? money($t['amount']) : '—') ?></div>
            </div>
            <p class="muted" style="margin:6px 0 0">
                <?= e($t['tariff_name']) ?> · Entrada <?= e(dt($t['entry_at'])) ?>
                <?= $t['exit_at'] ? ' · Saída ' . e(dt($t['exit_at'])) : '' ?>
            </p>
            <a class="btn btn-sm btn-outline" style="margin-top:8px" href="<?= e(url('ticket.php?code=' . urlencode($t['code']))) ?>">Ver / QR Code</a>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
