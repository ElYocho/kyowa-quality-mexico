<?php

function auth_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $user = null;
    if ($user !== null) {
        return $user;
    }

    $stmt = db()->prepare('SELECT id, nombre, email, rol, activo FROM usuarios WHERE id = ?');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;

    if (!$user || (int)$user['activo'] !== 1) {
        auth_logout();
        return null;
    }

    return $user;
}

function auth_check(): bool
{
    return auth_user() !== null;
}

function auth_has_role(array $roles): bool
{
    $user = auth_user();
    return $user && in_array($user['rol'], $roles, true);
}

function auth_login(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['last_activity'] = time();
    $_SESSION['last_regeneration'] = time();
}

function auth_logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

function enforce_session_security(): void
{
    if (empty($_SESSION['user_id'])) {
        return;
    }

    $now = time();
    $idleLimit = 30 * 60;
    $regenerateEvery = 15 * 60;

    if (!empty($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > $idleLimit) {
        auth_logout();
        redirect('login', ['timeout' => 1]);
    }

    if (empty($_SESSION['last_regeneration']) || ($now - (int)$_SESSION['last_regeneration']) > $regenerateEvery) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = $now;
    }

    $_SESSION['last_activity'] = $now;
}
