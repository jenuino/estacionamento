<?php
/**
 * Cabeçalho/layout padrão. Defina $pageTitle antes de incluir.
 * Inclui a barra de navegação responsiva (mobile-first).
 */
$pageTitle = $pageTitle ?? 'Estacionamento';
$u = current_user();
$role = user_role();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0d6efd">
    <title><?= e($pageTitle) ?> · <?= e(setting('company_name', 'Estacionamento')) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="topbar">
    <button class="nav-toggle" id="navToggle" aria-label="Menu">☰</button>
    <a class="brand" href="<?= e(url(home_for_role($role))) ?>">
        🅿️ <?= e(setting('company_name', 'Estacionamento')) ?>
    </a>
    <span class="topbar-user"><?= e($u['name'] ?? '') ?></span>
</header>

<nav class="sidenav" id="sideNav">
    <?php if ($role === 'admin'): ?>
        <a href="<?= e(url('admin/index.php')) ?>">📊 Painel</a>
        <a href="<?= e(url('operator/index.php')) ?>">🚗 Pátio / Operação</a>
        <a href="<?= e(url('admin/tariffs.php')) ?>">💲 Tarifas</a>
        <a href="<?= e(url('admin/settings.php')) ?>">⚙️ Configurações</a>
        <a href="<?= e(url('admin/users.php')) ?>">👥 Usuários</a>
        <a href="<?= e(url('admin/reports.php')) ?>">📈 Relatórios</a>
    <?php elseif ($role === 'operador'): ?>
        <a href="<?= e(url('operator/index.php')) ?>">🚗 Pátio</a>
        <a href="<?= e(url('operator/entry.php')) ?>">➕ Nova Entrada</a>
    <?php elseif ($role === 'cliente'): ?>
        <a href="<?= e(url('client/index.php')) ?>">🎫 Meus Tickets</a>
    <?php endif; ?>
    <a href="<?= e(url('logout.php')) ?>" class="nav-logout">🚪 Sair</a>
</nav>
<div class="nav-overlay" id="navOverlay"></div>

<main class="content">
<?php foreach (get_flashes() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
