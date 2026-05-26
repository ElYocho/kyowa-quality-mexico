<?php
$slides = cms_rows('hero_slides', 'home');
$noticias = array_slice(cms_rows('noticias', 'home'), 0, 3);
$promos = cms_rows('promociones', 'home');

if (!$slides) {
    $slides = [
        ['titulo' => 'Por la Salud y el Bienestar del Mundo', 'subtitulo' => 'En busqueda de la ciencia para ingredientes funcionales de alta calidad.', 'imagen_url' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1920&q=80', 'cta_texto' => 'Conocer mas', 'cta_url' => url('about'), 'estilo' => 'green'],
        ['titulo' => 'Ingredientes de Clase Mundial', 'subtitulo' => 'Soporte cientifico para un estilo de vida activo y formulaciones diferenciadas.', 'imagen_url' => 'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?auto=format&fit=crop&w=1920&q=80', 'cta_texto' => 'Ver investigacion', 'cta_url' => url('research'), 'estilo' => 'blue'],
        ['titulo' => 'Tecnologia de Fermentacion', 'subtitulo' => 'Calidad, trazabilidad y respaldo tecnico para el mercado nutraceutico.', 'imagen_url' => 'https://images.unsplash.com/photo-1532187863486-abf9dbad1b69?auto=format&fit=crop&w=1920&q=80', 'cta_texto' => 'Contactanos', 'cta_url' => url('contact'), 'estilo' => 'green'],
    ];
}

if (!$noticias) {
    $noticias = [
        ['fecha_publicacion' => '2026-03-05', 'titulo' => 'Semana de Concientizacion Cerebral con Cognizin', 'resumen' => 'Soluciones de vanguardia para apoyar el rendimiento cognitivo.'],
        ['fecha_publicacion' => '2025-09-03', 'titulo' => 'Cognizin para envejecimiento saludable', 'resumen' => 'Campana educativa sobre salud cerebral respaldada por ciencia.'],
        ['fecha_publicacion' => '2025-08-30', 'titulo' => 'Ingredientes de marca y nuevos sistemas', 'resumen' => 'Formulaciones enfocadas en salud, diferenciacion y estabilidad.'],
    ];
}
?>

<?php if ($promos): ?>
    <section class="promo-strip">
        <?php foreach (array_slice($promos, 0, 1) as $promo): ?>
            <div>
                <strong><?= e($promo['titulo']) ?></strong>
                <span><?= e($promo['descripcion']) ?></span>
            </div>
            <a class="button light" href="<?= e($promo['cta_url']) ?>"><?= e($promo['cta_texto']) ?></a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<section class="hero-carousel" data-carousel>
    <?php foreach ($slides as $index => $slide): ?>
        <article class="hero-slide <?= $index === 0 ? 'active' : '' ?>" data-slide style="--hero: url('<?= e($slide['imagen_url']) ?>')">
            <div class="hero-panel <?= ($slide['estilo'] ?? '') === 'blue' ? 'blue' : '' ?>">
                <h1><?= e($slide['titulo']) ?></h1>
                <p><?= e($slide['subtitulo']) ?></p>
                <a href="<?= e($slide['cta_url']) ?>" class="button outline-light"><?= e($slide['cta_texto']) ?></a>
            </div>
        </article>
    <?php endforeach; ?>
    <button class="carousel-control prev" type="button" data-carousel-prev aria-label="Anterior">‹</button>
    <button class="carousel-control next" type="button" data-carousel-next aria-label="Siguiente">›</button>
    <div class="carousel-dots">
        <?php foreach ($slides as $index => $slide): ?>
            <button class="<?= $index === 0 ? 'active' : '' ?>" type="button" data-carousel-dot aria-label="Slide <?= e($index + 1) ?>"></button>
        <?php endforeach; ?>
    </div>
</section>

<section class="intro-section">
    <h2><?= e(cms_value('home_intro_titulo', 'Kyowa: Ciencia para la Salud')) ?></h2>
    <p><?= e(cms_value('home_intro_texto', 'Lider mundial en nutraceuticos, tecnologia de fermentacion y soluciones para formulaciones modernas.')) ?></p>
</section>

<section class="section quality-section">
    <div class="section-inner">
        <h2><?= e(cms_value('home_calidad_titulo', 'Ingredientes con calidad asegurada')) ?></h2>
        <p class="lead"><?= e(cms_value('home_calidad_texto', 'Acompanamos a fabricantes, distribuidores y marcas con ingredientes respaldados por investigacion, trazabilidad y experiencia global.')) ?></p>
        <div class="circle-grid">
            <article class="circle-card">
                <img src="https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&w=500&q=80" alt="Suplementos">
                <h3>Suplementos</h3>
            </article>
            <article class="circle-card">
                <img src="https://images.unsplash.com/photo-1556881286-fc6915169721?auto=format&fit=crop&w=500&q=80" alt="Bebidas funcionales">
                <h3>Bebidas</h3>
            </article>
            <article class="circle-card">
                <img src="https://images.unsplash.com/photo-1587854692152-cbe660dbde88?auto=format&fit=crop&w=500&q=80" alt="Farmaceuticos">
                <h3>Farmaceuticos</h3>
            </article>
        </div>
    </div>
</section>

<h2 class="branded-title">Nuestras Marcas</h2>

<section class="branded-banner banner-cognizin">
    <div class="branded-box">
        <h3>Cognizin</h3>
        <h4>Energia cerebral</h4>
        <p>Citicolina de marca para enfoque, memoria y rendimiento cognitivo.</p>
        <a href="https://cognizin.com/es" target="_blank" rel="noopener" class="button outline-light">Saber mas</a>
    </div>
</section>

<section class="branded-banner banner-setria">
    <div class="branded-box">
        <h3>Setria</h3>
        <h4>Antioxidante maestro</h4>
        <p>Glutation de alta pureza para soporte antioxidante y bienestar celular.</p>
        <a href="https://setriaglutathione.com/es" target="_blank" rel="noopener" class="button outline-light">Saber mas</a>
    </div>
</section>

<section class="section">
    <div class="section-inner">
        <h2>Ultimas noticias</h2>
        <div class="news-grid">
            <?php foreach ($noticias as $noticia): ?>
                <article class="news-card">
                    <span><?= e(date('d M Y', strtotime($noticia['fecha_publicacion']))) ?></span>
                    <h3><?= e($noticia['titulo']) ?></h3>
                    <p><?= e($noticia['resumen']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
