<?php
class CitaController extends Controller
{
    private Cita $citaModel;
    private Medico $medicoModel;
    private HorarioMedico $horarioModel;
    private array $roles = ['Administrador', 'Recepción', 'Médico', 'Enfermería'];

    private const MENSAJE_PASADO = 'No se puede agendar una cita en una fecha u hora que ya pasó.';

    public function __construct(PDO $conexion)
    {
        $this->citaModel = new Cita($conexion);
        $this->medicoModel = new Medico($conexion);
        $this->horarioModel = new HorarioMedico($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Citas';
        $busqueda = trim($_GET['busqueda'] ?? '');
        $fecha = trim($_GET['fecha'] ?? '');

        ['filas' => $citas, 'paginacion' => $paginacion] = $this->citaModel->listar($busqueda, $fecha);
        $estados = $this->citaModel->listarEstados();

        // La vista solo pinta: aquí se decide qué acciones tiene cada cita
        foreach ($citas as &$c) {
            $c['puede_llegada'] = $c['fecha_cita'] === date('Y-m-d') && !in_array($c['estado'], Cita::ESTADOS_SIN_LLEGADA, true);
            $c['opciones'] = $this->opcionesEstado($c['estado'], $estados);
        }
        unset($c);
        require_once __DIR__ . '/../views/citas/index.php';
    }

    // Estados a los que se puede pasar a mano desde el actual, con su mensaje de confirmación
    private function opcionesEstado(string $actual, array $estados): array
    {
        $permitidos = Cita::TRANSICIONES_MANUALES[$actual] ?? [];
        $opciones = [];
        foreach ($estados as $es) {
            if (in_array($es['nombre'], $permitidos, true)) {
                $es['confirmar'] = in_array($es['nombre'], Cita::ESTADOS_CERRADOS, true)
                    ? '¿Marcar la cita como "' . $es['nombre'] . '"? No se podrá revertir.'
                    : '';
                $opciones[] = $es;
            }
        }
        return $opciones;
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Agendar cita';
        $cita = null;
        $agendaBloqueada = false;
        $estadoActual = '';
        $this->cargarListas($pacientes, $medicos, $estados, $seguros, $horariosJson);
        require_once __DIR__ . '/../views/citas/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('citas');
        $datos = $this->recogerDatos();
        // Toda cita nueva nace "Programada" (el estado no se elige en el formulario)
        $datos['id_estado_cita'] = $this->citaModel->idEstadoPorNombre('Programada');

        $error = $this->validar($datos);
        // Fecha + hora de inicio no pueden haber pasado
        if ($error === '' && $this->yaPaso($datos)) {
            $error = self::MENSAJE_PASADO;
        }
        // Debe caer dentro del horario del doctor y no chocar con otra cita
        if ($error === '') {
            $error = $this->validarAgenda($datos);
        }
        if ($error !== '') {
            volverConError($error, 'cita-crear');
        }

        $datos['id_usuario_registro'] = $_SESSION['usuario']['id_usuario'];

        try {
            $nuevoId = $this->citaModel->crear($datos);
            auditar('crear', 'citas', $nuevoId, $datos);
            mensaje('Cita agendada correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, [], 'No se pudo agendar la cita.'), 'cita-crear');
        }
        redirigir('citas');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $cita = $id > 0 ? $this->citaModel->buscarPorId($id) : null;

        if (!$cita) {
            mensaje('Cita no encontrada.', 'error');
            redirigir('citas');
        }

        $titulo = 'Editar cita';
        $this->cargarListas($pacientes, $medicos, $estados, $seguros, $horariosJson);
        // Si el paciente ya llegó (o la cita está cerrada), no se cambian paciente, médico, fecha ni horas
        $estadoActual = $this->citaModel->nombreEstado($id);
        $agendaBloqueada = $this->agendaBloqueada($id, $estadoActual);
        require_once __DIR__ . '/../views/citas/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('citas');

        $id = (int) ($_POST['id_cita'] ?? 0);
        $datos = $this->recogerDatos();
        $actual = $id > 0 ? $this->citaModel->buscarPorId($id) : null;

        if (!$actual) {
            mensaje('Cita no encontrada.', 'error');
            redirigir('citas');
        }
        // El estado no se cambia desde el formulario: solo con el botón "Estado", la llegada, el triaje o la consulta
        $datos['id_estado_cita'] = (int) $actual['id_estado_cita'];
        // Mismo médico: se conserva la especialidad con que se agendó
        if ((int) $actual['id_medico'] === $datos['id_medico']) {
            $datos['id_especialidad'] = (int) $actual['id_especialidad'];
        }

        $error = $this->validar($datos);
        if ($error !== '') {
            volverConError($error, 'cita-editar&id=' . $id);
        }

        // Si el paciente ya llegó o la cita está cerrada, solo se editan seguro, motivo y observaciones
        $cambioCentral = (int) $actual['id_paciente'] !== $datos['id_paciente']
            || (int) $actual['id_medico'] !== $datos['id_medico']
            || $actual['fecha_cita'] !== $datos['fecha_cita']
            || substr($actual['hora_inicio'], 0, 5) !== substr($datos['hora_inicio'], 0, 5)
            || substr($actual['hora_fin'], 0, 5) !== substr($datos['hora_fin'], 0, 5);
        $estadoActual = $this->citaModel->nombreEstado($id);
        if ($cambioCentral && $this->agendaBloqueada($id, $estadoActual)) {
            volverConError('La cita está "' . $estadoActual . '" o ya tiene triaje, consulta o comprobante: '
                . 'solo se pueden cambiar el seguro, el motivo y las observaciones.', 'cita-editar&id=' . $id);
        }

        // Solo se revisa lo que cambió, para poder editar el motivo u observaciones de citas antiguas:
        // - "ya pasó": si se reprogramó (cambió la fecha o la hora de inicio)
        // - horario del doctor: si cambió doctor, fecha u horas
        $reprogramada = $actual['fecha_cita'] !== $datos['fecha_cita']
            || substr($actual['hora_inicio'], 0, 5) !== substr($datos['hora_inicio'], 0, 5);
        $cambioAgenda = $reprogramada
            || (int) $actual['id_medico'] !== $datos['id_medico']
            || substr($actual['hora_fin'], 0, 5) !== substr($datos['hora_fin'], 0, 5);

        if ($reprogramada && $this->yaPaso($datos)) {
            volverConError(self::MENSAJE_PASADO, 'cita-editar&id=' . $id);
        }

        $error = $this->validarAgenda($datos, $id, $cambioAgenda);
        if ($error !== '') {
            volverConError($error, 'cita-editar&id=' . $id);
        }

        try {
            $this->citaModel->actualizar($id, $datos);
            auditar('editar', 'citas', $id, $datos);
            mensaje('Cita actualizada correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, [], 'No se pudo actualizar la cita.'), 'cita-editar&id=' . $id);
        }
        redirigir('citas');
    }

    // Cambio manual de estado: solo los permitidos en Cita::TRANSICIONES_MANUALES
    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);
        $cita = $id > 0 ? $this->citaModel->buscarPorId($id) : null;

        if (!$cita || $estado <= 0) {
            mensaje('Cita no encontrada.', 'error');
            redirigir('citas');
        }

        $actual = $this->citaModel->nombreEstado($id);
        $nuevo = $this->citaModel->nombreDeEstado($estado);
        $error = $this->validarCambioEstado($cita, $actual, $nuevo);
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('citas');
        }

        $this->citaModel->cambiarEstado($id, $estado);
        auditar('estado', 'citas', $id, ['de' => $actual, 'a' => $nuevo]);
        mensaje('La cita pasó de "' . $actual . '" a "' . $nuevo . '".');
        redirigir('citas');
    }

