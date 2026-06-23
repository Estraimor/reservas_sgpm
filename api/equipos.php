<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

try {
    $pdo = DB::conn();
    $stmt = $pdo->query(
        "SELECT id_equipo, nombre, tipo, icono
         FROM equipos_reservables
         WHERE activo = 1
         ORDER BY orden ASC"
    );
    echo json_encode(['ok' => true, 'data' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al obtener equipos']);
}
