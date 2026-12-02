<?php
// Atención médica: lista de pacientes, consulta, triaje y diagnósticos
class ConsultaController extends Controller
{
    private Consulta $consultaModel;
    private HistoriaClinica $historiaModel;
    private Diagnostico $diagnosticoModel;
    private Receta $recetaModel;
    private Medicamento $medicamentoModel;
    private Triaje $triajeModel;
    private Cita $citaModel;
    private array $rolesEdicion = ['Administrador', 'Médico'];
    private array $rolesLectura = ['Administrador', 'Médico', 'Enfermería'];

    // Estados de cita en los que ya no se registra consulta
    private array $estadosCerrados = Cita::ESTADOS_CERRADOS;

    public function __construct(PDO $conexion)
    {
        $this->consultaModel = new Consulta($conexion);
        $this->historiaModel = new HistoriaClinica($conexion);
        $this->diagnosticoModel = new Diagnostico($conexion);
        $this->recetaModel = new Receta($conexion);
        $this->medicamentoModel = new Medicamento($conexion);
        $this->triajeModel = new Triaje($conexion);
        $this->citaModel = new Cita($conexion);
    }

    // Pacientes del día; el médico solo ve sus propias citas
    public function index(): void
    {
        requerirRol($this->rolesLectura);
        $titulo = 'Atención médica';
        $fecha = trim($_GET['fecha'] ?? '') ?: date('Y-m-d');

        $idMedico = tieneRol(['Médico']) ? $this->consultaModel->idMedicoDeUsuario($this->idUsuario()) : 0;
        ['filas' => $citas, 'paginacion' => $paginacion] = $this->consultaModel->citasPorAtender($fecha, $idMedico);
        $prioridades = TriajeController::PRIORIDADES;
        require_once __DIR__ . '/../views/historia/index.php';
    }

    // Pantalla de la consulta de una cita
    public function atender(): void
    {
        requerirRol($this->rolesLectura);
        $idCita = (int) ($_GET['cita'] ?? 0);
        $cita = $idCita > 0 ? $this->consultaModel->datosCita($idCita) : null;

        if (!$cita) {
            mensaje('Cita no encontrada.', 'error');
            redirigir('historia');
        }

        $soloLectura = !$this->puedeEditar((int) $cita['id_medico']);
        $consulta = $this->consultaModel->buscarPorCita($idCita);
        // Solo lectura: abrir la pantalla no crea nada (la historia se crea al guardar la consulta)
        $historia = $this->historiaModel->buscarPorPaciente((int) $cita['id_paciente']);

        // Ciclo de vida: la consulta se inicia solo con el paciente en la clínica, y no se toca si la cita está cerrada
        $avisoConsulta = $this->bloqueoConsulta($cita, (bool) $consulta);
        if ($avisoConsulta !== '') {
            $soloLectura = true;
        }

        $titulo = 'Consulta médica';
        $triaje = $this->triajeModel->buscarPorCita($idCita);
        $prioridades = TriajeController::PRIORIDADES;
        $campos = Consulta::CAMPOS;
        $tiposDiagnostico = Consulta::TIPOS_DIAGNOSTICO;
        $diagnosticos = $consulta ? $this->consultaModel->listarDiagnosticos((int) $consulta['id_consulta']) : [];
        $recetas = $consulta ? $this->recetaModel->listarPorConsulta((int) $consulta['id_consulta']) : [];
        $medicamentos = $this->medicamentoModel->listarActivos();

        // Consultas anteriores del paciente (sin la actual)
        $anteriores = $historia ? $this->consultaModel->listarPorHistoria((int) $historia['id_historia']) : [];
        $anteriores = array_filter($anteriores, fn($c) => (int) $c['id_cita'] !== $idCita);
        require_once __DIR__ . '/../views/historia/consulta.php';
    }

