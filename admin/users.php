<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'save') {
        $id = (int) post('id');
        $name = post('name');
        $email = strtolower(post('email'));
        $role = in_array(post('role'), ['admin', 'operador', 'cliente'], true) ? post('role') : 'cliente';
        $active = post('active') === '1' ? 1 : 0;
        $password = post('password');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('Nome e e-mail válido são obrigatórios.', 'error');
            redirect('admin/users.php');
        }

        // E-mail único
        $chk = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $chk->execute([$email, $id]);
        if ($chk->fetch()) {
            set_flash('Já existe um usuário com este e-mail.', 'error');
            redirect('admin/users.php' . ($id ? '?edit=' . $id : ''));
        }

        if ($id > 0) {
            if ($password !== '') {
                $stmt = db()->prepare('UPDATE users SET name=?, email=?, role=?, active=?, password_hash=? WHERE id=?');
                $stmt->execute([$name, $email, $role, $active, password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                $stmt = db()->prepare('UPDATE users SET name=?, email=?, role=?, active=? WHERE id=?');
                $stmt->execute([$name, $email, $role, $active, $id]);
            }
            set_flash('Usuário atualizado.', 'success');
        } else {
            if ($password === '') {
                set_flash('Defina uma senha para o novo usuário.', 'error');
                redirect('admin/users.php');
            }
            $stmt = db()->prepare('INSERT INTO users (name, email, role, active, password_hash) VALUES (?,?,?,?,?)');
            $stmt->execute([$name, $email, $role, $active, password_hash($password, PASSWORD_DEFAULT)]);
            set_flash('Usuário criado.', 'success');
        }
        redirect('admin/users.php');
    }

    if ($action === 'delete') {
        $id = (int) post('id');
        if ($id === (int) current_user()['id']) {
            set_flash('Você não pode excluir o próprio usuário.', 'error');
        } else {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            set_flash('Usuário excluído.', 'success');
        }
        redirect('admin/users.php');
    }
}

$editId = (int) get('edit');
$edit = null;
if ($editId) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}
$users = db()->query('SELECT * FROM users ORDER BY role, name')->fetchAll();

$roleLabels = ['admin' => 'Administrador', 'operador' => 'Operador', 'cliente' => 'Cliente'];

$pageTitle = 'Usuários';
require __DIR__ . '/../includes/layout_header.php';
?>
<h1>👥 Usuários</h1>

<div class="card">
    <h2><?= $edit ? 'Editar usuário' : 'Novo usuário' ?></h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <div class="row cols-2">
            <div class="field">
                <label for="name">Nome *</label>
                <input type="text" id="name" name="name" required value="<?= e($edit['name'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="email">E-mail *</label>
                <input type="email" id="email" name="email" required value="<?= e($edit['email'] ?? '') ?>">
            </div>
        </div>
        <div class="row cols-2">
            <div class="field">
                <label for="role">Papel</label>
                <select id="role" name="role">
                    <?php foreach ($roleLabels as $val => $lbl): ?>
                        <option value="<?= $val ?>" <?= (($edit['role'] ?? 'cliente')===$val)?'selected':'' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="active">Status</label>
                <select id="active" name="active">
                    <option value="1" <?= (($edit['active'] ?? 1)==1)?'selected':'' ?>>Ativo</option>
                    <option value="0" <?= (isset($edit['active']) && $edit['active']==0)?'selected':'' ?>>Inativo</option>
                </select>
            </div>
        </div>
        <div class="field">
            <label for="password">Senha <?= $edit ? '(deixe em branco para manter)' : '*' ?></label>
            <input type="password" id="password" name="password" <?= $edit ? '' : 'required' ?>>
        </div>
        <div class="btn-row">
            <button class="btn btn-success" type="submit"><?= $edit ? 'Salvar' : 'Criar usuário' ?></button>
            <?php if ($edit): ?><a class="btn btn-secondary" href="<?= e(url('admin/users.php')) ?>">Cancelar</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>Usuários cadastrados</h2>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Nome</th><th>E-mail</th><th>Papel</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $usr): ?>
                <tr>
                    <td><b><?= e($usr['name']) ?></b></td>
                    <td><?= e($usr['email']) ?></td>
                    <td><?= e($roleLabels[$usr['role']] ?? $usr['role']) ?></td>
                    <td><span class="badge <?= $usr['active'] ? 'badge-paid' : 'badge-cancel' ?>"><?= $usr['active'] ? 'Ativo' : 'Inativo' ?></span></td>
                    <td>
                        <div class="btn-row">
                            <a class="btn btn-sm btn-outline" href="<?= e(url('admin/users.php?edit=' . (int) $usr['id'])) ?>">Editar</a>
                            <?php if ((int) $usr['id'] !== (int) current_user()['id']): ?>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $usr['id'] ?>">
                                <button class="btn btn-sm btn-danger" data-confirm="Excluir este usuário?">Excluir</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
