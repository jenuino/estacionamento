<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$keys = [
    'company_name', 'company_doc', 'company_address', 'company_phone',
    'currency', 'timezone',
    'mail_enabled', 'smtp_host', 'smtp_port', 'smtp_secure',
    'smtp_user', 'smtp_pass', 'smtp_from_email', 'smtp_from_name',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($keys as $k) {
        if ($k === 'mail_enabled') {
            setting_set($k, post('mail_enabled') === '1' ? '1' : '0');
        } elseif ($k === 'smtp_pass') {
            // só atualiza a senha se um novo valor for digitado
            $newPass = post('smtp_pass');
            if ($newPass !== '') {
                setting_set($k, $newPass);
            }
        } else {
            setting_set($k, post($k));
        }
    }
    set_flash('Configurações salvas.', 'success');
    redirect('admin/settings.php');
}

$pageTitle = 'Configurações';
require __DIR__ . '/../includes/layout_header.php';
?>
<h1>⚙️ Configurações</h1>

<form method="post">
    <?= csrf_field() ?>

    <div class="card">
        <h2>Dados da empresa</h2>
        <div class="field">
            <label for="company_name">Nome do estacionamento</label>
            <input type="text" id="company_name" name="company_name" value="<?= e(setting('company_name')) ?>">
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="company_doc">CNPJ/CPF</label>
                <input type="text" id="company_doc" name="company_doc" value="<?= e(setting('company_doc')) ?>">
            </div>
            <div class="field">
                <label for="company_phone">Telefone</label>
                <input type="text" id="company_phone" name="company_phone" value="<?= e(setting('company_phone')) ?>">
            </div>
        </div>
        <div class="field">
            <label for="company_address">Endereço</label>
            <input type="text" id="company_address" name="company_address" value="<?= e(setting('company_address')) ?>">
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="currency">Símbolo da moeda</label>
                <input type="text" id="currency" name="currency" value="<?= e(setting('currency')) ?>">
            </div>
            <div class="field">
                <label for="timezone">Fuso horário</label>
                <input type="text" id="timezone" name="timezone" value="<?= e(setting('timezone')) ?>">
                <div class="help">Ex.: America/Sao_Paulo</div>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>E-mail (SMTP) — envio de QR Code</h2>
        <div class="field">
            <label for="mail_enabled">Envio de e-mail</label>
            <select id="mail_enabled" name="mail_enabled">
                <option value="0" <?= setting('mail_enabled','0')!=='1'?'selected':'' ?>>Desativado</option>
                <option value="1" <?= setting('mail_enabled','0')==='1'?'selected':'' ?>>Ativado</option>
            </select>
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="smtp_host">Servidor SMTP</label>
                <input type="text" id="smtp_host" name="smtp_host" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.gmail.com">
            </div>
            <div class="field">
                <label for="smtp_port">Porta</label>
                <input type="number" id="smtp_port" name="smtp_port" value="<?= e(setting('smtp_port')) ?>" placeholder="587">
            </div>
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="smtp_secure">Segurança</label>
                <select id="smtp_secure" name="smtp_secure">
                    <option value="tls" <?= setting('smtp_secure')==='tls'?'selected':'' ?>>TLS (STARTTLS)</option>
                    <option value="ssl" <?= setting('smtp_secure')==='ssl'?'selected':'' ?>>SSL</option>
                    <option value="none" <?= setting('smtp_secure')==='none'?'selected':'' ?>>Nenhuma</option>
                </select>
            </div>
            <div class="field">
                <label for="smtp_user">Usuário SMTP</label>
                <input type="text" id="smtp_user" name="smtp_user" value="<?= e(setting('smtp_user')) ?>" placeholder="seuemail@gmail.com">
            </div>
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="smtp_pass">Senha SMTP</label>
                <input type="password" id="smtp_pass" name="smtp_pass" placeholder="<?= setting('smtp_pass') ? '•••••••• (deixe em branco para manter)' : '' ?>">
                <div class="help">Para Gmail use uma "Senha de app".</div>
            </div>
            <div class="field">
                <label for="smtp_from_email">E-mail remetente</label>
                <input type="email" id="smtp_from_email" name="smtp_from_email" value="<?= e(setting('smtp_from_email')) ?>">
            </div>
        </div>
        <div class="field">
            <label for="smtp_from_name">Nome do remetente</label>
            <input type="text" id="smtp_from_name" name="smtp_from_name" value="<?= e(setting('smtp_from_name')) ?>">
        </div>
    </div>

    <button class="btn btn-success" type="submit">Salvar configurações</button>
</form>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
