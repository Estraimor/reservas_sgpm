-- Reservas SGPM - Politécnico Misiones N.º 1
-- Tablas nuevas dentro de la BD del sistema (u756746073_SGPM)
-- para reservar equipamiento: antenas Starlink y proyectores.

CREATE TABLE IF NOT EXISTS equipos_reservables (
  id_equipo INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  tipo VARCHAR(50) NOT NULL,
  icono VARCHAR(50) NOT NULL DEFAULT 'fa-solid fa-satellite-dish',
  orden INT NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO equipos_reservables (nombre, tipo, icono, orden)
SELECT * FROM (SELECT 'Antena Starlink Chica' AS nombre, 'antena' AS tipo, 'fa-solid fa-satellite-dish' AS icono, 1 AS orden) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM equipos_reservables WHERE nombre = 'Antena Starlink Chica');

INSERT INTO equipos_reservables (nombre, tipo, icono, orden)
SELECT * FROM (SELECT 'Antena Starlink Grande', 'antena', 'fa-solid fa-satellite-dish', 2) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM equipos_reservables WHERE nombre = 'Antena Starlink Grande');

INSERT INTO equipos_reservables (nombre, tipo, icono, orden)
SELECT * FROM (SELECT 'Proyector 1', 'proyector', 'fa-solid fa-video', 3) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM equipos_reservables WHERE nombre = 'Proyector 1');

INSERT INTO equipos_reservables (nombre, tipo, icono, orden)
SELECT * FROM (SELECT 'Proyector 2', 'proyector', 'fa-solid fa-video', 4) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM equipos_reservables WHERE nombre = 'Proyector 2');

CREATE TABLE IF NOT EXISTS reservas_equipos (
  id_reserva INT AUTO_INCREMENT PRIMARY KEY,
  id_equipo INT NOT NULL,
  id_personal INT NULL,
  fecha DATE NOT NULL,
  hora_inicio TIME NOT NULL,
  hora_fin TIME NOT NULL,
  motivo VARCHAR(255) NULL,
  estado ENUM('activa','cancelada') NOT NULL DEFAULT 'activa',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reserva_equipo FOREIGN KEY (id_equipo) REFERENCES equipos_reservables(id_equipo),
  CONSTRAINT fk_reserva_personal FOREIGN KEY (id_personal) REFERENCES personal(id_personal),
  CONSTRAINT chk_horario_reserva CHECK (
    hora_inicio >= '19:00:00' AND hora_fin <= '23:00:00' AND hora_inicio < hora_fin
  ),
  INDEX idx_reserva_fecha_equipo (fecha, id_equipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
