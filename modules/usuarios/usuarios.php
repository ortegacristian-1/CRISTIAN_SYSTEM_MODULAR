<?php
function usuarios_render(PDO $pdo): void {
    require_role(['admin']);
    $rows = table($pdo, 'SELECT id, username, full_name, role, active, created_at FROM users ORDER BY id DESC');
    $editId = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT);
    if ($editId === false || $editId < 0) $editId = 0;
    $editing = [];
    if ($editId) {
        $st = $pdo->prepare('SELECT id, username, full_name, role, active FROM users WHERE id = ?');
        $st->execute([$editId]);
        $editing = $st->fetch() ?: [];
        if (!$editing) throw new Exception('El usuario que intentas editar no existe.');
    }
    ?>
    <h1>Administración de usuarios</h1>
    <section class="panel">
        <h3><?= $editId ? 'Modificar usuario' : 'Registrar nuevo usuario' ?></h3>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="action" value="user_save">
            <input type="hidden" name="id" value="<?= $editId ?>">
            <div class="grid">
                <div><label for="full_name">Nombres y apellidos</label><input id="full_name" name="full_name" type="text" class="name-only" maxlength="150" pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñÀ-ÿ .'-]+" value="<?= h($editing['full_name'] ?? '') ?>" required></div>
                <div><label for="username">Nombre de usuario</label><input id="username" name="username" type="text" minlength="3" maxlength="40" value="<?= h($editing['username'] ?? '') ?>" required></div>
                <div><label for="password">Contraseña <?= $editId ? '(dejar vacía para conservar la actual)' : '(mínimo 8 caracteres)' ?></label><input id="password" name="password" type="password" minlength="8" <?= $editId ? '' : 'required' ?>></div>
                <div><label for="role">Tipo de usuario</label><select id="role" name="role">
                    <option value="vendedor" <?= ($editing['role'] ?? '') === 'vendedor' ? 'selected' : '' ?>>Vendedor</option>
                    <option value="supervisor" <?= ($editing['role'] ?? '') === 'supervisor' ? 'selected' : '' ?>>Supervisor</option>
                    <option value="admin" <?= ($editing['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                </select></div>
            </div>
            <button class="btn btn-primary" type="submit"><?= $editId ? 'Guardar cambios' : 'Registrar usuario' ?></button>
            <?php if ($editId): ?><a class="btn btn-light" href="?p=users">Cancelar</a><?php endif; ?>
        </form>
    </section>
    <section class="panel"><div class="table-wrap"><table>
        <tr><th>Nombre de usuario</th><th>Nombres y apellidos</th><th>Tipo de usuario</th><th>Estado de cuenta</th><th>Operaciones</th></tr>
        <?php foreach ($rows as $r): ?><tr>
            <td><?= h($r['username']) ?></td><td><?= h($r['full_name']) ?></td>
            <td><?= $r['role'] === 'admin' ? 'Administrador' : ($r['role'] === 'supervisor' ? 'Supervisor' : 'Vendedor') ?></td>
            <td><?= $r['active'] ? 'Activo' : 'Inactivo' ?></td><td class="actions">
                <a class="btn btn-light" href="?p=users&edit=<?= $r['id'] ?>">Modificar</a>
                <?php if ($r['active']): ?>
                    <form method="post" class="inline" onsubmit="return confirm('¿Deseas desactivar este usuario?');">
                        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="action" value="deactivate"><input type="hidden" name="entity" value="users"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button class="btn btn-light" type="submit" <?= $r['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>Desactivar</button>
                    </form>
                <?php else: ?>
                    <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="action" value="activate"><input type="hidden" name="entity" value="users"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-primary" type="submit">Reactivar</button></form>
                <?php endif; ?>
            </td>
        </tr><?php endforeach; ?>
    </table></div></section>
    <?php
}
if ($page === 'users') usuarios_render($pdo);
