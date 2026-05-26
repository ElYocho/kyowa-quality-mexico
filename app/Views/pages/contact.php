<?php
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (!rate_limit('contact', 5, 300)) {
        $errors[] = 'Demasiados mensajes enviados. Espere unos minutos.';
    }

    $nombre = input_string('nombre', 120);
    $empresa = input_string('empresa', 120);
    $email = input_email('email');
    $telefono = input_string('telefono', 40);
    $asunto = input_string('asunto', 30);
    $mensaje = input_string('mensaje', 3000);
    $permitidos = ['ventas', 'tecnico', 'portal', 'otros'];

    if ($nombre === '' || $email === '' || $mensaje === '' || !in_array($asunto, $permitidos, true) || empty($_POST['privacidad'])) {
        $errors[] = 'Complete los campos obligatorios y acepte la politica de privacidad.';
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO leads (nombre, empresa, email, telefono, asunto, mensaje) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$nombre, $empresa, $email, $telefono, $asunto, $mensaje]);
        $leadId = (int)db()->lastInsertId();
        audit_log('lead.created', null, 'leads', $leadId, ['asunto' => $asunto]);
        track_conversion('contact_form', $leadId, ['asunto' => $asunto]);
        queue_notification('lead_internal', config('sales_email'), 'Nuevo lead desde Kyowa Mexico', "Nombre: {$nombre}\nEmpresa: {$empresa}\nCorreo: {$email}\nTelefono: {$telefono}\nAsunto: {$asunto}\n\n{$mensaje}", $leadId);
        queue_notification('lead_confirmation', $email, 'Recibimos su mensaje', 'Gracias por contactar a Kyowa Quality Mexico. Su solicitud fue recibida correctamente y sera revisada por nuestro equipo.', $leadId);
        trigger_optional_webhook('lead.created', [
            'id' => $leadId,
            'nombre' => $nombre,
            'empresa' => $empresa,
            'email' => $email,
            'telefono' => $telefono,
            'asunto' => $asunto,
        ]);
        redirect('thanks', ['type' => 'contact']);
    }
}
?>

<section class="contact-banner">
    <div class="banner-text">
        <h1>Contactenos</h1>
        <p>Estamos listos para asistirle con informacion de productos, ventas y soporte tecnico.</p>
    </div>
</section>

<section class="contact-section">
    <div class="contact-container">
        <aside class="contact-info panel">
            <h2>Contacto</h2>
            <p class="lead">Ventas, soporte tecnico y solicitudes para distribuidores.</p>
            <p><strong>Direccion Comercial</strong><br>Leon, Guanajuato<br>Mexico</p>
            <p><strong>Soporte a Clientes</strong><br>Lunes - Viernes: 9:00 AM - 6:00 PM</p>
            <p><strong>Correo Electronico</strong><br><?= e(config('support_email')) ?><br><?= e(config('sales_email')) ?></p>
            <p><strong>Ubicacion:</strong><br>Leon, Guanajuato, Mexico</p>
        </aside>

        <form class="contact-form form" method="post">
            <h2>Envienos un mensaje</h2>
            <?php if ($success): ?><div class="alert success">Mensaje enviado correctamente.</div><?php endif; ?>
            <?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
            <?= csrf_field() ?>
            <div class="field"><label>Nombre *</label><input name="nombre" required value="<?= e($nombre ?? '') ?>"></div>
            <div class="field"><label>Empresa</label><input name="empresa" value="<?= e($empresa ?? '') ?>"></div>
            <div class="field"><label>Correo *</label><input type="email" name="email" required value="<?= e($email ?? '') ?>"></div>
            <div class="field"><label>Telefono</label><input name="telefono" value="<?= e($telefono ?? '') ?>"></div>
            <div class="field">
                <label>Asunto *</label>
                <select name="asunto" required>
                    <option value="">Seleccione...</option>
                    <option value="ventas" <?= selected('ventas', $asunto ?? '') ?>>Ventas / Cotizacion</option>
                    <option value="tecnico" <?= selected('tecnico', $asunto ?? '') ?>>Soporte tecnico</option>
                    <option value="portal" <?= selected('portal', $asunto ?? '') ?>>Portal B2B</option>
                    <option value="otros" <?= selected('otros', $asunto ?? '') ?>>Otros</option>
                </select>
            </div>
            <div class="field"><label>Mensaje *</label><textarea name="mensaje" required><?= e($mensaje ?? '') ?></textarea></div>
            <label class="field"><input type="checkbox" name="privacidad" required> Acepto el tratamiento de mis datos conforme a la politica de privacidad.</label>
            <button class="button" type="submit">Enviar mensaje</button>
        </form>
    </div>
</section>

<section class="map-section">
    <div class="map-container">
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d119424.36398914841!2d-101.76189998638766!3d21.1160395729792!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x842bbf610d4ab533%3A0xc3c5188f5739db82!2sLe%C3%B3n%2C%20Gto.!5e0!3m2!1ses-419!2smx!4v1713300000000!5m2!1ses-419!2smx" width="100%" height="100%" style="border:0;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
</section>
