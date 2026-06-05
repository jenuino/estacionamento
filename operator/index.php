<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('operador', 'admin');

$q = get('q');
$params = [];
$where = "t.status = 'aberto'";
if ($q !== '') {
    $where = "(t.plate LIKE ? OR t.code LIKE ?)";
    $params = ["%$q%", "%$q%"];
}

$sql = "SELECT t.*, tf.name AS tariff_name
        FROM tickets t JOIN tariffs tf ON tf.id = t.tariff_id
        WHERE $where
        ORDER BY t.entry_at DESC
        LIMIT 200";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$openCount = (int) db()->query("SELECT COUNT(*) FROM tickets WHERE status='aberto'")->fetchColumn();
$todayCount = (int) db()->query("SELECT COUNT(*) FROM tickets WHERE DATE(entry_at)=CURDATE()")->fetchColumn();
$todayRevenue = (float) db()->query("SELECT COALESCE(SUM(amount),0) FROM tickets WHERE paid=1 AND DATE(exit_at)=CURDATE()")->fetchColumn();

$pageTitle = 'Pátio';
require __DIR__ . '/../includes/layout_header.php';
?>
<h1>Pátio / Operação</h1>

<div class="stats">
    <div class="stat"><div class="num"><?= $openCount ?></div><div class="lbl">No pátio</div></div>
    <div class="stat"><div class="num"><?= $todayCount ?></div><div class="lbl">Entradas hoje</div></div>
    <div class="stat"><div class="num"><?= e(money($todayRevenue)) ?></div><div class="lbl">Recebido hoje</div></div>
</div>

<a class="btn btn-success" href="<?= e(url('operator/entry.php')) ?>">➕ Registrar Nova Entrada</a>

<div class="card" style="margin-top:16px">
    <form method="get" class="btn-row" style="align-items:flex-end">
        <div style="flex:1">
            <label for="q">Buscar veículo</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="placa ou código" data-upper>
        </div>
        <button class="btn btn-sm" type="submit">Buscar</button>
        <?php if ($q !== ''): ?><a class="btn btn-sm btn-secondary" href="<?= e(url('operator/index.php')) ?>">Limpar</a><?php endif; ?>
    </form>
</div>

<div class="card">
    <h2><?= $q !== '' ? 'Resultados da busca' : 'Veículos no pátio' ?></h2>
    <?php if (!$tickets): ?>
        <p class="muted">Nenhum veículo encontrado.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Placa</th><th>Código</th><th>Tarifa</th><th>Entrada</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td><b><?= e($t['plate']) ?></b></td>
                    <td><?= e($t['code']) ?></td>
                    <td><?= e($t['tariff_name']) ?></td>
                    <td><?= e(dt($t['entry_at'])) ?></td>
                    <td><span class="badge <?= e(status_class($t['status'])) ?>"><?= e(status_label($t['status'])) ?></span></td>
                    <td>
                        <?php if ($t['status'] === 'aberto'): ?>
                            <a class="btn btn-sm" href="<?= e(url('operator/exit.php?code=' . urlencode($t['code']))) ?>">Saída</a>
                        <?php else: ?>
                            <a class="btn btn-sm btn-outline" href="<?= e(url('operator/receipt.php?code=' . urlencode($t['code']))) ?>">Ver</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
