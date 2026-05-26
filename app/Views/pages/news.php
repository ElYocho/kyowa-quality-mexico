<?php
$noticias = cms_rows('noticias', 'news');
if (!$noticias) {
    $noticias = [
        ['fecha_publicacion' => '2026-03-05', 'titulo' => 'Kyowa Hakko celebra la Semana de Concientizacion Cerebral con Cognizin', 'resumen' => 'Contenido educativo sobre soluciones que apoyan el rendimiento cognitivo.', 'enlace' => null],
        ['fecha_publicacion' => '2025-09-03', 'titulo' => 'Cognizin para un envejecimiento saludable', 'resumen' => 'Campana educativa sobre salud cerebral respaldada por ciencia.', 'enlace' => null],
        ['fecha_publicacion' => '2025-08-30', 'titulo' => 'Ingredientes de marca y nuevos sistemas de entrega', 'resumen' => 'Tendencias de formulacion para productos diferenciados.', 'enlace' => null],
    ];
}
?>
<section class="news-banner">
    <div class="banner-text">
        <h1>Noticias y Eventos</h1>
        <p>Actualidad, estudios y tendencias del sector.</p>
    </div>
</section>
<section class="news-container">
    <?php foreach ($noticias as $noticia): ?>
        <article class="news-card-large">
            <span class="news-date"><?= e(date('d/m/Y', strtotime($noticia['fecha_publicacion']))) ?></span>
            <h2><?= e($noticia['titulo']) ?></h2>
            <p><?= e($noticia['resumen']) ?></p>
            <?php if (!empty($noticia['enlace'])): ?>
                <a class="button ghost" target="_blank" rel="noopener" href="<?= e($noticia['enlace']) ?>">Leer mas</a>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
