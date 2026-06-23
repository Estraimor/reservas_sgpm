(function () {
  const API = {
    equipos: 'api/equipos.php',
    profesores: 'api/profesores.php',
    reservas: 'api/reservas.php',
  };

  const HORA_DESDE = 19;
  const HORA_HASTA = 23;

  let equipos = [];
  let profesores = [];
  let reservas = [];
  let fechaActual = hoyISO();

  const $inputFecha = document.getElementById('inputFecha');
  const $gridHeadRow = document.getElementById('gridHeadRow');
  const $gridBody = document.getElementById('gridBody');

  const $modalOverlay = document.getElementById('modalOverlay');
  const $formReserva = document.getElementById('formReserva');
  const $fEquipo = document.getElementById('fEquipo');
  const $fFecha = document.getElementById('fFecha');
  const $fEquipoNombre = document.getElementById('fEquipoNombre');
  const $fHoraInicio = document.getElementById('fHoraInicio');
  const $fHoraFin = document.getElementById('fHoraFin');
  const $fProfesor = document.getElementById('fProfesor');
  const $fMotivo = document.getElementById('fMotivo');
  const $formError = document.getElementById('formError');

  function pad(n) { return String(n).padStart(2, '0'); }

  function hoyISO() {
    const d = new Date();
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  }

  function generarMarcas() {
    const marcas = [];
    for (let h = HORA_DESDE; h <= HORA_HASTA; h++) {
      marcas.push(`${pad(h)}:00`);
      if (h !== HORA_HASTA) marcas.push(`${pad(h)}:30`);
    }
    return marcas; // 19:00 ... 23:00
  }

  function generarSlots() {
    const marcas = generarMarcas();
    return marcas.slice(0, -1); // inicios de slot, sin el 23:00 final
  }

  function indiceDeHora(hora) {
    const marcas = generarMarcas();
    return marcas.indexOf(hora);
  }

  function sumarSlots(hora, cantidad) {
    const marcas = generarMarcas();
    const idx = marcas.indexOf(hora) + cantidad;
    return marcas[idx];
  }

  async function fetchJSON(url, options) {
    const res = await fetch(url, options);
    const data = await res.json().catch(() => ({}));
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Error de comunicación con el servidor');
    }
    return data;
  }

  async function cargarEquipos() {
    const data = await fetchJSON(API.equipos);
    equipos = data.data;
  }

  async function cargarProfesores() {
    const data = await fetchJSON(API.profesores);
    profesores = data.data;
    $fProfesor.innerHTML = '<option value=""></option>' +
      profesores.map(p => `<option value="${p.id_personal}">${escapeHtml(p.nombre_completo)}</option>`).join('');

    $(document.getElementById('fProfesor')).select2({
      width: '100%',
      placeholder: 'Buscar profesor/a...',
      language: {
        noResults: () => 'Sin resultados',
        searching: () => 'Buscando...',
      },
    });
  }

  async function cargarReservas() {
    const data = await fetchJSON(`${API.reservas}?fecha=${encodeURIComponent(fechaActual)}`);
    reservas = data.data;
  }

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function renderHead() {
    $gridHeadRow.innerHTML = '<th class="col-hora">Hora</th>' +
      equipos.map(eq => `
        <th>
          <i class="${eq.icono} th-icon"></i>
          ${escapeHtml(eq.nombre)}
        </th>
      `).join('');
  }

  function construirMatriz(slots) {
    // matriz[idEquipo][slotIndex] = { tipo: 'inicio'|'cubierto', reserva, span }
    const matriz = {};
    equipos.forEach(eq => { matriz[eq.id_equipo] = new Array(slots.length).fill(null); });

    reservas.forEach(r => {
      const idxInicio = indiceDeHora(r.hora_inicio);
      const idxFin = indiceDeHora(r.hora_fin);
      if (idxInicio === -1 || idxFin === -1 || !matriz[r.id_equipo]) return;

      const span = idxFin - idxInicio;
      matriz[r.id_equipo][idxInicio] = { tipo: 'inicio', reserva: r, span };
      for (let i = idxInicio + 1; i < idxFin; i++) {
        matriz[r.id_equipo][i] = { tipo: 'cubierto' };
      }
    });

    return matriz;
  }

  function renderGrid() {
    const slots = generarSlots();
    const matriz = construirMatriz(slots);

    $gridBody.innerHTML = '';

    slots.forEach((horaInicioSlot, i) => {
      const horaFinSlot = sumarSlots(horaInicioSlot, 1);
      const tr = document.createElement('tr');

      const tdHora = document.createElement('td');
      tdHora.className = 'col-hora';
      tdHora.textContent = horaInicioSlot;
      tr.appendChild(tdHora);

      equipos.forEach(eq => {
        const celda = matriz[eq.id_equipo][i];

        if (celda && celda.tipo === 'cubierto') {
          return; // ya cubierta por rowspan de una celda anterior
        }

        const td = document.createElement('td');

        if (celda && celda.tipo === 'inicio') {
          const r = celda.reserva;
          td.className = 'celda-slot ocupado';
          if (celda.span > 1) td.rowSpan = celda.span;
          td.innerHTML = `
            <div class="reserva-card">
              <div class="reserva-card__nombre">${escapeHtml(r.profesor || 'Sin profesor')}</div>
              <div class="reserva-card__hora">${r.hora_inicio} - ${r.hora_fin}</div>
              <button type="button" class="reserva-card__cancel" data-id="${r.id_reserva}">Cancelar</button>
            </div>
          `;
          td.querySelector('.reserva-card__cancel').addEventListener('click', (ev) => {
            ev.stopPropagation();
            cancelarReserva(r.id_reserva);
          });
        } else {
          td.className = 'celda-slot libre';
          td.innerHTML = '<i class="fa-solid fa-plus add-ic"></i>';
          td.addEventListener('click', () => abrirModal(eq, horaInicioSlot, horaFinSlot));
        }

        tr.appendChild(td);
      });

      $gridBody.appendChild(tr);
    });
  }

  async function refrescarTodo() {
    try {
      await cargarReservas();
      renderGrid();
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: err.message });
    }
  }

  function poblarSelectHoras(select, marcas, excluir) {
    select.innerHTML = marcas
      .filter(h => h !== excluir)
      .map(h => `<option value="${h}">${h}</option>`).join('');
  }

  function abrirModal(equipo, horaInicio, horaFin) {
    const marcas = generarMarcas();

    $fEquipo.value = equipo.id_equipo;
    $fFecha.value = fechaActual;
    $fEquipoNombre.value = equipo.nombre;

    $fHoraInicio.innerHTML = marcas.slice(0, -1).map(h => `<option value="${h}">${h}</option>`).join('');
    $fHoraInicio.value = horaInicio;

    actualizarHorasFin();
    $fHoraFin.value = horaFin;

    $(document.getElementById('fProfesor')).val('').trigger('change');
    $fMotivo.value = '';
    $formError.classList.remove('is-visible');
    $formError.textContent = '';

    $modalOverlay.classList.add('is-open');
  }

  function actualizarHorasFin() {
    const marcas = generarMarcas();
    const idxInicio = marcas.indexOf($fHoraInicio.value);
    const opciones = marcas.slice(idxInicio + 1);
    $fHoraFin.innerHTML = opciones.map(h => `<option value="${h}">${h}</option>`).join('');
  }

  function cerrarModal() {
    $modalOverlay.classList.remove('is-open');
  }

  async function cancelarReserva(idReserva) {
    const confirmacion = await Swal.fire({
      icon: 'warning',
      title: '¿Cancelar reserva?',
      text: 'Esta acción liberará el horario para el equipo seleccionado.',
      showCancelButton: true,
      confirmButtonText: 'Sí, cancelar',
      cancelButtonText: 'Volver',
      confirmButtonColor: '#d32f2f',
    });

    if (!confirmacion.isConfirmed) return;

    try {
      await fetchJSON(API.reservas, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_reserva: idReserva }),
      });
      await refrescarTodo();
      Swal.fire({ icon: 'success', title: 'Reserva cancelada', timer: 1400, showConfirmButton: false });
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: err.message });
    }
  }

  $fHoraInicio.addEventListener('change', actualizarHorasFin);

  $formReserva.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    $formError.classList.remove('is-visible');

    try {
      await fetchJSON(API.reservas, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id_equipo: $fEquipo.value,
          fecha: $fFecha.value,
          hora_inicio: $fHoraInicio.value,
          hora_fin: $fHoraFin.value,
          id_personal: $fProfesor.value,
          motivo: $fMotivo.value,
        }),
      });

      cerrarModal();
      await refrescarTodo();
      Swal.fire({ icon: 'success', title: 'Reserva creada', timer: 1400, showConfirmButton: false });
    } catch (err) {
      $formError.textContent = err.message;
      $formError.classList.add('is-visible');
    }
  });

  document.getElementById('modalClose').addEventListener('click', cerrarModal);
  document.getElementById('btnCancelarModal').addEventListener('click', cerrarModal);
  $modalOverlay.addEventListener('click', (ev) => {
    if (ev.target === $modalOverlay) cerrarModal();
  });

  function cambiarFecha(nuevaFecha) {
    fechaActual = nuevaFecha;
    $inputFecha.value = fechaActual;
    refrescarTodo();
  }

  $inputFecha.addEventListener('change', () => cambiarFecha($inputFecha.value));

  document.getElementById('btnHoy').addEventListener('click', () => cambiarFecha(hoyISO()));

  document.getElementById('btnPrev').addEventListener('click', () => {
    const d = new Date(fechaActual + 'T00:00:00');
    d.setDate(d.getDate() - 1);
    cambiarFecha(`${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`);
  });

  document.getElementById('btnNext').addEventListener('click', () => {
    const d = new Date(fechaActual + 'T00:00:00');
    d.setDate(d.getDate() + 1);
    cambiarFecha(`${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`);
  });

  async function init() {
    $inputFecha.value = fechaActual;
    try {
      await Promise.all([cargarEquipos(), cargarProfesores()]);
      renderHead();
      await refrescarTodo();
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error al iniciar', text: err.message });
    }
  }

  init();
})();
