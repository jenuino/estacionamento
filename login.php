<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(home_for_role(user_role()));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = post('email');
    $password = post('password');
    if (attempt_login($email, $password)) {
        redirect(home_for_role(user_role()));
    }
    $error = 'E-mail ou senha inválidos.';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar · <?= e(setting('company_name', 'Estacionamento')) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="login-wrap">
    <form class="login-card" method="post" autocomplete="on">
        <div class="login-logo">🅿️</div>
        <h1><?= e(setting('company_name', 'Estacionamento')) ?></h1>
        <?php if ($error): ?>
            <div class="flash flash-error"><?= e($error) ?></div>
        <?php endif; ?>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required autofocus
                   value="<?= e(post('email')) ?>" placeholder="voce@exemplo.com">
        </div>
        <div class="field">
            <label for="password">Senha</label>
            <input type="password" id="password" name="password" required placeholder="••••••••">
        </div>
        <button class="btn btn-block" type="submit">Entrar</button>
        <p class="help text-center" style="margin-top:16px">
            Acesso de teste: <br>admin@local / admin123
        </p>
    </form>
</div>
</body>
</html>
