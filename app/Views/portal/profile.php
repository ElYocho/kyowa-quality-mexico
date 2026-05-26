<?php
$user = auth_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $nombre = input_string('nombre', 120);
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if ($nombre === '') {
        $errors[] = 'El nombre no puede estar vacio.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $errors[] = 'La contrasena debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Las contrasenas no coinciden.';
    } else {
        if ($password !== '') {
            db()->prepare('UPDATE usuarios SET nombre = ?, password = ? WHERE id = ?')->execute([$nombre, password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        } else {
            db()->prepare('UPDATE usuarios SET nombre = ? WHERE id = ?')->execute([$nombre, $user['id']]);
        }
        audit_log('profile.updated', (int)$user['id'], 'usuarios', (int)$user['id'], ['password_changed' => $password !== '']);
        flash_set('success', 'Perfil actualizado.');
        redirect('profile');
    }
}
?>
<section class="section">
    <div class="section-inner split">
        <aside class="panel">
            <h2>Mi perfil</h2>
            <p><?= e($user['email']) ?></p>
            <p><strong>Rol:</strong> <?= e($user['rol']) ?></p>
        </aside>
        <form class="form" method="post">
            <h2>Actualizar datos</h2>
            <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
            <?= csrf_field() ?>
            <div class="field"><label>Nombre</label><input name="nombre" value="<?= e($user['nombre']) ?>" required></div>
            <div class="field"><label>Nueva contrasena</label><input type="password" name="password"></div>
            <div class="field"><label>Confirmar contrasena</label><input type="password" name="password_confirm"></div>
            <button class="button" type="submit">Guardar cambios</button>
        </form>
    </div>
</section>