    // Devuelve el error del cambio de estado ('' si está permitido)
    private function validarCambioEstado(array $cita, string $actual, string $nuevo): string
    {
        if ($nuevo === '' || $nuevo === $actual) {
            return 'Elige un estado distinto al actual.';
        }
        // Estados que solo cambia el sistema
        $automaticos = [
            'En espera'   => 'usa "Registrar llegada"',
            'En atención' => 'se asigna desde Triaje o al guardar la consulta',
            'Atendida'    => 'se asigna al finalizar la consulta en Historia clínica',
        ];
        if (isset($automaticos[$nuevo])) {
            return "El estado \"$nuevo\" no se pone a mano: " . $automaticos[$nuevo] . '.';
        }
        if (!in_array($nuevo, Cita::TRANSICIONES_MANUALES[$actual] ?? [], true)) {
            return "Una cita \"$actual\" no puede pasar a \"$nuevo\".";
        }
        if (in_array($nuevo, Cita::ESTADOS_CERRADOS, true)) {
            $v = $this->citaModel->vinculos((int) $cita['id_cita']);
            if ($v['consulta']) {
                return "No se puede marcar \"$nuevo\": la cita ya tiene una consulta registrada.";
            }
            if ($v['comprobante']) {
                return "No se puede marcar \"$nuevo\": la cita tiene un comprobante emitido. Anúlalo primero en Facturación.";
            }
        }
        if ($nuevo === 'No asistió' && $cita['fecha_cita'] > date('Y-m-d')) {
            return 'No se puede marcar "No asistió" en una cita que aún no llega a su fecha.';
        }
        return '';
    }

