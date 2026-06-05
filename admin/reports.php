<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$from = get('from') ?: date('Y-m-01');
$to   = get('to') ?: date('Y-m-d');
$status = get('status');

$where = 'DATE(t.entry_at) BETWEEN ? AND ?';
$params = [$from, $to];
if (in_array($status, ['aberto', 'fechado', 'pago', 'cancelado'], true)) {
    $where .= ' AND t.status = ?';
    $params[] = $status;
}

$sql = "SELECT t.*, tf.name AS tariff_name FROM tickets t
        JOIN tariffs tf ON tf.id = t.tariff_id
        WHERE $where ORDER BY t.entry_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Totais
$totalAmount = 0.0;
$paidAmount = 0.0;
foreach ($rows as $r) {
    $totalAmount += (float) $r['amount'];
    if ($r['paid']) {
        $paidAmount += (float) $r['amount'];
    }
}

// Exportação CSV
if (get('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="relatorio_estacionamento.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, "\xEF\xBB\xBF"); // BOM p/ Excel
    fputcsv($out, ['Codigo', 'Placa', 'Tarifa', 'Entrada', 'Saida', 'Minutos', 'Valor', 'Status', 'Pago', 'Pagamento'], ';');
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['code'], $r['plate'], $r['tariff_name'], $r['entry_at'], $r['exit_at'],
            $r['real_minutes'], number_format((float) $r['amount'], 2, ',', '.'),
            status_label($r['status']), $r['paid'] ? 'Sim' : 'Não', $r['payment_method'],
        ], ';');
    }
    fclose($out);
    exit;
}

$pageTitle = 'Relatórios';
require __DIR__ . '/../includes/layout_header.php';
$qs = http_build_query(['from' => $from, 'to' => $to, 'status' => $status]);
?>
<h1>📈 Relatórios</h1>

<div class="card">
    <form method="get" class="row cols-3" style="align-items:flex-end">
        <div class="field">
            <label for="from">De</label>
            <input type="date" id="from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="field">
            <label for="to">Até</label>
            <input type="date" id="to" name="to" value="<?= e($to) ?>">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                <?php foreach (['aberto','fechado','pago','cancelado'] as $s): ?>
                    <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= e(status_label($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
    </form>
</div>

<div class="stats">
    <div class="stat"><div class="num"><?= count($rows) ?></div><div class="lbl">Tickets</div></div>
    <div class="stat"><div class="num"><?= e(money($totalAmount)) ?></div><div class="lbl">Valor total</div></div>
    <div class="stat"><div class="num"><?= e(money($paidAmount)) ?></div><div class="lbl">Recebido (pago)</div></div>
</div>

<a class="btn btn-outline" href="<?= e(url('admin/reports.php?' . $qs . '&export=csv')) ?>">⬇️ Exportar CSV</a>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Código</th><th>Placa</th><th>Tarifa</th><th>Entrada</th><th>Saída</th><th>Tempo</th><th>Valor</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="muted">Nenhum registro no período.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><a href="<?= e(url('operator/receipt.php?code=' . urlencode($r['code']))) ?>"><?= e($r['code']) ?></a></td>
                    <td><b><?= e($r['plate']) ?></b></td>
                    <td><?= e($r['tariff_name']) ?></td>
                    <td><?= e(dt($r['entry_at'])) ?></td>
                    <td><?= e(dt($r['exit_at'])) ?></td>
                    <td><?= $r['real_minutes'] !== null ? e(format_duration((int) $r['real_minutes'])) : '—' ?></td>
                    <td><?= $r['amount'] !== null ? e(money($r['amount'])) : '—' ?></td>
                    <td><span class="badge <?= e(status_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
