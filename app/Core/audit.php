<?php

function audit_log(string $action, ?int $userId = null, ?string $entity = null, ?int $entityId = null, array $metadata = []): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO auditoria_eventos (usuario_id, accion, entidad, entidad_id, metadata, ip)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $action,
            $entity,
            $entityId,
            $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        ]);
    } catch (Throwable $e) {
        error_log('Audit log failed: ' . $e->getMessage());
    }
}