    // La agenda (paciente, médico, fecha, horas) se bloquea cuando el paciente ya llegó,
    // la cita está cerrada o ya tiene triaje, consulta o comprobante
    private function agendaBloqueada(int $idCita, string $estado): bool
    {
        if (!in_array($estado, Cita::ESTADOS_EDITABLES, true)) {
            return true;
        }
        return in_array(true, $this->citaModel->vinculos($idCita), true);
    }

    // Marca que el paciente llegó: la cita pasa a "En espera" (solo citas de hoy)
    public function registrarLlegada(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $cita = $id > 0 ? $this->citaModel->buscarPorId($id) : null;
        $idEspera = $this->citaModel->idEstadoPorNombre('En espera');

        if (!$cita || $idEspera === 0) {
            mensaje('Cita no encontrada o falta el estado "En espera".', 'error');
        } elseif ($cita['fecha_cita'] !== date('Y-m-d')) {
            mensaje('Solo se registra la llegada de citas de hoy.', 'error');
        } elseif (in_array($this->citaModel->nombreEstado($id), Cita::ESTADOS_SIN_LLEGADA, true)) {
            mensaje('Esta cita ya no admite registrar llegada.', 'error');
        } else {
            $this->citaModel->cambiarEstado($id, $idEspera);
            auditar('estado', 'citas', $id, 'Llegada registrada: En espera');
            mensaje('Llegada registrada. El paciente está en espera.');
        }
        redirigir('citas');
    }

