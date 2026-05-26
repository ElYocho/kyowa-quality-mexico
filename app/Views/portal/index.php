<?php
$user = auth_user();
$productos = db()->query('SELECT * FROM productos WHERE activo = 1 ORDER BY categoria ASC, nombre ASC')->fetchAll();
?>
<section class="portal-dashboard">
    <div class="portal-dashboard-inner">
        <header class="portal-hero-card">
            <div>
                <p class="eyebrow">Portal de socios</p>
                <h1>Catalogo de Ingredientes Activos</h1>
                <p>Bienvenido al portal exclusivo para socios. Aqui encontrara fichas tecnicas actualizadas, acceso a cotizacion y contacto directo con el equipo comercial.</p>
            </div>
            <div class="portal-stat">
                <strong><?= e(count($productos)) ?></strong>
                <span>productos activos</span>
            </div>
        </header>

        <div class="portal-product-grid">
            <?php foreach ($productos as $producto): ?>
                <article class="portal-product-card">
                    <div class="portal-card-head">
                        <div>
                            <h2><?= e($producto['nombre']) ?></h2>
                            <span><?= e($producto['categoria'] ?? 'Ingrediente') ?></span>
                        </div>
                        <small>Activo</small>
                    </div>
                    <p class="portal-description"><?= nl2br(e($producto['descripcion'])) ?></p>
                    <div class="portal-benefits">
                        <strong>Beneficios y aplicaciones</strong>
                        <p><?= nl2br(e($producto['beneficios'])) ?></p>
                    </div>
                    <?php $text = 'Hola, soy ' . $user['nombre'] . '. Me interesa cotizar: ' . $producto['nombre']; ?>
                    <div class="portal-card-actions">
                        <a class="portal-quote-button" target="_blank" rel="noopener" href="https://wa.me/<?= e(config('whatsapp')) ?>?text=<?= e(urlencode($text)) ?>">Solicitar ficha y cotizar</a>
                        <?php if (!empty($producto['ficha_url'])): ?>
                            <a class="portal-file-button" target="_blank" rel="noopener" href="<?= e($producto['ficha_url']) ?>">Ver PDF</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$productos): ?>
                <article class="portal-product-card"><h2>Catalogo en actualizacion</h2><p>Pronto se publicaran ingredientes disponibles.</p></article>
            <?php endif; ?>
        </div>
    </div>
</section>
