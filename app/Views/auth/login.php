<?php
$errors = [];
$notice = '';

if (!empty($_GET['timeout'])) {
    $notice = 'Su sesion expiro por inactividad. Inicie sesion nuevamente.';
}

if (auth_check()) {
    redirect('portal');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        if (!rate_limit('login', 10, 300)) {
            $errors[] = 'Demasiados intentos. Espere unos minutos.';
        }

        $email = input_email('email');
        $password = (string)($_POST['password'] ?? '');

        if (!$errors && $email !== '') {
            $stmt = db()->prepare('SELECT * FROM usuarios WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && (int)($user['activo'] ?? 1) !== 1) {
                $errors[] = 'Cuenta pendiente de activacion o deshabilitada.';
                audit_log('auth.login_inactive', (int)$user['id'], 'usuarios', (int)$user['id']);
            } elseif ($user && !empty($user['bloqueado_hasta']) && strtotime($user['bloqueado_hasta']) > time()) {
                $errors[] = 'Cuenta bloqueada temporalmente.';
            } elseif ($user && password_verify($password, $user['password'])) {
                db()->prepare('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = NOW() WHERE id = ?')->execute([$user['id']]);
                db()->prepare('INSERT INTO historial_accesos (usuario_id, ip) VALUES (?, ?)')->execute([$user['id'], $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
                audit_log('auth.login', (int)$user['id'], 'usuarios', (int)$user['id']);
                auth_login($user);
                redirect('portal');
            } else {
                if ($user) {
                    $attempts = ((int)$user['intentos_fallidos']) + 1;
                    $blocked = $attempts >= 5 ? date('Y-m-d H:i:s', strtotime('+10 minutes')) : null;
                    db()->prepare('UPDATE usuarios SET intentos_fallidos = ?, bloqueado_hasta = ? WHERE id = ?')->execute([$attempts, $blocked, $user['id']]);
                    audit_log('auth.login_failed', (int)$user['id'], 'usuarios', (int)$user['id'], ['attempts' => $attempts]);
                }
                $errors[] = 'Credenciales incorrectas.';
            }
        } else {
            $errors[] = 'Credenciales incorrectas.';
        }
    }

    if ($action === 'register') {
        if (!rate_limit('register', 5, 300)) {
            $errors[] = 'Demasiadas solicitudes de registro.';
        }

        $nombre = input_string('nombre', 120);
        $email = input_email('email');
        $password = (string)($_POST['password'] ?? '');

        if ($nombre === '' || $email === '' || strlen($password) < 8) {
            $errors[] = 'Complete nombre, correo valido y contrasena minima de 8 caracteres.';
        }

        if (!$errors) {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = db()->prepare('INSERT INTO usuarios (nombre, email, password, rol, activo) VALUES (?, ?, ?, "socio", 0)');
                $stmt->execute([$nombre, $email, $hash]);
                $newId = (int)db()->lastInsertId();
                audit_log('auth.register_request', $newId, 'usuarios', $newId, ['email' => $email]);
                flash_set('success', 'Solicitud recibida. Un administrador debe activar su acceso antes de ingresar.');
                redirect('login');
            } catch (PDOException) {
                $errors[] = 'El correo ya esta registrado o no fue posible crear la cuenta.';
            }
        }
    }
}
?>

<section class="auth-page">
    <div class="auth-card">
        <header class="auth-header">
            <img src="assets/img/logo.png" alt="Kyowa Quality">
            <h1>KYOWA QUALITY</h1>
            <p>Portal Oficial · Representacion Mexico</p>
        </header>

        <div class="auth-body">
            <?php $flash = flash_get(); ?>
            <?php if ($notice): ?><div class="alert success"><?= e($notice) ?></div><?php endif; ?>
            <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
            <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>

            <div class="auth-tabs" role="tablist">
                <button type="button" class="auth-tab active" data-auth-tab="login">Acceso a Socios</button>
                <button type="button" class="auth-tab" data-auth-tab="register">Solicitar Acceso</button>
            </div>

            <form method="post" class="auth-form active" data-auth-panel="login">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="login">
                <div class="field">
                    <label>Correo Corporativo</label>
                    <input type="email" name="email" placeholder="correo@empresa.com" required>
                </div>
                <div class="field">
                    <label>Contrasena</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                <button class="button auth-submit" type="submit">Ingresar al portal</button>
                <a href="#" class="auth-link">¿Olvido su contrasena?</a>
            </form>

            <form method="post" class="auth-form" data-auth-panel="register">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="register">
                <div class="field">
                    <label>Nombre y Empresa</label>
                    <input name="nombre" placeholder="Ej: Juan Perez - Empresa S.A." required>
                </div>
                <div class="field">
                    <label>Correo Corporativo</label>
                    <input type="email" name="email" placeholder="correo@empresa.com" required>
                </div>
                <div class="field">
                    <label>Contrasena</label>
                    <input type="password" name="password" placeholder="Minimo 8 caracteres" minlength="8" required>
                </div>
                <button class="button auth-submit" type="submit">Enviar solicitud</button>
            </form>

            <a href="<?= e(url('home')) ?>" class="auth-back">← Volver al sitio principal</a>
        </div>
    </div>
</section>
