<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('operador', 'admin');

$code = get('code') ?: post('code');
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
if ($ticket['status'] !== 'aberto') {
    set_flash('Este ticket já foi finalizado.', 'info');
    redirect('operator/receipt.php?code=' . urlencode($ticket['code']));
}

$tariff = get_tariff((int) $ticket['tariff_id']);
$now = date('Y-m-d H:i:s');
$calc = compute_charge($ticket['entry_at'], $now, $tariff);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $paid = post('paid', '1') === '1';
    $method = post('payment_method');

    $upd = db()->prepare(
        'UPDATE tickets SET exit_at=?, real_minutes=?, billed_minutes=?, amount=?,
            status=?, paid=?, payment_method=?, operator_exit_id=?
         WHERE id=?'
    );
    $upd->execute([
        $now,
        $calc['real_minutes'],
        $calc['billed_minutes'],
        $calc['amount'],
        $paid ? 'pago' : 'fechado',
        $paid ? 1 : 0,
        $paid ? ($method ?: 'dinheiro') : null,
        current_user()['id'],
        $ticket['id'],
    ]);
    set_flash('Saída registrada com sucesso!', 'success');
    redirect('operator/receipt.php?code=' . urlencode($ticket['code']));
}

$pageTitle = 'Registrar Saída';
require __DIR__ . '/../includes/layout_header.php';
?>
<h1>🚙 Registrar Saída</h1>

<div class="card">
    <table class="data" style="min-width:auto;width:100%">
        <tr><th>Placa</th><td><b><?= e($ticket['plate']) ?></b></td></tr>
        <tr><th>Código</th><td><?= e($ticket['code']) ?></td></tr>
        <tr><th>Tarifa</th><td><?= e($ticket['tariff_name']) ?></td></tr>
        <tr><th>Entrada</th><td><?= e(dt($ticket['entry_at'])) ?></td></tr>
        <tr><th>Saída</th><td><?= e(dt($now)) ?></td></tr>
        <tr><th>Permanência</th><td><?= e(format_duration($calc['real_minutes'])) ?></td></tr>
    </table>
    <p class="big-amount"><?= e(money($calc['amount'])) ?></p>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="code" value="<?= e($ticket['code']) ?>">
        <div class="field">
            <label for="paid">Pagamento</label>
            <select id="paid" name="paid">
                <option value="1">Pago agora</option>
                <option value="0">Apenas finalizar (pagar depois)</option>
            </select>
        </div>
        <div class="field">
            <label for="payment_method">Forma de pagamento</label>
            <select id="payment_method" name="payment_method">
                <option value="dinheiro">Dinheiro</option>
                <option value="pix">Pix</option>
                <option value="credito">Cartão de crédito</option>
                <option value="debito">Cartão de débito</option>
            </select>
        </div>
        <button class="btn btn-success" type="submit">Confirmar saída</button>
        <a class="btn btn-secondary" href="<?= e(url('operator/index.php')) ?>" style="margin-top:8px">Cancelar</a>
    </form>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