    // Calendario semanal de citas, con filtro por doctor
    public function calendario(): void
    {
        requerirRol($this->roles);
        $titulo = 'Calendario de citas';
        $idMedico = (int) ($_GET['medico'] ?? 0);

        // Semana de referencia: lunes de la fecha recibida (o de hoy)
        $ref = DateTime::createFromFormat('Y-m-d', $_GET['semana'] ?? '') ?: new DateTime();
        $lunes = (clone $ref)->modify('-' . ((int) $ref->format('N') - 1) . ' days');
        $dias = [];
        for ($i = 0; $i < 7; $i++) {
            $dias[] = (clone $lunes)->modify("+$i days")->format('Y-m-d');
        }

        $citas = $this->citaModel->listarRango($dias[0], $dias[6], $idMedico);
        $horarios = $idMedico > 0 ? $this->horarioModel->listarActivos($idMedico) : [];

        // Citas agrupadas por fecha y hora de inicio (fila del calendario)
        $porCelda = [];
        $horaMin = 8;
        $horaMax = 18;
        foreach ($citas as $c) {
            $hora = (int) substr($c['hora_inicio'], 0, 2);
            $porCelda[$c['fecha_cita']][$hora][] = $c;
            $horaMin = min($horaMin, $hora);
            $horaMax = max($horaMax, (int) ceil(strtotime('1970-01-01 ' . $c['hora_fin'] . ' UTC') / 3600));
        }

        // Horario del doctor por día de la semana (para sombrear las horas en que atiende)
        $atiende = [];
        foreach ($horarios as $h) {
            $atiende[(int) $h['dia_semana']][] = [substr($h['hora_inicio'], 0, 5), substr($h['hora_fin'], 0, 5)];
            $horaMin = min($horaMin, (int) substr($h['hora_inicio'], 0, 2));
            $horaMax = max($horaMax, (int) ceil(strtotime('1970-01-01 ' . $h['hora_fin'] . ' UTC') / 3600));
        }

        // Celdas sombreadas: [día 1-7][hora] => true si el doctor filtrado atiende en esa hora
        $sombra = [];
        foreach ($atiende as $dia => $bloques) {
            for ($hora = $horaMin; $hora < $horaMax; $hora++) {
                $desde = sprintf('%02d:00', $hora);
                $hasta = sprintf('%02d:00', $hora + 1);
                foreach ($bloques as [$ini, $fin]) {
                    if ($ini < $hasta && $fin > $desde) {
                        $sombra[$dia][$hora] = true;
                    }
                }
            }
        }

        $medicos = $this->medicoModel->listarActivos();
        $estados = $this->citaModel->listarEstados();
        $nombresDias = HorarioMedico::DIAS;
        $hoy = date('Y-m-d');

        // Enlaces de navegación conservando el filtro de doctor
        $urlSemana = fn(string $fecha) => url('cita-calendario', ['semana' => $fecha, 'medico' => $idMedico ?: null]);
        $urlAnterior = $urlSemana((clone $lunes)->modify('-7 days')->format('Y-m-d'));
        $urlSiguiente = $urlSemana((clone $lunes)->modify('+7 days')->format('Y-m-d'));
        $urlHoy = $urlSemana($hoy);
        require_once __DIR__ . '/../views/citas/calendario.php';
    }

    /**
     * Valida la agenda de una cita: que caiga dentro de un bloque de horario del doctor
     * (si $revisarHorario) y que no choque con otra cita. Devuelve el error o ''.
     */
    private function validarAgenda(array $d, int $excluirId = 0, bool $revisarHorario = true): string
    {
        $inicio = substr($d['hora_inicio'], 0, 5);
        $fin = substr($d['hora_fin'], 0, 5);

        if ($revisarHorario) {
            $dia = (int) date('N', strtotime($d['fecha_cita']));
            $bloques = $this->horarioModel->delDia($d['id_medico'], $dia);
            $nombreDia = strtolower(HorarioMedico::DIAS[$dia]);

            if (!$bloques) {
                return "El doctor no tiene horario de atención los $nombreDia.";
            }

            $dentro = false;
            $rangos = [];
            foreach ($bloques as $b) {
                $bInicio = substr($b['hora_inicio'], 0, 5);
                $bFin = substr($b['hora_fin'], 0, 5);
                $rangos[] = "$bInicio–$bFin";
                if ($inicio >= $bInicio && $fin <= $bFin) {
                    $dentro = true;
                }
            }
            if (!$dentro) {
                return "La cita está fuera del horario del doctor. Los $nombreDia atiende: " . implode(', ', $rangos) . '.';
            }
        }

        if ($this->citaModel->hayConflicto($d['id_medico'], $d['fecha_cita'], $d['hora_inicio'], $d['hora_fin'], $excluirId)) {
            return 'El doctor ya tiene otra cita que se cruza con ese horario.';
        }
        return '';
    }

