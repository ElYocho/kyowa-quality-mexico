<?php
$type = route_name($_GET['type'] ?? 'contact');
track_conversion('thank_you_view', null, ['type' => $type]);
?>
<section class="section">
    <div class="section-inner">
        <article class="panel thank-you-panel">
            <p class="eyebrow">Solicitud recibida</p>
            <h1>Gracias por contactarnos</h1>
            <p class="lead">Su informacion fue registrada correctamente. El equipo de Kyowa Quality Mexico revisara la solicitud y dara seguimiento por los medios disponibles.</p>
            <p class="actions">
                <a class="button" href="<?= e(url('home')) ?>">Volver al inicio</a>
                <a class="button ghost" href="<?= e(url('contact')) ?>">Enviar otra solicitud</a>
            </p>
        </article>
    </div>
</section>