    public function guardar(): void
    {
        requerirRol($this->rolesEdicion);
        $this->soloPost('historia');

        $idCita = (int) ($_POST['id_cita'] ?? 0);
        $cita = $idCita > 0 ? $this->consultaModel->datosCita($idCita) : null;

        if (!$cita || !$this->puedeEditar((int) $cita['id_medico'])) {
            mensaje('Cita no encontrada o no es tu paciente.', 'error');
            redirigir('historia');
        }
        $bloqueo = $this->bloqueoConsulta($cita, (bool) $this->consultaModel->buscarPorCita($idCita));
        if ($bloqueo !== '') {
            mensaje($bloqueo, 'error');
            redirigir('historia-consulta&cita=' . $idCita);
        }

        $datos = [
            'motivo_consulta' => trim($_POST['motivo_consulta'] ?? ''),
            'proxima_cita'    => trim($_POST['proxima_cita'] ?? '') ?: null,
        ];
        foreach (array_keys(Consulta::CAMPOS) as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? '') ?: null;
        }

        if ($datos['motivo_consulta'] === '') {
            mensaje('El motivo de consulta es obligatorio.', 'error');
            redirigir('historia-consulta&cita=' . $idCita);
        }
        if ($datos['proxima_cita'] !== null && $datos['proxima_cita'] <= $cita['fecha_cita']) {
            mensaje('La próxima cita debe ser posterior a la fecha de esta consulta.', 'error');
            redirigir('historia-consulta&cita=' . $idCita);
        }

