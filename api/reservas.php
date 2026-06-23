<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

const HORA_MIN = '19:00:00';
const HORA_MAX = '23:00:00';

function responder(bool $ok, array $extra = [], int $code = 200): void
{
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $ok], $extra));
    exit;
}

$pdo = DB::conn();
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    $fecha = $_GET['fecha'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        responder(false, ['error' => 'Fecha inválida'], 400);
    }

    $stmt = $pdo->prepare(
        "SELECT re.id_reserva, re.id_equipo, re.hora_inicio, re.hora_fin, re.motivo,
                p.id_personal, p.apellido, p.nombre
         FROM reservas_equipos re
         LEFT JOIN personal p ON p.id_personal = re.id_personal
         WHERE re.fecha = :fecha AND re.estado = 'activa'
         ORDER BY re.hora_inicio ASC"
    );
    $stmt->execute(['fecha' => $fecha]);

    $data = array_map(function ($row) {
        return [
            'id_reserva'      => (int)$row['id_reserva'],
            'id_equipo'       => (int)$row['id_equipo'],
            'hora_inicio'     => substr($row['hora_inicio'], 0, 5),
            'hora_fin'        => substr($row['hora_fin'], 0, 5),
            'motivo'          => $row['motivo'],
            'profesor'        => $row['apellido'] ? $row['apellido'] . ', ' . $row['nombre'] : null,
        ];
    }, $stmt->fetchAll());

    responder(true, ['data' => $data]);
}

if ($metodo === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    $idEquipo   = (int)($body['id_equipo'] ?? 0);
    $idPersonal = isset($body['id_personal']) && $body['id_personal'] !== '' ? (int)$body['id_personal'] : null;
    $fecha      = (string)($body['fecha'] ?? '');
    $horaInicio = (string)($body['hora_inicio'] ?? '');
    $horaFin    = (string)($body['hora_fin'] ?? '');
    $motivo     = trim((string)($body['motivo'] ?? ''));

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        responder(false, ['error' => 'Fecha inválida'], 400);
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $horaInicio) || !preg_match('/^\d{2}:\d{2}$/', $horaFin)) {
        responder(false, ['error' => 'Horario inválido'], 400);
    }

    $horaInicio .= ':00';
    $horaFin    .= ':00';

    if ($horaInicio < HORA_MIN || $horaFin > HORA_MAX || $horaInicio >= $horaFin) {
        responder(false, ['error' => 'El horario debe estar entre 19:00 y 23:00'], 400);
    }
    if ($idEquipo <= 0) {
        responder(false, ['error' => 'Debe seleccionar un equipo'], 400);
    }
    if ($idPersonal === null) {
        responder(false, ['error' => 'Debe seleccionar un profesor'], 400);
    }

    // Verificar superposición de horarios para el mismo equipo
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM reservas_equipos
         WHERE id_equipo = :id_equipo AND fecha = :fecha AND estado = 'activa'
           AND hora_inicio < :hora_fin AND hora_fin > :hora_inicio"
    );
    $stmt->execute([
        'id_equipo'   => $idEquipo,
        'fecha'       => $fecha,
        'hora_inicio' => $horaInicio,
        'hora_fin'    => $horaFin,
    ]);

    if ((int)$stmt->fetchColumn() > 0) {
        responder(false, ['error' => 'Ese equipo ya está reservado en ese horario'], 409);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO reservas_equipos (id_equipo, id_personal, fecha, hora_inicio, hora_fin, motivo)
         VALUES (:id_equipo, :id_personal, :fecha, :hora_inicio, :hora_fin, :motivo)"
    );
    $stmt->execute([
        'id_equipo'   => $idEquipo,
        'id_personal' => $idPersonal,
        'fecha'       => $fecha,
        'hora_inicio' => $horaInicio,
        'hora_fin'    => $horaFin,
        'motivo'      => $motivo !== '' ? $motivo : null,
    ]);

    responder(true, ['id_reserva' => (int)$pdo->lastInsertId()], 201);
}

if ($metodo === 'DELETE') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $idReserva = (int)($body['id_reserva'] ?? 0);

    if ($idReserva <= 0) {
        responder(false, ['error' => 'Reserva inválida'], 400);
    }

    $stmt = $pdo->prepare("UPDATE reservas_equipos SET estado = 'cancelada' WHERE id_reserva = :id");
    $stmt->execute(['id' => $idReserva]);

    responder(true);
}

responder(false, ['error' => 'Método no soportado'], 405);
