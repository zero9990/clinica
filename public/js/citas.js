// Formulario de citas: límites de fecha/hora y ayuda del horario del doctor.
// Es solo ayuda para el usuario: el servidor vuelve a validar todo.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form_cita');
    if (!form) return;

    const selMedico = document.getElementById('id_medico');
    const inFecha = document.getElementById('fecha_cita');
    const inInicio = document.getElementById('hora_inicio');
    const inFin = document.getElementById('hora_fin');
    const ayuda = document.getElementById('ayuda_horario');

    const HORARIOS = JSON.parse(form.dataset.horarios || '[]');
    const DIAS = JSON.parse(form.dataset.dias || '{}');
    const MENSAJE_PASADO = 'No se puede agendar una cita en una fecha u hora que ya pasó.';
    const esEdicion = inFecha.dataset.original !== '';

    // ----- Reloj del servidor (zona horaria del sistema), no el de la computadora -----
    const desfase = new Date(form.dataset.hoy + 'T' + form.dataset.ahora + ':00') - Date.now();
    const ahora = () => new Date(Date.now() + desfase);
    const dos = n => String(n).padStart(2, '0');
    const fechaDe = d => d.getFullYear() + '-' + dos(d.getMonth() + 1) + '-' + dos(d.getDate());
    const horaDe = d => dos(d.getHours()) + ':' + dos(d.getMinutes());

    // En edición, la regla de "ya pasó" solo aplica si se cambió la fecha o la hora de inicio
    const reprogramada = () => !esEdicion
        || inFecha.value !== inFecha.dataset.original
        || inInicio.value !== inInicio.dataset.original;

    // ----- Límites: fecha mínima hoy; si es hoy, hora mínima la actual; fin > inicio -----
    function actualizarLimites() {
        const hoy = fechaDe(ahora());
        const horaActual = horaDe(ahora());
        const aplicar = reprogramada();

        if (aplicar) inFecha.min = hoy; else inFecha.removeAttribute('min');
        if (aplicar && inFecha.value === hoy) inInicio.min = horaActual; else inInicio.removeAttribute('min');

        const pasada = aplicar && inFecha.value && inInicio.value && (inFecha.value + ' ' + inInicio.value) < (hoy + ' ' + horaActual);
        inInicio.setCustomValidity(pasada ? MENSAJE_PASADO : '');

        if (inInicio.value) inFin.min = inInicio.value; else inFin.removeAttribute('min');
        const finInvalido = inInicio.value && inFin.value && inFin.value <= inInicio.value;
        inFin.setCustomValidity(finInvalido ? 'La hora de fin debe ser mayor que la hora de inicio.' : '');
    }

    // ----- Ayuda: horario del doctor para el día elegido -----
    function bloquesDelDia() {
        if (!selMedico.value || !inFecha.value) return null;
        const dia = new Date(inFecha.value + 'T00:00:00').getDay() || 7;   // 1 = lunes ... 7 = domingo
        return { dia, bloques: HORARIOS.filter(h => h.medico === +selMedico.value && h.dia === dia) };
    }

    function mostrarAyuda() {
        const r = bloquesDelDia();
        if (!r) { ayuda.textContent = ''; return; }
        const nombreDia = (DIAS[r.dia] || '').toLowerCase();
        ayuda.className = 'small ' + (r.bloques.length ? 'text-muted' : 'text-danger');
        ayuda.textContent = r.bloques.length
            ? 'Horario del doctor el ' + nombreDia + ': ' +
              r.bloques.map(b => b.inicio + '–' + b.fin + ' (citas de ' + b.duracion + ' min' + (b.consultorio ? ', ' + b.consultorio : '') + ')').join(' · ')
            : 'El doctor no atiende los ' + nombreDia + '.';
    }

    // Al elegir la hora de inicio, propone la hora fin según la duración del bloque
    function proponerFin() {
        const r = bloquesDelDia();
        if (!r || !inInicio.value) return;
        const b = r.bloques.find(b => inInicio.value >= b.inicio && inInicio.value < b.fin);
        if (!b) return;
        const [h, m] = inInicio.value.split(':').map(Number);
        const total = h * 60 + m + b.duracion;
        inFin.value = dos(Math.floor(total / 60)) + ':' + dos(total % 60);
    }

    selMedico.addEventListener('change', mostrarAyuda);
    inFecha.addEventListener('change', () => { mostrarAyuda(); actualizarLimites(); });
    inInicio.addEventListener('change', () => { proponerFin(); actualizarLimites(); });
    [inFecha, inInicio, inFin].forEach(el => el.addEventListener('input', actualizarLimites));
    setInterval(actualizarLimites, 30000);   // el "ahora" avanza mientras el formulario está abierto

    mostrarAyuda();
    actualizarLimites();
});
