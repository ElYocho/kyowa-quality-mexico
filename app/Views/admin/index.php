<?php
$user = auth_user();
$section = route_name($_GET['section'] ?? 'dashboard');
$allowed = ['dashboard', 'contenido', 'banners', 'noticias', 'promos', 'productos', 'leads', 'usuarios', 'auditoria', 'automatizacion'];
$section = in_array($section, $allowed, true) ? $section : 'dashboard';

if ($section === 'usuarios' && !auth_has_role(['superadmin', 'admin'])) {
    $section = 'dashboard';
}

if ($section === 'auditoria' && !auth_has_role(['superadmin'])) {
    $section = 'dashboard';
}

if ($section === 'automatizacion' && !auth_has_role(['superadmin', 'admin'])) {
    $section = 'dashboard';
}

function admin_datetime(?string $value): ?string
{
    $value = trim((string)$value);
    return $value === '' ? null : str_replace('T', ' ', $value) . (strlen($value) === 16 ? ':00' : '');
}

function admin_upload_image(string $field): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        flash_set('error', 'No fue posible subir la imagen. Intente de nuevo.');
        return null;
    }

    if ((int)$_FILES[$field]['size'] > 3 * 1024 * 1024) {
        flash_set('error', 'La imagen supera el limite de 3 MB.');
        return null;
    }

    $tmp = $_FILES[$field]['tmp_name'];
    $mime = function_exists('mime_content_type') ? mime_content_type($tmp) : '';
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!isset($allowed[$mime])) {
        flash_set('error', 'Formato no permitido. Use JPG, PNG, WEBP o GIF.');
        return null;
    }

    $uploadDir = dirname(__DIR__, 3) . '/assets/uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        flash_set('error', 'No fue posible crear la carpeta de imagenes.');
        return null;
    }

    $fileName = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $target = $uploadDir . '/' . $fileName;

    if (!move_uploaded_file($tmp, $target)) {
        flash_set('error', 'No fue posible guardar la imagen en el servidor.');
        return null;
    }

    return '/assets/uploads/' . $fileName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'product_save' && auth_has_role(['superadmin', 'admin'])) {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = input_string('nombre', 160);
        $categoria = input_string('categoria', 80) ?: 'Ingrediente';
        $descripcion = input_string('descripcion', 5000);
        $beneficios = input_string('beneficios', 5000);
        $fichaUrl = input_string('ficha_url', 500);
        $activo = !empty($_POST['activo']) ? 1 : 0;

        if ($nombre && $descripcion && $beneficios) {
            if ($id > 0) {
                db()->prepare('UPDATE productos SET nombre = ?, categoria = ?, descripcion = ?, beneficios = ?, ficha_url = ?, activo = ? WHERE id = ?')
                    ->execute([$nombre, $categoria, $descripcion, $beneficios, $fichaUrl ?: null, $activo, $id]);
                audit_log('product.updated', (int)$user['id'], 'productos', $id);
            } else {
                db()->prepare('INSERT INTO productos (nombre, categoria, descripcion, beneficios, ficha_url, activo) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$nombre, $categoria, $descripcion, $beneficios, $fichaUrl ?: null, $activo]);
                $id = (int)db()->lastInsertId();
                audit_log('product.created', (int)$user['id'], 'productos', $id);
            }
            flash_set('success', 'Producto guardado.');
        } else {
            flash_set('error', 'Complete nombre, descripcion y beneficios.');
        }
        redirect('admin', ['section' => 'productos']);
    }

    if ($action === 'content_save' && auth_has_role(['superadmin', 'admin'])) {
        $fields = [
            'home_intro_titulo',
            'home_intro_texto',
            'home_calidad_titulo',
            'home_calidad_texto',
        ];

        foreach ($fields as $field) {
            $value = input_string($field, 5000);
            db()->prepare('INSERT INTO contenido_sitio (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)')
                ->execute([$field, $value]);
        }
        audit_log('content.updated', (int)$user['id'], 'contenido_sitio', null);
        flash_set('success', 'Contenido actualizado.');
        redirect('admin', ['section' => 'contenido']);
    }

    if ($action === 'hero_save' && auth_has_role(['superadmin', 'admin'])) {
        $id = (int)($_POST['id'] ?? 0);
        $titulo = input_string('titulo', 180);
        $subtitulo = input_string('subtitulo', 300);
        $imagen = admin_upload_image('imagen_file') ?: input_string('imagen_url', 600);
        $ctaTexto = input_string('cta_texto', 80);
        $ctaUrl = input_string('cta_url', 500);
        $estilo = input_string('estilo', 30) === 'blue' ? 'blue' : 'green';
        $orden = max(1, (int)($_POST['orden'] ?? 1));
        $activo = !empty($_POST['activo']) ? 1 : 0;

        if ($titulo && $subtitulo && $imagen && $ctaTexto && $ctaUrl) {
            if ($id > 0) {
                db()->prepare('UPDATE hero_slides SET titulo = ?, subtitulo = ?, imagen_url = ?, cta_texto = ?, cta_url = ?, estilo = ?, orden = ?, activo = ? WHERE id = ?')
                    ->execute([$titulo, $subtitulo, $imagen, $ctaTexto, $ctaUrl, $estilo, $orden, $activo, $id]);
                audit_log('hero.updated', (int)$user['id'], 'hero_slides', $id);
            } else {
                db()->prepare('INSERT INTO hero_slides (titulo, subtitulo, imagen_url, cta_texto, cta_url, estilo, orden, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$titulo, $subtitulo, $imagen, $ctaTexto, $ctaUrl, $estilo, $orden, $activo]);
                audit_log('hero.created', (int)$user['id'], 'hero_slides', (int)db()->lastInsertId());
            }
            flash_set('success', 'Banner del carrusel guardado.');
        } else {
            flash_set('error', 'Complete todos los campos del carrusel.');
        }
        redirect('admin', ['section' => 'banners']);
    }

    if ($action === 'hero_toggle' && auth_has_role(['superadmin', 'admin'])) {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT activo FROM hero_slides WHERE id = ?');
        $stmt->execute([$id]);
        $hero = $stmt->fetch();

        if ($hero) {
            $next = (int)$hero['activo'] === 1 ? 0 : 1;
            db()->prepare('UPDATE hero_slides SET activo = ? WHERE id = ?')->execute([$next, $id]);
            audit_log('hero.toggled', (int)$user['id'], 'hero_slides', $id, ['activo' => $next]);
            flash_set('success', $next === 1 ? 'Slide activado.' : 'Slide desactivado.');
        }
        redirect('admin', ['section' => 'banners']);
    }

    if ($action === 'hero_delete' && auth_has_role(['superadmin', 'admin'])) {
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM hero_slides WHERE id = ?')->execute([$id]);
        audit_log('hero.deleted', (int)$user['id'], 'hero_slides', $id);
        flash_set('success', 'Slide eliminado.');
        redirect('admin', ['section' => 'banners']);
    }

    if ($action === 'news_save' && auth_has_role(['superadmin', 'admin'])) {
        $id = (int)($_POST['id'] ?? 0);
        $titulo = input_string('titulo', 180);
        $resumen = input_string('resumen', 500);
        $enlace = input_string('enlace', 500);
        $fecha = admin_datetime($_POST['fecha_publicacion'] ?? '') ?? date('Y-m-d H:i:s');
        $orden = max(1, (int)($_POST['orden'] ?? 1));
        $activo = !empty($_POST['activo']) ? 1 : 0;

        if ($titulo && $resumen) {
            if ($id > 0) {
                db()->prepare('UPDATE noticias SET titulo = ?, resumen = ?, fecha_publicacion = ?, enlace = ?, orden = ?, activo = ? WHERE id = ?')
                    ->execute([$titulo, $resumen, $fecha, $enlace ?: null, $orden, $activo, $id]);
                audit_log('news.updated', (int)$user['id'], 'noticias', $id);
            } else {
                db()->prepare('INSERT INTO noticias (titulo, resumen, fecha_publicacion, enlace, orden, activo) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$titulo, $resumen, $fecha, $enlace ?: null, $orden, $activo]);
                audit_log('news.created', (int)$user['id'], 'noticias', (int)db()->lastInsertId());
            }
            flash_set('success', 'Noticia guardada.');
        } else {
            flash_set('error', 'Complete titulo y resumen.');
        }
        redirect('admin', ['section' => 'noticias']);
    }

    if ($action === 'promo_save' && auth_has_role(['superadmin', 'admin'])) {
        $id = (int)($_POST['id'] ?? 0);
        $titulo = input_string('titulo', 180);
        $descripcion = input_string('descripcion', 500);
        $imagen = admin_upload_image('imagen_file') ?: input_string('imagen_url', 600);
        $ctaTexto = input_string('cta_texto', 80);
        $ctaUrl = input_string('cta_url', 500);
        $inicio = admin_datetime($_POST['fecha_inicio'] ?? '');
        $fin = admin_datetime($_POST['fecha_fin'] ?? '');
        $prioridad = max(1, (int)($_POST['prioridad'] ?? 1));
        $activo = !empty($_POST['activo']) ? 1 : 0;

        if ($titulo && $descripcion && $ctaTexto && $ctaUrl) {
            if ($id > 0) {
                db()->prepare('UPDATE promociones SET titulo = ?, descripcion = ?, imagen_url = ?, cta_texto = ?, cta_url = ?, fecha_inicio = ?, fecha_fin = ?, prioridad = ?, activo = ? WHERE id = ?')
                    ->execute([$titulo, $descripcion, $imagen ?: null, $ctaTexto, $ctaUrl, $inicio, $fin, $prioridad, $activo, $id]);
                audit_log('promo.updated', (int)$user['id'], 'promociones', $id);
            } else {
                db()->prepare('INSERT INTO promociones (titulo, descripcion, imagen_url, cta_texto, cta_url, fecha_inicio, fecha_fin, prioridad, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$titulo, $descripcion, $imagen ?: null, $ctaTexto, $ctaUrl, $inicio, $fin, $prioridad, $activo]);
                audit_log('promo.created', (int)$user['id'], 'promociones', (int)db()->lastInsertId());
            }
            flash_set('success', 'Promocion guardada.');
        } else {
            flash_set('error', 'Complete titulo, descripcion y CTA.');
        }
        redirect('admin', ['section' => 'promos']);
    }

    if ($action === 'lead_update' && auth_has_role(['superadmin', 'admin', 'vendedor'])) {
        $id = (int)($_POST['id'] ?? 0);
        $estado = input_string('estado', 20);
        $notas = input_string('notas', 5000);
        $estado = in_array($estado, ['nuevo', 'en_proceso', 'atendido'], true) ? $estado : 'nuevo';
        $atendido = $estado === 'nuevo' ? null : $user['id'];
        db()->prepare('UPDATE leads SET estado = ?, notas = ?, atendido_por = ? WHERE id = ?')->execute([$estado, $notas ?: null, $atendido, $id]);
        audit_log('lead.updated', (int)$user['id'], 'leads', $id, ['estado' => $estado]);
        flash_set('success', 'Lead actualizado.');
        redirect('admin', ['section' => 'leads']);
    }

    if ($action === 'user_update' && auth_has_role(['superadmin'])) {
        $id = (int)($_POST['id'] ?? 0);
        $rol = input_string('rol', 20);
        $activo = !empty($_POST['activo']) ? 1 : 0;
        $rol = in_array($rol, ['admin', 'vendedor', 'socio'], true) ? $rol : 'socio';

        if ($id !== (int)$user['id']) {
            $stmt = db()->prepare('SELECT rol FROM usuarios WHERE id = ?');
            $stmt->execute([$id]);
            $target = $stmt->fetch();

            if ($target && $target['rol'] === 'superadmin') {
                flash_set('error', 'El rol superadmin es reservado y no se puede modificar desde el panel.');
            } else {
                db()->prepare('UPDATE usuarios SET rol = ?, activo = ? WHERE id = ?')->execute([$rol, $activo, $id]);
                audit_log('user.updated', (int)$user['id'], 'usuarios', $id, ['rol' => $rol, 'activo' => $activo]);
                flash_set('success', 'Usuario actualizado.');
            }
        } else {
            flash_set('error', 'No puede cambiar su propio rol o estado.');
        }
        redirect('admin', ['section' => 'usuarios']);
    }
}

$editProduct = null;
if ($section === 'productos' && auth_has_role(['superadmin', 'admin']) && !empty($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM productos WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editProduct = $stmt->fetch() ?: null;
}

$editHero = null;
if ($section === 'banners' && auth_has_role(['superadmin', 'admin']) && !empty($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM hero_slides WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editHero = $stmt->fetch() ?: null;
}

$editNews = null;
if ($section === 'noticias' && auth_has_role(['superadmin', 'admin']) && !empty($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM noticias WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editNews = $stmt->fetch() ?: null;
}

$editPromo = null;
if ($section === 'promos' && auth_has_role(['superadmin', 'admin']) && !empty($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM promociones WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editPromo = $stmt->fetch() ?: null;
}

$leadFilters = [
    'estado' => input_get_string('estado', 20),
    'asunto' => input_get_string('asunto', 20),
    'q' => input_get_string('q', 120),
    'desde' => input_get_date('desde'),
    'hasta' => input_get_date('hasta'),
];
$allowedLeadEstados = ['nuevo', 'en_proceso', 'atendido'];
$allowedLeadAsuntos = ['ventas', 'tecnico', 'portal', 'otros'];
$leadWhere = [];
$leadParams = [];

if (in_array($leadFilters['estado'], $allowedLeadEstados, true)) {
    $leadWhere[] = 'l.estado = ?';
    $leadParams[] = $leadFilters['estado'];
}

if (in_array($leadFilters['asunto'], $allowedLeadAsuntos, true)) {
    $leadWhere[] = 'l.asunto = ?';
    $leadParams[] = $leadFilters['asunto'];
}

if ($leadFilters['desde'] !== '') {
    $leadWhere[] = 'DATE(l.fecha) >= ?';
    $leadParams[] = $leadFilters['desde'];
}

if ($leadFilters['hasta'] !== '') {
    $leadWhere[] = 'DATE(l.fecha) <= ?';
    $leadParams[] = $leadFilters['hasta'];
}

if ($leadFilters['q'] !== '') {
    $leadWhere[] = '(l.nombre LIKE ? OR l.empresa LIKE ? OR l.email LIKE ? OR l.telefono LIKE ? OR l.mensaje LIKE ?)';
    $term = '%' . $leadFilters['q'] . '%';
    array_push($leadParams, $term, $term, $term, $term, $term);
}

$leadSql = 'SELECT l.*, u.nombre atendido_nombre FROM leads l LEFT JOIN usuarios u ON l.atendido_por = u.id';
if ($leadWhere) {
    $leadSql .= ' WHERE ' . implode(' AND ', $leadWhere);
}
$leadSql .= ' ORDER BY l.fecha DESC LIMIT 200';
$leadStmt = db()->prepare($leadSql);
$leadStmt->execute($leadParams);

$stats = [
    'usuarios' => db()->query('SELECT COUNT(*) total FROM usuarios')->fetch()['total'] ?? 0,
    'usuarios_pendientes' => db()->query('SELECT COUNT(*) total FROM usuarios WHERE activo = 0')->fetch()['total'] ?? 0,
    'productos' => db()->query('SELECT COUNT(*) total FROM productos')->fetch()['total'] ?? 0,
    'leads' => db()->query('SELECT COUNT(*) total FROM leads')->fetch()['total'] ?? 0,
    'leads_hoy' => db()->query('SELECT COUNT(*) total FROM leads WHERE DATE(fecha) = CURDATE()')->fetch()['total'] ?? 0,
    'conversiones' => db()->query('SELECT COUNT(*) total FROM conversiones')->fetch()['total'] ?? 0,
    'notificaciones' => db()->query('SELECT COUNT(*) total FROM notificaciones_pendientes WHERE estado = "pendiente"')->fetch()['total'] ?? 0,
];
$productos = db()->query('SELECT * FROM productos ORDER BY activo DESC, categoria ASC, nombre ASC')->fetchAll();
$leads = $leadStmt->fetchAll();
$usuarios = auth_has_role(['superadmin', 'admin']) ? db()->query('SELECT id, nombre, email, rol, activo, ultimo_acceso, fecha_creacion FROM usuarios ORDER BY fecha_creacion DESC')->fetchAll() : [];
$usuariosSocios = array_values(array_filter($usuarios, fn($usuario) => $usuario['rol'] === 'socio'));
$usuariosInternos = array_values(array_filter($usuarios, fn($usuario) => in_array($usuario['rol'], ['admin', 'vendedor', 'superadmin'], true)));
$auditoria = auth_has_role(['superadmin']) ? db()->query('SELECT a.*, u.nombre usuario_nombre FROM auditoria_eventos a LEFT JOIN usuarios u ON a.usuario_id = u.id ORDER BY a.fecha DESC LIMIT 100')->fetchAll() : [];
$contenido = auth_has_role(['superadmin', 'admin']) ? db()->query('SELECT clave, valor FROM contenido_sitio')->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$heroes = auth_has_role(['superadmin', 'admin']) ? db()->query('SELECT * FROM hero_slides ORDER BY orden ASC, id ASC')->fetchAll() : [];
$activeHeroCount = count(array_filter($heroes, fn($hero) => (int)$hero['activo'] === 1));
$heroOrderMax = $editHero ? max(1, count($heroes)) : max(1, $activeHeroCount + 1);
$noticiasAdmin = auth_has_role(['superadmin', 'admin']) ? db()->query('SELECT * FROM noticias ORDER BY fecha_publicacion DESC, id DESC')->fetchAll() : [];
$promos = auth_has_role(['superadmin', 'admin']) ? db()->query('SELECT * FROM promociones ORDER BY prioridad DESC, id DESC')->fetchAll() : [];
$notificaciones = auth_has_role(['superadmin', 'admin']) ? db()->query('SELECT * FROM notificaciones_pendientes ORDER BY fecha DESC LIMIT 50')->fetchAll() : [];
$integraciones = auth_has_role(['superadmin', 'admin']) ? db()->query('SELECT * FROM integraciones_eventos ORDER BY fecha DESC LIMIT 50')->fetchAll() : [];
$flash = flash_get();
?>

<section class="admin-shell">
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-sidebar-title">
                <span>Panel</span>
                <strong>Kyowa Mexico</strong>
            </div>
            <nav class="admin-menu">
                <a class="<?= $section === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('admin')) ?>"><span>Inicio</span><small>Resumen general</small></a>
                <?php if (auth_has_role(['superadmin', 'admin'])): ?><a class="<?= $section === 'contenido' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'contenido'])) ?>"><span>Contenido</span><small>Textos del sitio</small></a><?php endif; ?>
                <?php if (auth_has_role(['superadmin', 'admin'])): ?><a class="<?= $section === 'banners' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'banners'])) ?>"><span>Carrusel</span><small>Imagenes iniciales</small></a><?php endif; ?>
                <?php if (auth_has_role(['superadmin', 'admin'])): ?><a class="<?= $section === 'noticias' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'noticias'])) ?>"><span>Noticias</span><small>Actualizaciones</small></a><?php endif; ?>
                <?php if (auth_has_role(['superadmin', 'admin'])): ?><a class="<?= $section === 'promos' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'promos'])) ?>"><span>Promos</span><small>Banners programados</small></a><?php endif; ?>
                <a class="<?= $section === 'productos' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'productos'])) ?>"><span>Productos</span><small>Catalogo privado</small></a>
                <a class="<?= $section === 'leads' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'leads'])) ?>"><span>Leads</span><small>Solicitudes</small></a>
                <?php if (auth_has_role(['superadmin', 'admin'])): ?><a class="<?= $section === 'usuarios' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'usuarios'])) ?>"><span>Usuarios</span><small>Socios y equipo</small></a><?php endif; ?>
                <?php if (auth_has_role(['superadmin', 'admin'])): ?><a class="<?= $section === 'automatizacion' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'automatizacion'])) ?>"><span>Automatizacion</span><small>Cola y webhooks</small></a><?php endif; ?>
                <?php if (auth_has_role(['superadmin'])): ?><a class="<?= $section === 'auditoria' ? 'active' : '' ?>" href="<?= e(url('admin', ['section' => 'auditoria'])) ?>"><span>Auditoria</span><small>Eventos sensibles</small></a><?php endif; ?>
            </nav>
        </aside>
        <div class="admin-content">
        <div class="admin-page-header">
            <div>
                <p class="eyebrow">Panel administrativo</p>
                <h1><?= e(match ($section) {
                    'contenido' => 'Contenido de la landing',
                    'banners' => 'Carrusel principal',
                    'noticias' => 'Noticias y eventos',
                    'promos' => 'Promociones programadas',
                    'productos' => 'Catalogo de productos',
                    'leads' => 'Leads y seguimiento',
                    'usuarios' => 'Usuarios y accesos',
                    'automatizacion' => 'Automatizacion',
                    'auditoria' => 'Auditoria',
                    default => 'Inicio',
                }) ?></h1>
                <p>Gestion simple para operar el sitio sin tocar codigo.</p>
            </div>
            <a class="button ghost" target="_blank" rel="noopener" href="<?= e(url('home')) ?>">Ver sitio</a>
        </div>
        <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

        <?php if ($section === 'dashboard'): ?>
            <div class="admin-stat-grid">
                <a class="admin-stat-card" href="<?= e(url('admin', ['section' => 'leads'])) ?>"><span>Leads</span><strong><?= e($stats['leads']) ?></strong><small><?= e($stats['leads_hoy']) ?> recibidos hoy</small></a>
                <a class="admin-stat-card" href="<?= e(url('admin', ['section' => 'usuarios'])) ?>"><span>Usuarios</span><strong><?= e($stats['usuarios']) ?></strong><small><?= e($stats['usuarios_pendientes']) ?> pendientes</small></a>
                <a class="admin-stat-card" href="<?= e(url('admin', ['section' => 'productos'])) ?>"><span>Productos</span><strong><?= e($stats['productos']) ?></strong><small>Catalogo privado</small></a>
                <a class="admin-stat-card" href="<?= e(url('admin', ['section' => 'automatizacion'])) ?>"><span>Notificaciones</span><strong><?= e($stats['notificaciones']) ?></strong><small>En cola</small></a>
            </div>
            <div class="admin-quick-grid">
                <article class="admin-help-card"><h3>Actualizar la portada</h3><p>Modifica textos, carrusel, noticias o promociones desde las secciones de contenido.</p><a class="button ghost" href="<?= e(url('admin', ['section' => 'contenido'])) ?>">Editar contenido</a></article>
                <article class="admin-help-card"><h3>Atender solicitudes</h3><p>Filtra leads, guarda notas internas y exporta la lista cuando ventas la necesite.</p><a class="button ghost" href="<?= e(url('admin', ['section' => 'leads'])) ?>">Ver leads</a></article>
                <article class="admin-help-card"><h3>Aprobar accesos</h3><p>Separa socios/clientes del equipo interno y evita cambios accidentales de permisos.</p><a class="button ghost" href="<?= e(url('admin', ['section' => 'usuarios'])) ?>">Gestionar usuarios</a></article>
            </div>
        <?php endif; ?>

        <?php if ($section === 'contenido' && auth_has_role(['superadmin', 'admin'])): ?>
            <form class="form" method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="content_save">
                <h3>Textos principales de la landing</h3>
                <div class="field"><label>Titulo intro</label><input name="home_intro_titulo" value="<?= e($contenido['home_intro_titulo'] ?? '') ?>"></div>
                <div class="field"><label>Texto intro</label><textarea name="home_intro_texto"><?= e($contenido['home_intro_texto'] ?? '') ?></textarea></div>
                <div class="field"><label>Titulo calidad</label><input name="home_calidad_titulo" value="<?= e($contenido['home_calidad_titulo'] ?? '') ?>"></div>
                <div class="field"><label>Texto calidad</label><textarea name="home_calidad_texto"><?= e($contenido['home_calidad_texto'] ?? '') ?></textarea></div>
                <button class="button" type="submit">Guardar textos</button>
            </form>
        <?php endif; ?>

        <?php if ($section === 'banners' && auth_has_role(['superadmin', 'admin'])): ?>
            <form class="form" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?><input type="hidden" name="action" value="hero_save"><input type="hidden" name="id" value="<?= e($editHero['id'] ?? 0) ?>">
                <h3><?= $editHero ? 'Editar slide' : 'Agregar slide' ?></h3>
                <div class="field"><label>Titulo</label><input name="titulo" required value="<?= e($editHero['titulo'] ?? '') ?>"></div>
                <div class="field"><label>Subtitulo</label><textarea name="subtitulo" required><?= e($editHero['subtitulo'] ?? '') ?></textarea></div>
                <div class="field">
                    <label>Subir imagen desde tu equipo</label>
                    <input type="file" name="imagen_file" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small class="field-help">Recomendado: imagen horizontal, maximo 3 MB. Si subes archivo, se usara en lugar de la URL.</small>
                </div>
                <div class="field"><label>O pegar URL de imagen</label><input name="imagen_url" value="<?= e($editHero['imagen_url'] ?? '') ?>" placeholder="https://... o /assets/uploads/imagen.jpg"></div>
                <?php if (!empty($editHero['imagen_url'])): ?><img class="admin-image-preview" src="<?= e($editHero['imagen_url']) ?>" alt="Vista previa"><?php endif; ?>
                <div class="field"><label>Texto CTA</label><input name="cta_texto" required value="<?= e($editHero['cta_texto'] ?? '') ?>"></div>
                <div class="field"><label>URL CTA</label><input name="cta_url" required value="<?= e($editHero['cta_url'] ?? 'index.php?route=contact') ?>"></div>
                <div class="field"><label>Estilo</label><select name="estilo"><option value="green" <?= selected('green', $editHero['estilo'] ?? 'green') ?>>Verde</option><option value="blue" <?= selected('blue', $editHero['estilo'] ?? '') ?>>Azul</option></select></div>
                <div class="field">
                    <label>Posicion del slide</label>
                    <select name="orden">
                        <?php for ($i = 1; $i <= $heroOrderMax; $i++): ?>
                            <option value="<?= e($i) ?>" <?= selected((string)$i, (string)($editHero['orden'] ?? $heroOrderMax)) ?>><?= e($i) ?></option>
                        <?php endfor; ?>
                    </select>
                    <small class="field-help">Solo se muestran posiciones disponibles segun los slides activos y el proximo a crear.</small>
                </div>
                <input type="hidden" name="activo" value="<?= !isset($editHero['activo']) || (int)$editHero['activo'] === 1 ? '1' : '' ?>">
                <button class="button" type="submit">Guardar slide</button>
            </form>
            <div class="grid">
                <?php foreach ($heroes as $hero): ?>
                    <article class="card admin-slide-card">
                        <h3><?= e($hero['titulo']) ?></h3>
                        <p><?= e($hero['subtitulo']) ?></p>
                        <p><span class="status-pill <?= (int)$hero['activo'] === 1 ? 'success' : 'warning' ?>"><?= (int)$hero['activo'] === 1 ? 'Activo' : 'Oculto' ?></span> <span class="role-pill">Orden <?= e($hero['orden']) ?></span></p>
                        <div class="icon-actions">
                            <a class="icon-button" title="Editar slide" aria-label="Editar slide" href="<?= e(url('admin', ['section' => 'banners', 'edit' => $hero['id']])) ?>">✎</a>
                            <form method="post">
                                <?= csrf_field() ?><input type="hidden" name="action" value="hero_toggle"><input type="hidden" name="id" value="<?= e($hero['id']) ?>">
                                <button class="icon-button" title="<?= (int)$hero['activo'] === 1 ? 'Desactivar slide' : 'Activar slide' ?>" aria-label="<?= (int)$hero['activo'] === 1 ? 'Desactivar slide' : 'Activar slide' ?>" type="submit"><?= (int)$hero['activo'] === 1 ? '◐' : '✓' ?></button>
                            </form>
                            <form method="post" onsubmit="return confirm('¿Eliminar este slide? Esta accion no se puede deshacer.');">
                                <?= csrf_field() ?><input type="hidden" name="action" value="hero_delete"><input type="hidden" name="id" value="<?= e($hero['id']) ?>">
                                <button class="icon-button danger" title="Eliminar slide" aria-label="Eliminar slide" type="submit">×</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($section === 'noticias' && auth_has_role(['superadmin', 'admin'])): ?>
            <form class="form" method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="news_save"><input type="hidden" name="id" value="<?= e($editNews['id'] ?? 0) ?>">
                <h3><?= $editNews ? 'Editar noticia' : 'Agregar noticia' ?></h3>
                <div class="field"><label>Titulo</label><input name="titulo" required value="<?= e($editNews['titulo'] ?? '') ?>"></div>
                <div class="field"><label>Resumen</label><textarea name="resumen" required><?= e($editNews['resumen'] ?? '') ?></textarea></div>
                <div class="field"><label>Fecha</label><input type="datetime-local" name="fecha_publicacion" value="<?= e(!empty($editNews['fecha_publicacion']) ? date('Y-m-d\TH:i', strtotime($editNews['fecha_publicacion'])) : date('Y-m-d\TH:i')) ?>"></div>
                <div class="field"><label>Enlace opcional</label><input name="enlace" value="<?= e($editNews['enlace'] ?? '') ?>"></div>
                <div class="field"><label>Orden</label><input type="number" name="orden" min="1" value="<?= e($editNews['orden'] ?? 1) ?>"></div>
                <label class="field"><input type="checkbox" name="activo" value="1" <?= !isset($editNews['activo']) || (int)$editNews['activo'] === 1 ? 'checked' : '' ?>> Activa</label>
                <button class="button" type="submit">Guardar noticia</button>
            </form>
            <div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Titulo</th><th>Estado</th><th>Accion</th></tr></thead><tbody>
                <?php foreach ($noticiasAdmin as $noticia): ?><tr><td><?= e($noticia['fecha_publicacion']) ?></td><td><?= e($noticia['titulo']) ?></td><td><?= (int)$noticia['activo'] === 1 ? 'Activa' : 'Oculta' ?></td><td><a class="button ghost" href="<?= e(url('admin', ['section' => 'noticias', 'edit' => $noticia['id']])) ?>">Editar</a></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>

        <?php if ($section === 'promos' && auth_has_role(['superadmin', 'admin'])): ?>
            <form class="form" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?><input type="hidden" name="action" value="promo_save"><input type="hidden" name="id" value="<?= e($editPromo['id'] ?? 0) ?>">
                <h3><?= $editPromo ? 'Editar promocion' : 'Agregar promocion programada' ?></h3>
                <div class="field"><label>Titulo</label><input name="titulo" required value="<?= e($editPromo['titulo'] ?? '') ?>"></div>
                <div class="field"><label>Descripcion</label><textarea name="descripcion" required><?= e($editPromo['descripcion'] ?? '') ?></textarea></div>
                <div class="field">
                    <label>Subir imagen opcional</label>
                    <input type="file" name="imagen_file" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small class="field-help">Maximo 3 MB. Tambien puedes dejarlo vacio si la promo solo usa texto.</small>
                </div>
                <div class="field"><label>O pegar URL de imagen</label><input name="imagen_url" value="<?= e($editPromo['imagen_url'] ?? '') ?>" placeholder="https://... o /assets/uploads/imagen.jpg"></div>
                <?php if (!empty($editPromo['imagen_url'])): ?><img class="admin-image-preview" src="<?= e($editPromo['imagen_url']) ?>" alt="Vista previa"><?php endif; ?>
                <div class="field"><label>Texto CTA</label><input name="cta_texto" required value="<?= e($editPromo['cta_texto'] ?? 'Contactar') ?>"></div>
                <div class="field"><label>URL CTA</label><input name="cta_url" required value="<?= e($editPromo['cta_url'] ?? 'index.php?route=contact') ?>"></div>
                <div class="field"><label>Inicio</label><input type="datetime-local" name="fecha_inicio" value="<?= e(!empty($editPromo['fecha_inicio']) ? date('Y-m-d\TH:i', strtotime($editPromo['fecha_inicio'])) : '') ?>"></div>
                <div class="field"><label>Fin</label><input type="datetime-local" name="fecha_fin" value="<?= e(!empty($editPromo['fecha_fin']) ? date('Y-m-d\TH:i', strtotime($editPromo['fecha_fin'])) : '') ?>"></div>
                <div class="field"><label>Prioridad</label><input type="number" name="prioridad" min="1" value="<?= e($editPromo['prioridad'] ?? 1) ?>"></div>
                <label class="field"><input type="checkbox" name="activo" value="1" <?= !isset($editPromo['activo']) || (int)$editPromo['activo'] === 1 ? 'checked' : '' ?>> Activa</label>
                <button class="button" type="submit">Guardar promocion</button>
            </form>
            <div class="table-wrap"><table><thead><tr><th>Titulo</th><th>Vigencia</th><th>Estado</th><th>Accion</th></tr></thead><tbody>
                <?php foreach ($promos as $promo): ?><tr><td><?= e($promo['titulo']) ?></td><td><?= e(($promo['fecha_inicio'] ?? 'Ahora') . ' - ' . ($promo['fecha_fin'] ?? 'Sin fin')) ?></td><td><?= (int)$promo['activo'] === 1 ? 'Activa' : 'Oculta' ?></td><td><a class="button ghost" href="<?= e(url('admin', ['section' => 'promos', 'edit' => $promo['id']])) ?>">Editar</a></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>

        <?php if ($section === 'productos'): ?>
            <?php if (auth_has_role(['superadmin', 'admin'])): ?>
                <form class="form" method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="product_save">
                    <input type="hidden" name="id" value="<?= e($editProduct['id'] ?? 0) ?>">
                    <h3><?= $editProduct ? 'Editar producto' : 'Agregar producto' ?></h3>
                    <div class="field"><label>Nombre</label><input name="nombre" required value="<?= e($editProduct['nombre'] ?? '') ?>"></div>
                    <div class="field"><label>Categoria</label><input name="categoria" value="<?= e($editProduct['categoria'] ?? 'Ingrediente') ?>"></div>
                    <div class="field"><label>Descripcion</label><textarea name="descripcion" required><?= e($editProduct['descripcion'] ?? '') ?></textarea></div>
                    <div class="field"><label>Beneficios</label><textarea name="beneficios" required><?= e($editProduct['beneficios'] ?? '') ?></textarea></div>
                    <div class="field"><label>URL de ficha PDF</label><input name="ficha_url" value="<?= e($editProduct['ficha_url'] ?? '') ?>" placeholder="https://..."></div>
                    <label class="field"><input type="checkbox" name="activo" value="1" <?= !isset($editProduct['activo']) || (int)$editProduct['activo'] === 1 ? 'checked' : '' ?>> Producto visible en portal</label>
                    <button class="button" type="submit">Guardar producto</button>
                </form>
            <?php endif; ?>
            <div class="grid">
                <?php foreach ($productos as $producto): ?>
                    <article class="card">
                        <h3><?= e($producto['nombre']) ?></h3>
                        <p class="eyebrow"><?= e($producto['categoria']) ?> · <?= (int)$producto['activo'] === 1 ? 'Activo' : 'Oculto' ?></p>
                        <p><?= nl2br(e($producto['descripcion'])) ?></p>
                        <p><?= nl2br(e($producto['beneficios'])) ?></p>
                        <?php if (auth_has_role(['superadmin', 'admin'])): ?><a class="button ghost" href="<?= e(url('admin', ['section' => 'productos', 'edit' => $producto['id']])) ?>">Editar</a><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($section === 'leads'): ?>
            <form class="admin-filter-bar" method="get">
                <input type="hidden" name="route" value="admin">
                <input type="hidden" name="section" value="leads">
                <div class="field">
                    <label>Buscar</label>
                    <input name="q" value="<?= e($leadFilters['q']) ?>" placeholder="Nombre, empresa, correo, telefono o mensaje">
                </div>
                <div class="field">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="">Todos</option>
                        <option value="nuevo" <?= selected('nuevo', $leadFilters['estado']) ?>>Nuevo</option>
                        <option value="en_proceso" <?= selected('en_proceso', $leadFilters['estado']) ?>>En proceso</option>
                        <option value="atendido" <?= selected('atendido', $leadFilters['estado']) ?>>Atendido</option>
                    </select>
                </div>
                <div class="field">
                    <label>Asunto</label>
                    <select name="asunto">
                        <option value="">Todos</option>
                        <option value="ventas" <?= selected('ventas', $leadFilters['asunto']) ?>>Ventas</option>
                        <option value="tecnico" <?= selected('tecnico', $leadFilters['asunto']) ?>>Tecnico</option>
                        <option value="portal" <?= selected('portal', $leadFilters['asunto']) ?>>Portal</option>
                        <option value="otros" <?= selected('otros', $leadFilters['asunto']) ?>>Otros</option>
                    </select>
                </div>
                <div class="field"><label>Desde</label><input type="date" name="desde" value="<?= e($leadFilters['desde']) ?>"></div>
                <div class="field"><label>Hasta</label><input type="date" name="hasta" value="<?= e($leadFilters['hasta']) ?>"></div>
                <div class="admin-filter-actions">
                    <button class="button" type="submit">Filtrar</button>
                    <a class="button ghost" href="<?= e(url('admin', ['section' => 'leads'])) ?>">Limpiar</a>
                    <a class="button" href="<?= e(url('export_leads', array_filter($leadFilters, fn($value) => $value !== ''))) ?>">Exportar CSV</a>
                </div>
            </form>
            <p class="admin-result-count"><?= e(count($leads)) ?> leads mostrados</p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Fecha</th><th>Contacto</th><th>Asunto</th><th>Mensaje</th><th>Seguimiento</th></tr></thead>
                    <tbody>
                    <?php foreach ($leads as $lead): ?>
                        <tr>
                            <td><?= e($lead['fecha']) ?></td>
                            <td><strong><?= e($lead['nombre']) ?></strong><br><?= e($lead['empresa'] ?? '') ?><br><?= e($lead['email']) ?><br><?= e($lead['telefono'] ?? '') ?></td>
                            <td><?= e($lead['asunto']) ?><br><small><?= e($lead['estado']) ?><?= $lead['atendido_nombre'] ? ' por ' . e($lead['atendido_nombre']) : '' ?></small></td>
                            <td><?= nl2br(e($lead['mensaje'])) ?></td>
                            <td>
                                <form method="post" class="stacked-actions">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="lead_update"><input type="hidden" name="id" value="<?= e($lead['id']) ?>">
                                    <select name="estado"><option value="nuevo" <?= selected('nuevo', $lead['estado']) ?>>Nuevo</option><option value="en_proceso" <?= selected('en_proceso', $lead['estado']) ?>>En proceso</option><option value="atendido" <?= selected('atendido', $lead['estado']) ?>>Atendido</option></select>
                                    <textarea name="notas" placeholder="Notas internas"><?= e($lead['notas'] ?? '') ?></textarea>
                                    <button class="button" type="submit">Guardar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($section === 'usuarios' && auth_has_role(['superadmin', 'admin'])): ?>
            <div class="user-access-grid">
                <section class="admin-panel-card">
                    <div class="admin-section-heading">
                        <div><h2>Socios y clientes</h2><p>Usuarios externos con acceso al portal privado.</p></div>
                        <strong><?= e(count($usuariosSocios)) ?></strong>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Usuario</th><th>Estado</th><th>Ultimo acceso</th><th>Accion</th></tr></thead>
                            <tbody>
                            <?php foreach ($usuariosSocios as $usuario): ?>
                                <tr>
                                    <td><strong><?= e($usuario['nombre']) ?></strong><br><small><?= e($usuario['email']) ?></small></td>
                                    <td><span class="status-pill <?= (int)$usuario['activo'] === 1 ? 'success' : 'warning' ?>"><?= (int)$usuario['activo'] === 1 ? 'Activo' : 'Pendiente' ?></span></td>
                                    <td><?= e($usuario['ultimo_acceso'] ?? '-') ?></td>
                                    <td>
                                        <?php if (auth_has_role(['superadmin'])): ?>
                                            <form method="post" class="actions compact-user-form">
                                                <?= csrf_field() ?><input type="hidden" name="action" value="user_update"><input type="hidden" name="id" value="<?= e($usuario['id']) ?>">
                                                <input type="hidden" name="rol" value="socio">
                                                <label><input type="checkbox" name="activo" value="1" <?= (int)$usuario['activo'] === 1 ? 'checked' : '' ?>> Activo</label>
                                                <button class="button" type="submit">Guardar</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$usuariosSocios): ?><tr><td colspan="4">No hay socios registrados.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="admin-panel-card">
                    <div class="admin-section-heading">
                        <div><h2>Equipo interno</h2><p>Usuarios con permisos para administrar o atender solicitudes.</p></div>
                        <strong><?= e(count($usuariosInternos)) ?></strong>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Usuario</th><th>Rol</th><th>Estado</th><th>Ultimo acceso</th><th>Accion</th></tr></thead>
                            <tbody>
                            <?php foreach ($usuariosInternos as $usuario): ?>
                                <tr>
                                    <td><strong><?= e($usuario['nombre']) ?></strong><br><small><?= e($usuario['email']) ?></small></td>
                                    <td><span class="role-pill"><?= e($usuario['rol']) ?></span></td>
                                    <td><span class="status-pill <?= (int)$usuario['activo'] === 1 ? 'success' : 'warning' ?>"><?= (int)$usuario['activo'] === 1 ? 'Activo' : 'Inactivo' ?></span></td>
                                    <td><?= e($usuario['ultimo_acceso'] ?? '-') ?></td>
                                    <td>
                                        <?php if (auth_has_role(['superadmin']) && (int)$usuario['id'] !== (int)$user['id'] && $usuario['rol'] !== 'superadmin'): ?>
                                            <form method="post" class="actions compact-user-form">
                                                <?= csrf_field() ?><input type="hidden" name="action" value="user_update"><input type="hidden" name="id" value="<?= e($usuario['id']) ?>">
                                                <select name="rol"><option value="vendedor" <?= selected('vendedor', $usuario['rol']) ?>>Vendedor</option><option value="admin" <?= selected('admin', $usuario['rol']) ?>>Admin</option><option value="socio" <?= selected('socio', $usuario['rol']) ?>>Mover a socio</option></select>
                                                <label><input type="checkbox" name="activo" value="1" <?= (int)$usuario['activo'] === 1 ? 'checked' : '' ?>> Activo</label>
                                                <button class="button" type="submit">Guardar</button>
                                            </form>
                                        <?php elseif ($usuario['rol'] === 'superadmin'): ?>
                                            <small>Rol reservado</small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$usuariosInternos): ?><tr><td colspan="5">No hay usuarios internos registrados.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        <?php endif; ?>

        <?php if ($section === 'automatizacion' && auth_has_role(['superadmin', 'admin'])): ?>
            <div class="grid">
                <article class="card">
                    <h3>Correo automatico</h3>
                    <p>Sin servicio SMTP pagado, el sistema deja los mensajes en cola para revision. Cuando tengan dominio/correo transaccional, se puede activar envio real.</p>
                    <p><strong>Pendientes:</strong> <?= e($stats['notificaciones']) ?></p>
                </article>
                <article class="card">
                    <h3>Webhook / Google Sheets</h3>
                    <p>Si configuras `lead_webhook_url` en `env.php`, cada lead se enviara automaticamente al destino externo.</p>
                    <p><strong>Destino actual:</strong> <?= e(config('lead_webhook_url', '') ?: 'Sin configurar') ?></p>
                </article>
                <article class="card">
                    <h3>Analytics</h3>
                    <p>Si configuras `ga4_measurement_id`, se cargara Google Analytics 4 sin tocar codigo.</p>
                    <p><strong>ID actual:</strong> <?= e(config('ga4_measurement_id', '') ?: 'Sin configurar') ?></p>
                </article>
            </div>
            <h3>Notificaciones pendientes</h3>
            <div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Tipo</th><th>Destinatario</th><th>Asunto</th><th>Estado</th></tr></thead><tbody>
                <?php foreach ($notificaciones as $notificacion): ?><tr><td><?= e($notificacion['fecha']) ?></td><td><?= e($notificacion['tipo']) ?></td><td><?= e($notificacion['destinatario']) ?></td><td><?= e($notificacion['asunto']) ?></td><td><?= e($notificacion['estado']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
            <h3>Eventos de integracion</h3>
            <div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Evento</th><th>Destino</th><th>Estado</th></tr></thead><tbody>
                <?php foreach ($integraciones as $integracion): ?><tr><td><?= e($integracion['fecha']) ?></td><td><?= e($integracion['evento']) ?></td><td><?= e($integracion['destino']) ?></td><td><?= e($integracion['estado']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>

        <?php if ($section === 'auditoria' && auth_has_role(['superadmin'])): ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Fecha</th><th>Usuario</th><th>Accion</th><th>Entidad</th><th>IP</th></tr></thead>
                    <tbody>
                    <?php foreach ($auditoria as $evento): ?>
                        <tr>
                            <td><?= e($evento['fecha']) ?></td><td><?= e($evento['usuario_nombre'] ?? 'Sistema') ?></td><td><?= e($evento['accion']) ?></td><td><?= e(($evento['entidad'] ?? '-') . ' #' . ($evento['entidad_id'] ?? '-')) ?></td><td><?= e($evento['ip']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        </div>
    </div>
</section>
