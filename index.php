<?php

require __DIR__ . '/app/bootstrap.php';

$route = route_name($_GET['route'] ?? 'home');
$routes = [
    'home' => ['view' => 'pages/home.php', 'title' => 'Inicio'],
    'about' => ['view' => 'pages/about.php', 'title' => 'Acerca de'],
    'history' => ['view' => 'pages/history.php', 'title' => 'Historia'],
    'research' => ['view' => 'pages/research.php', 'title' => 'Investigacion y Desarrollo'],
    'news' => ['view' => 'pages/news.php', 'title' => 'Noticias'],
    'contact' => ['view' => 'pages/contact.php', 'title' => 'Contacto'],
    'thanks' => ['view' => 'pages/thanks.php', 'title' => 'Gracias'],
    'privacy' => ['view' => 'pages/privacy.php', 'title' => 'Privacidad'],
    'terms' => ['view' => 'pages/terms.php', 'title' => 'Terminos'],
    'login' => ['view' => 'auth/login.php', 'title' => 'Portal Socios B2B'],
    'logout' => ['view' => 'auth/logout.php', 'title' => 'Salir'],
    'portal' => ['view' => 'portal/index.php', 'title' => 'Portal de Socios', 'auth' => true],
    'profile' => ['view' => 'portal/profile.php', 'title' => 'Mi Perfil', 'auth' => true],
    'admin' => ['view' => 'admin/index.php', 'title' => 'Panel Administrativo', 'auth' => true, 'roles' => ['superadmin', 'admin', 'vendedor']],
    'export_leads' => ['view' => 'admin/export_leads.php', 'title' => 'Exportar Leads', 'auth' => true, 'roles' => ['superadmin', 'admin', 'vendedor']],
];

if (!isset($routes[$route])) {
    http_response_code(404);
    $route = 'not_found';
    $page = ['view' => 'pages/not_found.php', 'title' => 'Pagina no encontrada'];
} else {
    $page = $routes[$route];
}

if (($page['auth'] ?? false) && !auth_check()) {
    redirect('login');
}

if (!empty($page['roles']) && !auth_has_role($page['roles'])) {
    redirect('portal');
}

if ($route === 'export_leads') {
    require __DIR__ . '/app/Views/' . $page['view'];
    exit;
}

render($page['view'], [
    'title' => $page['title'],
    'route' => $route,
]);
