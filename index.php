<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reservas de Equipos · Politécnico Misiones</title>
  <link rel="icon" href="assets/img/politecnico.png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
  <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body>

<header class="topbar">
  <div class="topbar__brand">
    <img src="assets/img/politecnico.png" alt="Politécnico Misiones">
    <div class="topbar__text">
      <div class="topbar__title">Reservas de Equipos</div>
      <div class="topbar__sub">Politécnico Misiones N.º 1</div>
    </div>
  </div>

  <div class="topbar__nav">
    <button id="btnPrev" class="nav-btn" aria-label="Día anterior"><i class="fa-solid fa-chevron-left"></i></button>
    <input type="date" id="inputFecha" class="nav-date">
    <button id="btnHoy" class="nav-btn nav-btn--ghost">Hoy</button>
    <button id="btnNext" class="nav-btn" aria-label="Día siguiente"><i class="fa-solid fa-chevron-right"></i></button>
  </div>
</header>

<main class="contenido">
  <div class="leyenda">
    <span class="leyenda__item"><span class="leyenda__dot leyenda__dot--libre"></span> Libre</span>
    <span class="leyenda__item"><span class="leyenda__dot leyenda__dot--ocupado"></span> Reservado</span>
  </div>

  <div class="grid-wrap">
    <table class="grid-timeline" id="gridTimeline">
      <thead>
        <tr id="gridHeadRow">
          <th class="col-hora">Hora</th>
        </tr>
      </thead>
      <tbody id="gridBody">
      </tbody>
    </table>
  </div>
</main>

<!-- Modal de reserva -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal-box">
    <div class="modal-box__head">
      <div class="modal-box__title" id="modalTitulo">Nueva reserva</div>
      <button class="modal-box__close" id="modalClose" aria-label="Cerrar">&times;</button>
    </div>
    <form id="formReserva" class="modal-box__body">
      <input type="hidden" id="fEquipo" name="id_equipo">
      <input type="hidden" id="fFecha" name="fecha">

      <label class="campo">
        <span>Equipo</span>
        <input type="text" id="fEquipoNombre" disabled>
      </label>

      <div class="campo-fila">
        <label class="campo">
          <span>Desde</span>
          <select id="fHoraInicio" name="hora_inicio" required></select>
        </label>
        <label class="campo">
          <span>Hasta</span>
          <select id="fHoraFin" name="hora_fin" required></select>
        </label>
      </div>

      <label class="campo">
        <span>Profesor/a</span>
        <select id="fProfesor" name="id_personal" required>
          <option value="">Seleccionar...</option>
        </select>
      </label>

      <label class="campo">
        <span>Motivo (opcional)</span>
        <textarea id="fMotivo" name="motivo" rows="2" placeholder="Ej: Clase de Robótica, comisión 3°A"></textarea>
      </label>

      <div class="modal-box__error" id="formError"></div>

      <div class="modal-box__actions">
        <button type="button" class="btn btn--ghost" id="btnCancelarModal">Cancelar</button>
        <button type="submit" class="btn btn--primary">Reservar</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="assets/js/app.js?v=<?php echo time(); ?>" defer></script>
</body>
</html>
