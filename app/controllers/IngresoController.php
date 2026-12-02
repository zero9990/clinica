<?php
// Ingresos y altas de hospitalización
class IngresoController extends Controller
{
    private Ingreso $ingresoModel;
    private Cama $camaModel;
    private Medico $medicoModel;
    private Cita $citaModel;
    private Diagnostico $diagnosticoModel;
    private array $roles = ['Administrador', 'Médico', 'Enfermería'];

    public function __construct(PDO $conexion)
    {
        $this->ingresoModel = new Ingreso($conexion);
        $this->camaModel = new Cama($conexion);
        $this->medicoModel = new Medico($conexion);
        $this->citaModel = new Cita($conexion);
        $this->diagnosticoModel = new Diagnostico($conexion);
    }

    // Internados (por defecto) o histórico de altas
    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Pacientes hospitalizados';
        $estado = in_array($_GET['estado'] ?? 'INTERNADO', ['INTERNADO', 'ALTA', ''], true) ? ($_GET['estado'] ?? 'INTERNADO') : 'INTERNADO';
        $busqueda = trim($_GET['busqueda'] ?? '');
        ['filas' => $ingresos, 'paginacion' => $paginacion] = $this->ingresoModel->listar($estado, $busqueda);
        require_once __DIR__ . '/../views/hospitalizacion/ingresos/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Ingreso hospitalario';
        $idCama = (int) ($_GET['cama'] ?? 0);
        $camas = $this->camaModel->listarParaIngreso();
        $pacientes = $this->citaModel->listarPacientes();
        $medicos = $this->medicoModel->listarActivos();
        require_once __DIR__ . '/../views/hospitalizacion/ingresos/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('hospitalizacion');

        $datos = [
            'id_paciente'            => (int) ($_POST['id_paciente'] ?? 0),
            'id_cama'                => (int) ($_POST['id_cama'] ?? 0),
            'id_medico'              => (int) ($_POST['id_medico'] ?? 0),
            'id_diagnostico_ingreso' => (int) ($_POST['id_diagnostico_ingreso'] ?? 0) ?: null,
            'id_usuario_registro'    => (int) $_SESSION['usuario']['id_usuario'],
            'fecha_ingreso'          => $this->fechaHora($_POST['fecha_ingreso'] ?? ''),
            'motivo_ingreso'         => trim($_POST['motivo_ingreso'] ?? ''),
            'observaciones'          => trim($_POST['observaciones'] ?? '') ?: null,
        ];

        $error = '';
        if ($datos['id_paciente'] <= 0 || $datos['id_cama'] <= 0 || $datos['id_medico'] <= 0 || $datos['motivo_ingreso'] === '') {
            $error = 'Completa paciente, cama, médico tratante y motivo de ingreso.';
        } elseif ($datos['fecha_ingreso'] === null || $datos['fecha_ingreso'] > date('Y-m-d H:i:s')) {
            $error = 'La fecha de ingreso no es válida o está en el futuro.';
        } elseif ($datos['id_diagnostico_ingreso'] && !$this->diagnosticoModel->buscarPorId($datos['id_diagnostico_ingreso'])) {
            $error = 'El diagnóstico elegido no existe.';
        }
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('hospitalizacion-ingreso-crear&cama=' . $datos['id_cama']);
        }

        // Cama libre y paciente no internado se validan dentro de la transacción
        try {
            $idIngreso = $this->ingresoModel->ingresar($datos);
            auditar('crear', 'hospitalizacion/ingresos', $idIngreso, $datos);
            mensaje('Paciente ingresado. La cama quedó ocupada.');
            redirigir('hospitalizacion');
        } catch (PDOException $e) {
            // Va primero: PDOException también es RuntimeException
            mensaje('No se pudo registrar el ingreso.', 'error');
        } catch (RuntimeException $e) {
            mensaje($e->getMessage(), 'error');
        }
        redirigir('hospitalizacion-ingreso-crear');
    }

    // Formulario de alta
    public function alta(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $ingreso = $id > 0 ? $this->ingresoModel->buscarPorId($id) : null;

        if (!$ingreso || $ingreso['estado'] !== 'INTERNADO') {
            mensaje('El ingreso no existe o el paciente ya fue dado de alta.', 'error');
            redirigir('hospitalizacion-ingresos');
        }

        $titulo = 'Alta del paciente';
        $tiposAlta = Ingreso::TIPOS_ALTA;
        require_once __DIR__ . '/../views/hospitalizacion/ingresos/alta.php';
    }

    public function darAlta(): void
    {
        requerirRol($this->roles);
        $this->soloPost('hospitalizacion');

        $id = (int) ($_POST['id_ingreso'] ?? 0);
        $datos = [
            'fecha_alta'    => $this->fechaHora($_POST['fecha_alta'] ?? ''),
            'tipo_alta'     => $_POST['tipo_alta'] ?? '',
            'observaciones' => trim($_POST['observaciones'] ?? '') ?: null,
        ];

        if ($id <= 0 || !in_array($datos['tipo_alta'], Ingreso::TIPOS_ALTA, true)) {
            mensaje('Elige el tipo de alta.', 'error');
            redirigir('hospitalizacion-alta&id=' . $id);
        }
        if ($datos['fecha_alta'] === null || $datos['fecha_alta'] > date('Y-m-d H:i:s')) {
            mensaje('La fecha de alta no es válida o está en el futuro.', 'error');
            redirigir('hospitalizacion-alta&id=' . $id);
        }

        // La comparación con la fecha de ingreso se hace dentro de la transacción
        try {
            $this->ingresoModel->darAlta($id, $datos);
            auditar('estado', 'hospitalizacion/ingresos', $id, ['estado' => 'ALTA'] + $datos);
            mensaje('Alta registrada. La cama pasó a ' . strtolower(Ingreso::ESTADO_CAMA_ALTA) . '.');
            redirigir('hospitalizacion');
        } catch (PDOException $e) {
            mensaje('No se pudo registrar el alta.', 'error');
        } catch (RuntimeException $e) {
            mensaje($e->getMessage(), 'error');
        }
        redirigir('hospitalizacion-alta&id=' . $id);
    }

    // Búsqueda CIE-10 para el autocompletado del ingreso (responde JSON)
    public function buscarCie10(): void
    {
        requerirRol($this->roles);
        responderJson($this->diagnosticoModel->buscarParaAutocompletar(trim($_GET['q'] ?? '')));
    }

    // Convierte "2026-11-24T10:30" (datetime-local) a "2026-11-24 10:30:00"; null si no es válida
    private function fechaHora(string $valor): ?string
    {
        $fecha = DateTime::createFromFormat('Y-m-d\TH:i', trim($valor));
        return $fecha ? $fecha->format('Y-m-d H:i:00') : null;
    }
}
