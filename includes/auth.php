<?php
/**
 * Autenticação por sessão e controle de acesso por papel (RBAC).
 * Papéis: admin, operador, cliente.
 */

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function user_role(): ?string
{
    $u = current_user();
    return $u['role'] ?? null;
}

function has_role(string ...$roles): bool
{
    return in_array(user_role(), $roles, true);
}

/** Tenta autenticar com e-mail e senha. Retorna true em caso de sucesso. */
function attempt_login(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
    session_regenerate_id(true);
    return true;
}

function logout(): void
{
    $_SESSION = [];
    session_destroy();
}

/** Exige usuário autenticado; caso contrário envia para o login. */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

/** Exige um dos papéis informados; caso contrário responde 403. */
function require_role(string ...$roles): void
{
    require_login();
    if (!has_role(...$roles)) {
        http_response_code(403);
        die('Acesso negado: você não tem permissão para acessar esta página.');
    }
}

/** Caminho do painel inicial conforme o papel do usuário. */
function home_for_role(?string $role): string
{
    return [
        'admin'    => 'admin/index.php',
        'operador' => 'operator/index.php',
        'cliente'  => 'client/index.php',
    ][$role] ?? 'login.php';
}