    // Carga las listas de los selects del formulario y los horarios en JSON (para js/citas.js)
    private function cargarListas(&$pacientes, &$medicos, &$estados, &$seguros, &$horariosJson): void
    {
        $pacientes = $this->citaModel->listarPacientes();
        $medicos = $this->medicoModel->listarActivos();
        $estados = $this->citaModel->listarEstados();
        $seguros = $this->citaModel->listarSegurosPacientes();

        $horarios = [];
        foreach ($this->horarioModel->listarActivos() as $h) {
            $horarios[] = [
                'medico'      => (int) $h['id_medico'],
                'dia'         => (int) $h['dia_semana'],
                'inicio'      => substr($h['hora_inicio'], 0, 5),
                'fin'         => substr($h['hora_fin'], 0, 5),
                'duracion'    => (int) $h['duracion_cita_min'],
                'consultorio' => $h['consultorio'],
            ];
        }
        $horariosJson = json_encode($horarios, JSON_UNESCAPED_UNICODE);
    }

    // La especialidad se toma de la especialidad principal del doctor
    private function recogerDatos(): array
    {
        $idMedico = (int) ($_POST['id_medico'] ?? 0);
        $idPaciente = (int) ($_POST['id_paciente'] ?? 0);
        $idSeguro = (int) ($_POST['id_paciente_seguro'] ?? 0);

        // El seguro es opcional; si no es del paciente se ignora
        if ($idSeguro > 0 && !$this->citaModel->seguroDelPaciente($idSeguro, $idPaciente)) {
            $idSeguro = 0;
        }

        return [
            'id_paciente'        => $idPaciente,
            'id_paciente_seguro' => $idSeguro ?: null,
            'id_medico'          => $idMedico,
            'id_especialidad' => $idMedico > 0 ? $this->citaModel->especialidadPrincipal($idMedico) : 0,
            'id_estado_cita'  => (int) ($_POST['id_estado_cita'] ?? 1),
            'fecha_cita'      => trim($_POST['fecha_cita'] ?? ''),
            'hora_inicio'     => trim($_POST['hora_inicio'] ?? ''),
            'hora_fin'        => trim($_POST['hora_fin'] ?? ''),
            'motivo'          => trim($_POST['motivo'] ?? '') ?: null,
            'observaciones'   => trim($_POST['observaciones'] ?? '') ?: null
        ];
    }

    // Devuelve el primer error indicando el campo ('' si todo está bien)
    private function validar(array $d): string
    {
        if ($d['id_paciente'] <= 0) {
            return 'Selecciona el paciente.';
        }
        if ($d['id_medico'] <= 0) {
            return 'Selecciona el doctor.';
        }
        if ($d['id_especialidad'] <= 0) {
            return 'El doctor elegido no tiene especialidad principal asignada. Asígnala en Médicos.';
        }
        if ($d['id_estado_cita'] <= 0) {
            return 'Selecciona el estado de la cita.';
        }
        if ($d['fecha_cita'] === '') {
            return 'La fecha de la cita es obligatoria.';
        }
        $fecha = DateTime::createFromFormat('Y-m-d', $d['fecha_cita']);
        if (!$fecha || $fecha->format('Y-m-d') !== $d['fecha_cita']) {
            return 'La fecha de la cita no es válida.';
        }
        if ($d['hora_inicio'] === '') {
            return 'La hora de inicio es obligatoria.';
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $d['hora_inicio'])) {
            return 'La hora de inicio no es válida.';
        }
        if ($d['hora_fin'] === '') {
            return 'La hora de fin es obligatoria.';
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $d['hora_fin'])) {
            return 'La hora de fin no es válida.';
        }
        // Se comparan en formato HH:MM para que "09:00" y "09:00:00" sean iguales
        if (substr($d['hora_fin'], 0, 5) <= substr($d['hora_inicio'], 0, 5)) {
            return 'La hora de fin debe ser mayor que la hora de inicio.';
        }
        return '';
    }

    // Indica si la fecha + hora de inicio de la cita ya pasó (según ZONA_HORARIA)
    private function yaPaso(array $d): bool
    {
        return $d['fecha_cita'] . ' ' . substr($d['hora_inicio'], 0, 5) < date('Y-m-d H:i');
    }
}