<?php
$currentRoute = $route ?? 'page';
$portalShell = in_array($currentRoute, ['portal', 'profile', 'admin'], true);
$user = $portalShell ? auth_user() : null;
$flash = $currentRoute === 'login' ? null : flash_get();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Kyowa Quality Mexico') ?> | Kyowa Quality Mexico</title>
    <?php if (in_array($currentRoute, ['login', 'portal', 'profile', 'admin', 'logout'], true)): ?>
        <meta name="robots" content="noindex,nofollow">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="/assets/img/logo.png">
    <link rel="stylesheet" href="/assets/css/app.css?v=20260521-admin4">
    <script>
        if ((localStorage.getItem('theme') || 'light') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
    <?php if (config('ga4_measurement_id')): ?>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(config('ga4_measurement_id')) ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '<?= e(config('ga4_measurement_id')) ?>');
        </script>
    <?php endif; ?>
</head>
<body class="route-<?= e($currentRoute) ?><?= $portalShell ? ' portal-shell-body' : '' ?>">
<?php if ($portalShell && $user): ?>
    <header class="portal-topbar">
        <a class="portal-brand" href="<?= e(url('portal')) ?>">KYOWA <span>QUALITY</span></a>
        <nav class="portal-nav">
            <span class="portal-welcome">Bienvenido, <strong><?= e($user['nombre']) ?></strong></span>
            <?php if (in_array($user['rol'], ['superadmin', 'admin', 'vendedor'], true)): ?>
                <a class="portal-control <?= $currentRoute === 'admin' ? 'active' : '' ?>" href="<?= e(url('admin')) ?>">Panel control</a>
            <?php endif; ?>
            <button class="theme-toggle portal-theme-toggle" type="button" data-theme-toggle aria-label="Cambiar tema">🌙</button>
            <a class="<?= $currentRoute === 'profile' ? 'active' : '' ?>" href="<?= e(url('profile')) ?>">Mi Perfil</a>
            <a class="portal-logout" href="<?= e(url('logout')) ?>">Cerrar Sesion</a>
        </nav>
    </header>
<?php else: ?>
    <header class="site-header">
        <div class="logo-container">
            <a class="brand" href="<?= e(url('home')) ?>">
                <img src="/assets/img/logo.png" alt="Kyowa Quality">
            </a>
            <button class="menu-button" type="button" data-menu-toggle aria-label="Abrir menu">
                <span></span><span></span><span></span>
            </button>
        </div>
        <div class="header-right" data-menu>
            <div class="top-bar">
                <a href="https://www.kyowa.eu/" target="_blank" rel="noopener">Europa</a>
                <span>|</span>
                <a href="https://kyowa-usa.com/" target="_blank" rel="noopener">USA</a>
                <span>|</span>
                <a href="https://www.kyowahakko-bio.co.jp/english/" target="_blank" rel="noopener">Japan</a>
                <button class="theme-toggle" type="button" data-theme-toggle aria-label="Cambiar tema">🌙</button>
            </div>
            <nav class="site-nav">
                <div class="nav-item">
                    <a href="<?= e(url('about')) ?>" class="<?= in_array($currentRoute, ['about', 'history'], true) ? 'active' : '' ?>">Acerca de &nbsp;⋮</a>
                    <div class="dropdown">
                        <a href="<?= e(url('about')) ?>">Calidad Kyowa</a>
                        <a href="<?= e(url('history')) ?>">Historia Kyowa</a>
                    </div>
                </div>
                <a href="<?= e(url('research')) ?>" class="<?= $currentRoute === 'research' ? 'active' : '' ?>">Investigacion</a>
                <a href="<?= e(url('news')) ?>" class="<?= $currentRoute === 'news' ? 'active' : '' ?>">Noticias</a>
                <a href="<?= e(url('contact')) ?>" class="<?= $currentRoute === 'contact' ? 'active' : '' ?>">Contacto</a>
                <a class="nav-button" href="<?= e(url('login')) ?>" target="_blank" rel="noopener">Portal Socios B2B</a>
            </nav>
        </div>
    </header>
<?php endif; ?>

<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<main class="<?= $portalShell ? 'portal-main' : '' ?>">
    <?php require $viewFile; ?>
</main>

<?php if (!$portalShell): ?>
<footer class="site-footer">
    <section class="subscribe-footer">
        <div class="subscribe-inner">
            <h2>Suscribete</h2>
            <p>Recibe noticias sobre estudios, ingredientes y eventos.</p>
            <form class="subscribe-form">
                <input type="email" placeholder="Correo electronico">
                <button type="button">Unirse</button>
            </form>
        </div>
    </section>
    <div class="footer-grid">
        <div>
            <img src="/assets/img/logo.png" alt="Kyowa Quality" class="footer-logo">
            <p>Representacion Mexico y Latinoamerica.</p>
        </div>
        <div>
            <h3>Ingredientes</h3>
            <a href="https://cognizin.com/es" target="_blank" rel="noopener">Cognizin</a>
            <a href="https://setriaglutathione.com/es" target="_blank" rel="noopener">Setria</a>
            <a href="https://pantesin.com/" target="_blank" rel="noopener">Pantesin</a>
        </div>
        <div>
            <h3>Sitio</h3>
            <a href="<?= e(url('privacy')) ?>">Privacidad</a>
            <a href="<?= e(url('terms')) ?>">Terminos</a>
            <a href="<?= e(url('contact')) ?>">Contacto</a>
        </div>
    </div>
</footer>
<?php endif; ?>

<?php if (!$portalShell && $currentRoute !== 'login'): ?>
<a class="chatbot-float" href="<?= e(url('contact')) ?>" aria-label="Abrir Kyowa AI Assistant">
    <span class="chatbot-float-icon" aria-hidden="true">
        <span class="chatbot-mark">
            <span></span>
            <span></span>
            <span></span>
        </span>
    </span>
    <span class="chatbot-float-label">Kyowa AI Assistant</span>
</a>
<?php endif; ?>

<script src="/assets/js/app.js?v=20260521-admin4"></script>
</body>
</html>
