<?php

function cms_value(string $key, string $fallback = ''): string
{
    $pdo = db_optional();
    if (!$pdo) {
        return $fallback;
    }

    try {
        $stmt = $pdo->prepare('SELECT valor FROM contenido_sitio WHERE clave = ?');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value !== false ? (string)$value : $fallback;
    } catch (Throwable $e) {
        error_log('CMS value failed: ' . $e->getMessage());
        return $fallback;
    }
}

function cms_rows(string $table, string $fallbackType = ''): array
{
    $pdo = db_optional();
    if (!$pdo) {
        return [];
    }

    $allowed = ['hero_slides', 'noticias', 'promociones'];
    if (!in_array($table, $allowed, true)) {
        return [];
    }

    try {
        if ($table === 'promociones') {
            return $pdo->query(
                "SELECT * FROM promociones
                 WHERE activo = 1
                 AND (fecha_inicio IS NULL OR fecha_inicio <= NOW())
                 AND (fecha_fin IS NULL OR fecha_fin >= NOW())
                 ORDER BY prioridad DESC, id DESC"
            )->fetchAll();
        }

        return $pdo->query("SELECT * FROM {$table} WHERE activo = 1 ORDER BY orden ASC, fecha_publicacion DESC, id DESC")->fetchAll();
    } catch (Throwable $e) {
        error_log('CMS rows failed: ' . $fallbackType . ' ' . $e->getMessage());
        return [];
    }
}

function track_conversion(string $type, ?int $leadId = null, array $metadata = []): void
{
    $pdo = db_optional();
    if (!$pdo) {
        return;
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO conversiones (tipo, lead_id, metadata, ip, user_agent)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $type,
            $leadId,
            $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $e) {
        error_log('Conversion tracking failed: ' . $e->getMessage());
    }
}

function queue_notification(string $type, string $recipient, string $subject, string $body, ?int $leadId = null): void
{
    try {
        db()->prepare(
            'INSERT INTO notificaciones_pendientes (tipo, destinatario, asunto, cuerpo, lead_id, estado)
             VALUES (?, ?, ?, ?, ?, "pendiente")'
        )->execute([$type, $recipient, $subject, $body, $leadId]);
    } catch (Throwable $e) {
        error_log('Notification queue failed: ' . $e->getMessage());
    }
}

function trigger_optional_webhook(string $event, array $payload): void
{
    $webhookUrl = trim((string)config('lead_webhook_url', ''));
    if ($webhookUrl === '') {
        return;
    }

    $payload = json_encode(['event' => $event, 'data' => $payload], JSON_UNESCAPED_UNICODE);
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $payload,
            'timeout' => 3,
        ],
    ]);

    $ok = @file_get_contents($webhookUrl, false, $context) !== false;

    try {
        db()->prepare(
            'INSERT INTO integraciones_eventos (evento, payload, destino, estado)
             VALUES (?, ?, ?, ?)'
        )->execute([$event, $payload, $webhookUrl, $ok ? 'enviado' : 'fallido']);
    } catch (Throwable $e) {
        error_log('Webhook event log failed: ' . $e->getMessage());
    }
}