        try {
            $consulta = $this->consultaModel->buscarPorCita($idCita);
            if ($consulta) {
                $this->consultaModel->actualizar((int) $consulta['id_consulta'], $datos);
                auditar('editar', 'historia/consultas', (int) $consulta['id_consulta'], $datos);
            } else {
                $historia = $this->historiaModel->obtenerOCrear((int) $cita['id_paciente']);
                $datos += [
                    'id_historia' => $historia['id_historia'],
                    'id_cita'     => $idCita,
                    'id_medico'   => $cita['id_medico'],
                ];
                $idConsulta = $this->consultaModel->crear($datos);
                auditar('crear', 'historia/consultas', $idConsulta, $datos);
            }

            $this->actualizarEstadoCita($idCita, !empty($_POST['finalizar']));
            mensaje('Consulta guardada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo guardar la consulta.', 'error');
        }
        redirigir('historia-consulta&cita=' . $idCita);
    }

    // ----- Diagnósticos de la consulta -----

    public function agregarDiagnostico(): void
    {
        requerirRol($this->rolesEdicion);
        $this->soloPost('historia');
        $consulta = $this->consultaEditable((int) ($_POST['id_consulta'] ?? 0));

        $datos = [
            'id_consulta'    => (int) $consulta['id_consulta'],
            'id_diagnostico' => (int) ($_POST['id_diagnostico'] ?? 0),
            'tipo'           => $_POST['tipo'] ?? '',
            'es_principal'   => isset($_POST['es_principal']) ? 1 : 0,
            'observacion'    => trim($_POST['observacion'] ?? '') ?: null,
        ];

        $diagnostico = $datos['id_diagnostico'] > 0 ? $this->diagnosticoModel->buscarPorId($datos['id_diagnostico']) : null;
        if (!$diagnostico || !$diagnostico['estado'] || !in_array($datos['tipo'], Consulta::TIPOS_DIAGNOSTICO, true)) {
            mensaje('Busca y elige un diagnóstico CIE-10 y su tipo.', 'error');
        } else {
            try {
                $this->consultaModel->agregarDiagnostico($datos);
                auditar('crear', 'historia/consulta_diagnostico', $datos['id_consulta'],
                    $datos + ['codigo_cie10' => $diagnostico['codigo_cie10']]);
                mensaje('Diagnóstico agregado.');
            } catch (PDOException $e) {
                mensaje('No se pudo agregar el diagnóstico.', 'error');
            }
        }
        redirigir('historia-consulta&cita=' . $consulta['id_cita'] . '#diagnosticos');
    }

    public function quitarDiagnostico(): void
    {
        requerirRol($this->rolesEdicion);
        $consulta = $this->consultaEditable((int) ($_POST['consulta'] ?? 0));
        $idDiagnostico = (int) ($_POST['diagnostico'] ?? 0);

        if ($idDiagnostico > 0) {
            $this->consultaModel->quitarDiagnostico((int) $consulta['id_consulta'], $idDiagnostico);
            auditar('eliminar', 'historia/consulta_diagnostico', (int) $consulta['id_consulta'], ['id_diagnostico' => $idDiagnostico]);
            mensaje('Diagnóstico quitado.');
        }
        redirigir('historia-consulta&cita=' . $consulta['id_cita'] . '#diagnosticos');
    }

    // Búsqueda CIE-10 para el autocompletado (responde JSON)
    public function buscarCie10(): void
    {
        requerirRol($this->rolesLectura);
        responderJson($this->diagnosticoModel->buscarParaAutocompletar(trim($_GET['q'] ?? '')));
    }

    // ----- Apoyo -----

    // Al guardar: "En espera" pasa a "En atención"; si se finaliza, a "Atendida"
    private function actualizarEstadoCita(int $idCita, bool $finalizar): void
    {
        $nombre = $finalizar ? 'Atendida' : 'En atención';
        $actual = $this->citaModel->nombreEstado($idCita);

        if (!$finalizar && $actual !== 'En espera') {
            return;
        }
        $idEstado = $this->citaModel->idEstadoPorNombre($nombre);
        if ($idEstado > 0) {
            $this->citaModel->cambiarEstado($idCita, $idEstado);
            auditar('estado', 'citas', $idCita, 'Consulta: ' . $nombre);
        }
    }

    // Devuelve la consulta si existe, el usuario puede editarla y la cita no está cerrada; si no, redirige
    private function consultaEditable(int $idConsulta): array
    {
        $consulta = $idConsulta > 0 ? $this->consultaModel->buscarPorId($idConsulta) : null;
        if (!$consulta || !$this->puedeEditar((int) $consulta['id_medico'])) {
            mensaje('Consulta no encontrada o no es tu paciente.', 'error');
            redirigir('historia');
        }
        $estado = $consulta['id_cita'] ? $this->citaModel->nombreEstado((int) $consulta['id_cita']) : '';
        if (in_array($estado, $this->estadosCerrados, true)) {
            mensaje('La cita está "' . $estado . '": la consulta ya no se puede modificar.', 'error');
            redirigir('historia-consulta&cita=' . $consulta['id_cita']);
        }
        return $consulta;
    }

    /**
     * Ciclo de vida: una consulta nueva exige al paciente en la clínica ("En espera" o "En atención");
     * una existente se puede completar después (incluso "Atendida"), salvo si la cita está cerrada.
     * Devuelve el motivo del bloqueo o ''.
     */
    private function bloqueoConsulta(array $cita, bool $existeConsulta): string
    {
        if (in_array($cita['estado'], $this->estadosCerrados, true)) {
            return 'La cita está "' . $cita['estado'] . '": no se puede registrar ni modificar la consulta.';
        }
        if (!$existeConsulta && !in_array($cita['estado'], Cita::ESTADOS_EN_CLINICA, true)) {
            return 'La cita está "' . $cita['estado'] . '". Para atenderla, primero registra la llegada del paciente en Citas.';
        }
        return '';
    }

    private function puedeEditar(int $idMedico): bool
    {
        return tieneRol($this->rolesEdicion)
            && $this->consultaModel->puedeEditar($idMedico, $this->idUsuario(), $_SESSION['usuario']['rol']);
    }

    private function idUsuario(): int
    {
        return (int) $_SESSION['usuario']['id_usuario'];
    }
}
