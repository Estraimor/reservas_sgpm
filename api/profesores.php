<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = DB::conn();
    $stmt = $pdo->query(
        "SELECT DISTINCT p.id_personal, p.apellido, p.nombre
         FROM personal p
         JOIN usuario u ON u.id_usuario = p.id_usuario
         JOIN usuarioxroles_sistema ur ON ur.id_usuario = u.id_usuario AND ur.activo = 1
         JOIN roles_sistema r ON r.id_rol_sistema = ur.id_rol_sistema
         WHERE r.nombre = 'Docente'
         ORDER BY p.apellido ASC, p.nombre ASC"
    );
    $data = array_map(function ($row) {
        return [
            'id_personal' => (int)$row['id_personal'],
            'nombre_completo' => $row['apellido'] . ', ' . $row['nombre'],
        ];
    }, $stmt->fetchAll());

    echo json_encode(['ok' => true, 'data' => $data]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al obtener profesores']);
}
