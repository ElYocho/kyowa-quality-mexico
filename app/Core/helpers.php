<?php

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function route_name(string $route): string
{
    $route = strtolower(trim($route));
    return preg_match('/^[a-z0-9_-]+$/', $route) ? $route : 'home';
}

function url(string $route, array $params = []): string
{
    $params = array_merge(['route' => $route], $params);
    return 'index.php?' . http_build_query($params);
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function input_string(string $key, int $max = 255): string
{
    $value = trim((string)($_POST[$key] ?? ''));
    return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
}

function input_email(string $key): string
{
    $email = input_string($key, 254);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
}

function selected(string $value, string $current): string
{
    return $value === $current ? 'selected' : '';
}

function checked(string $value, string $current): string
{
    return $value === $current ? 'checked' : '';
}

function input_get_string(string $key, int $max = 255): string
{
    $value = trim((string)($_GET[$key] ?? ''));
    return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
}

function input_get_date(string $key): string
{
    $value = input_get_string($key, 10);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
}

function render(string $view, array $data = []): void
{
    extract($data);
    $viewFile = dirname(__DIR__) . '/Views/' . $view;

    if (!is_file($viewFile)) {
        http_response_code(500);
        exit('Vista no encontrada.');
    }

    require dirname(__DIR__) . '/Views/layouts/main.php';
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
