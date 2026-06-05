<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$openCount    = (int) db()->query("SELECT COUNT(*) FROM tickets WHERE status='aberto'")->fetchColumn();
$todayCount   = (int) db()->query("SELECT COUNT(*) FROM tickets WHERE DATE(entry_at)=CURDATE()")->fetchColumn();
$todayRevenue = (float) db()->query("SELECT COALESCE(SUM(amount),0) FROM tickets WHERE paid=1 AND DATE(exit_at)=CURDATE()")->fetchColumn();
$monthRevenue = (float) db()->query("SELECT COALESCE(SUM(amount),0) FROM tickets WHERE paid=1 AND YEAR(exit_at)=YEAR(CURDATE()) AND MONTH(exit_at)=MONTH(CURDATE())")->fetchColumn();
$userCount    = (int) db()->query("SELECT COUNT(*) FROM users WHERE active=1")->fetchColumn();
$tariffCount  = (int) db()->query("SELECT COUNT(*) FROM tariffs WHERE active=1")->fetchColumn();

$recent = db()->query(
    "SELECT t.*, tf.name AS tariff_name FROM tickets t
     JOIN tariffs tf ON tf.id=t.tariff_id
     ORDER BY t.id DESC LIMIT 8"
)->fetchAll();

$pageTitle = 'Painel';
require __DIR__ . '/../includes/layout_header.php';
?>
<h1>📊 Painel</h1>

<div class="stats">
    <div class="stat"><div class="num"><?= $openCount ?></div><div class="lbl">No pátio agora</div></div>
    <div class="stat"><div class="num"><?= $todayCount ?></div><div class="lbl">Entradas hoje</div></div>
    <div class="stat"><div class="num"><?= e(money($todayRevenue)) ?></div><div class="lbl">Recebido hoje</div></div>
    <div class="stat"><div class="num"><?= e(money($monthRevenue)) ?></div><div class="lbl">Recebido no mês</div></div>
</div>

<div class="row cols-2">
    <a class="btn btn-success" href="<?= e(url('operator/entry.php')) ?>">➕ Nova Entrada</a>
    <a class="btn btn-outline" href="<?= e(url('admin/reports.php')) ?>">📈 Relatórios</a>
</div>

<div class="card" style="margin-top:16px">
    <h2>Atividade recente</h2>
    <?php if (!$recent): ?>
        <p class="muted">Nenhum ticket ainda.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Placa</th><th>Tarifa</th><th>Entrada</th><th>Saída</th><th>Valor</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $t): ?>
                <tr>
                    <td><b><?= e($t['plate']) ?></b></td>
                    <td><?= e($t['tariff_name']) ?></td>
                    <td><?= e(dt($t['entry_at'])) ?></td>
                    <td><?= e(dt($t['exit_at'])) ?></td>
                    <td><?= e($t['amount'] !== null ? money($t['amount']) : '—') ?></td>
                    <td><span class="badge <?= e(status_class($t['status'])) ?>"><?= e(status_label($t['status'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="row cols-3">
    <div class="stat"><div class="num"><?= $userCount ?></div><div class="lbl">Usuários ativos</div></div>
    <div class="stat"><div class="num"><?= $tariffCount ?></div><div class="lbl">Tarifas ativas</div></div>
    <div class="stat"><div class="num"><?= setting('mail_enabled','0')==='1' ? 'Sim' : 'Não' ?></div><div class="lbl">E-mail configurado</div></div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
