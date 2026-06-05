<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'save') {
        $id = (int) post('id');
        $data = [
            'name'               => post('name'),
            'price_per_minute'   => (float) str_replace(',', '.', post('price_per_minute')),
            'first_minutes_free' => (int) post('first_minutes_free'),
            'minimum_minutes'    => (int) post('minimum_minutes'),
            'minimum_charge'     => (float) str_replace(',', '.', post('minimum_charge')),
            'max_daily_charge'   => (float) str_replace(',', '.', post('max_daily_charge')),
            'rounding'           => post('rounding') === 'hour' ? 'hour' : 'minute',
            'active'             => post('active') === '1' ? 1 : 0,
            'is_default'         => post('is_default') === '1' ? 1 : 0,
        ];

        if ($data['name'] === '') {
            set_flash('Informe o nome da tarifa.', 'error');
            redirect('admin/tariffs.php');
        }

        if ($data['is_default']) {
            db()->query('UPDATE tariffs SET is_default = 0');
        }

        if ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE tariffs SET name=?, price_per_minute=?, first_minutes_free=?, minimum_minutes=?,
                    minimum_charge=?, max_daily_charge=?, rounding=?, active=?, is_default=? WHERE id=?'
            );
            $stmt->execute([
                $data['name'], $data['price_per_minute'], $data['first_minutes_free'], $data['minimum_minutes'],
                $data['minimum_charge'], $data['max_daily_charge'], $data['rounding'], $data['active'], $data['is_default'], $id,
            ]);
            set_flash('Tarifa atualizada.', 'success');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO tariffs (name, price_per_minute, first_minutes_free, minimum_minutes,
                    minimum_charge, max_daily_charge, rounding, active, is_default)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $data['name'], $data['price_per_minute'], $data['first_minutes_free'], $data['minimum_minutes'],
                $data['minimum_charge'], $data['max_daily_charge'], $data['rounding'], $data['active'], $data['is_default'],
            ]);
            set_flash('Tarifa criada.', 'success');
        }
        redirect('admin/tariffs.php');
    }

    if ($action === 'delete') {
        $id = (int) post('id');
        $used = db()->prepare('SELECT COUNT(*) FROM tickets WHERE tariff_id = ?');
        $used->execute([$id]);
        if ((int) $used->fetchColumn() > 0) {
            set_flash('Não é possível excluir: a tarifa está em uso por tickets. Desative-a em vez disso.', 'error');
        } else {
            db()->prepare('DELETE FROM tariffs WHERE id = ?')->execute([$id]);
            set_flash('Tarifa excluída.', 'success');
        }
        redirect('admin/tariffs.php');
    }
}

$editId = (int) get('edit');
$edit = $editId ? get_tariff($editId) : null;
$tariffs = list_tariffs(false);

$pageTitle = 'Tarifas';
require __DIR__ . '/../includes/layout_header.php';
?>
<h1>💲 Tarifas</h1>
<p class="muted">Configure os parâmetros de cobrança por minutagem. Tudo é ajustável aqui.</p>

<div class="card">
    <h2><?= $edit ? 'Editar tarifa' : 'Nova tarifa' ?></h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <div class="field">
            <label for="name">Nome *</label>
            <input type="text" id="name" name="name" required placeholder="Ex.: Carro, Moto, VIP" value="<?= e($edit['name'] ?? '') ?>">
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="price_per_minute">Valor por minuto (<?= e(setting('currency','R$')) ?>) *</label>
                <input type="text" id="price_per_minute" name="price_per_minute" required placeholder="0,20" value="<?= e($edit['price_per_minute'] ?? '0.20') ?>">
            </div>
            <div class="field">
                <label for="rounding">Arredondamento do tempo</label>
                <select id="rounding" name="rounding">
                    <option value="minute" <?= (($edit['rounding'] ?? 'minute')==='minute')?'selected':'' ?>>Por minuto</option>
                    <option value="hour" <?= (($edit['rounding'] ?? '')==='hour')?'selected':'' ?>>Por hora cheia</option>
                </select>
            </div>
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="first_minutes_free">Tolerância grátis (min)</label>
                <input type="number" id="first_minutes_free" name="first_minutes_free" min="0" value="<?= e($edit['first_minutes_free'] ?? '15') ?>">
                <div class="help">Minutos iniciais sem cobrança.</div>
            </div>
            <div class="field">
                <label for="minimum_minutes">Cobrança mínima (min)</label>
                <input type="number" id="minimum_minutes" name="minimum_minutes" min="0" value="<?= e($edit['minimum_minutes'] ?? '30') ?>">
                <div class="help">Tempo mínimo cobrado quando há cobrança.</div>
            </div>
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="minimum_charge">Valor mínimo (<?= e(setting('currency','R$')) ?>)</label>
                <input type="text" id="minimum_charge" name="minimum_charge" placeholder="5,00" value="<?= e($edit['minimum_charge'] ?? '5.00') ?>">
            </div>
            <div class="field">
                <label for="max_daily_charge">Teto por 24h (<?= e(setting('currency','R$')) ?>)</label>
                <input type="text" id="max_daily_charge" name="max_daily_charge" placeholder="0 = sem teto" value="<?= e($edit['max_daily_charge'] ?? '0') ?>">
            </div>
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="active">Status</label>
                <select id="active" name="active">
                    <option value="1" <?= (($edit['active'] ?? 1)==1)?'selected':'' ?>>Ativa</option>
                    <option value="0" <?= (isset($edit['active']) && $edit['active']==0)?'selected':'' ?>>Inativa</option>
                </select>
            </div>
            <div class="field">
                <label for="is_default">Tarifa padrão?</label>
                <select id="is_default" name="is_default">
                    <option value="0" <?= (($edit['is_default'] ?? 0)==0)?'selected':'' ?>>Não</option>
                    <option value="1" <?= (($edit['is_default'] ?? 0)==1)?'selected':'' ?>>Sim</option>
                </select>
            </div>
        </div>
        <div class="btn-row">
            <button class="btn btn-success" type="submit"><?= $edit ? 'Salvar alterações' : 'Criar tarifa' ?></button>
            <?php if ($edit): ?><a class="btn btn-secondary" href="<?= e(url('admin/tariffs.php')) ?>">Cancelar</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>Tarifas cadastradas</h2>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Nome</th><th>/min</th><th>Grátis</th><th>Mín.</th><th>Vlr mín</th><th>Teto 24h</th><th>Arred.</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tariffs as $t): ?>
                <tr>
                    <td><b><?= e($t['name']) ?></b> <?= $t['is_default'] ? '<span class="badge badge-paid">padrão</span>' : '' ?></td>
                    <td><?= e(money($t['price_per_minute'])) ?></td>
                    <td><?= (int) $t['first_minutes_free'] ?> min</td>
                    <td><?= (int) $t['minimum_minutes'] ?> min</td>
                    <td><?= e(money($t['minimum_charge'])) ?></td>
                    <td><?= ((float)$t['max_daily_charge'])>0 ? e(money($t['max_daily_charge'])) : '—' ?></td>
                    <td><?= $t['rounding']==='hour' ? 'Hora' : 'Minuto' ?></td>
                    <td><span class="badge <?= $t['active'] ? 'badge-paid' : 'badge-cancel' ?>"><?= $t['active'] ? 'Ativa' : 'Inativa' ?></span></td>
                    <td>
                        <div class="btn-row">
                            <a class="btn btn-sm btn-outline" href="<?= e(url('admin/tariffs.php?edit=' . (int) $t['id'])) ?>">Editar</a>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                <button class="btn btn-sm btn-danger" data-confirm="Excluir esta tarifa?">Excluir</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
