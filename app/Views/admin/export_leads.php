<?php
$user = auth_user();

if (!auth_has_role(['superadmin', 'admin', 'vendedor'])) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$estado = input_get_string('estado', 20);
$asunto = input_get_string('asunto', 20);
$q = input_get_string('q', 120);
$desde = input_get_date('desde');
$hasta = input_get_date('hasta');

$allowedEstados = ['nuevo', 'en_proceso', 'atendido'];
$allowedAsuntos = ['ventas', 'tecnico', 'portal', 'otros'];
$where = [];
$params = [];

if (in_array($estado, $allowedEstados, true)) {
    $where[] = 'l.estado = ?';
    $params[] = $estado;
}

if (in_array($asunto, $allowedAsuntos, true)) {
    $where[] = 'l.asunto = ?';
    $params[] = $asunto;
}

if ($desde !== '') {
    $where[] = 'DATE(l.fecha) >= ?';
    $params[] = $desde;
}

if ($hasta !== '') {
    $where[] = 'DATE(l.fecha) <= ?';
    $params[] = $hasta;
}

if ($q !== '') {
    $where[] = '(l.nombre LIKE ? OR l.empresa LIKE ? OR l.email LIKE ? OR l.telefono LIKE ? OR l.mensaje LIKE ?)';
    $term = '%' . $q . '%';
    array_push($params, $term, $term, $term, $term, $term);
}

$sql = 'SELECT l.id, l.fecha, l.nombre, l.empresa, l.email, l.telefono, l.asunto, l.estado, l.mensaje, l.notas, u.nombre atendido_por
        FROM leads l
        LEFT JOIN usuarios u ON l.atendido_por = u.id';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY l.fecha DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

audit_log('leads.exported', (int)$user['id'], 'leads', null, [
    'count' => count($rows),
    'filters' => compact('estado', 'asunto', 'q', 'desde', 'hasta'),
]);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="leads_kyowa_' . date('Y-m-d_H-i') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fputs($out, "\xEF\xBB\xBF");
fputcsv($out, ['ID', 'Fecha', 'Nombre', 'Empresa', 'Email', 'Telefono', 'Asunto', 'Estado', 'Mensaje', 'Notas', 'Atendido por']);

foreach ($rows as $row) {
    fputcsv($out, [
        $row['id'],
        $row['fecha'],
        $row['nombre'],
        $row['empresa'],
        $row['email'],
        $row['telefono'],
        $row['asunto'],
        $row['estado'],
        $row['mensaje'],
        $row['notas'],
        $row['atendido_por'],
    ]);
}

fclose($out);
exit;
