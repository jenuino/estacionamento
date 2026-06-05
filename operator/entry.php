<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('operador', 'admin');

$tariffs = list_tariffs(true);
if (!$tariffs) {
    set_flash('Cadastre ao menos uma tarifa antes de registrar entradas.', 'error');
    redirect('admin/tariffs.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $plate = strtoupper(post('plate'));
    $model = post('model');
    $color = post('color');
    $tariffId = (int) post('tariff_id');
    $clientEmail = post('client_email');

    if ($plate === '') {
        $error = 'Informe a placa do veículo.';
    } elseif (!get_tariff($tariffId)) {
        $error = 'Selecione uma tarifa válida.';
    } elseif ($clientEmail !== '' && !filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'E-mail do cliente inválido.';
    } else {
        $code = generate_ticket_code();
        $stmt = db()->prepare(
            'INSERT INTO tickets (code, plate, model, color, tariff_id, client_email, entry_at, status, operator_entry_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, "aberto", ?)'
        );
        $stmt->execute([
            $code, $plate, $model ?: null, $color ?: null, $tariffId,
            $clientEmail ?: null, date('Y-m-d H:i:s'), current_user()['id'],
        ]);
        set_flash("Entrada registrada! Ticket {$code} criado.", 'success');
        redirect('operator/receipt.php?code=' . urlencode($code));
    }
}

$pageTitle = 'Nova Entrada';
require __DIR__ . '/../includes/layout_header.php';
?>
<h1>➕ Nova Entrada</h1>

<?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>

<div class="card">
    <form method="post">
        <?= csrf_field() ?>
        <div class="field">
            <label for="plate">Placa *</label>
            <input type="text" id="plate" name="plate" required data-upper autofocus
                   placeholder="ABC1D23" value="<?= e(post('plate')) ?>">
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="model">Modelo / descrição</label>
                <input type="text" id="model" name="model" placeholder="Ex.: Gol prata" value="<?= e(post('model')) ?>">
            </div>
            <div class="field">
                <label for="color">Cor</label>
                <input type="text" id="color" name="color" placeholder="Ex.: Prata" value="<?= e(post('color')) ?>">
            </div>
        </div>
        <div class="field">
            <label for="tariff_id">Tarifa *</label>
            <select id="tariff_id" name="tariff_id" required>
                <?php foreach ($tariffs as $tf): ?>
                    <option value="<?= (int) $tf['id'] ?>" <?= $tf['is_default'] ? 'selected' : '' ?>>
                        <?= e($tf['name']) ?> — <?= e(money($tf['price_per_minute'])) ?>/min
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="client_email">E-mail do cliente (opcional)</label>
            <input type="email" id="client_email" name="client_email"
                   placeholder="para enviar o QR Code" value="<?= e(post('client_email')) ?>">
            <div class="help">Se informado, você poderá enviar o ticket/QR Code por e-mail.</div>
        </div>
        <button class="btn btn-success" type="submit">Registrar entrada</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
