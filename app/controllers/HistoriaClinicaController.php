<?php
// Búsqueda de historias y ficha de la historia (antecedentes y consultas)
class HistoriaClinicaController extends Controller
{
    private HistoriaClinica $historiaModel;
    private Consulta $consultaModel;
    private PacienteDetalle $pacienteModel;
    private array $rolesEdicion = ['Administrador', 'Médico'];
    private array $rolesLectura = ['Administrador', 'Médico', 'Enfermería'];

    public function __construct(PDO $conexion)
    {
        $this->historiaModel = new HistoriaClinica($conexion);
        $this->consultaModel = new Consulta($conexion);
        $this->pacienteModel = new PacienteDetalle($conexion);
    }

    public function pacientes(): void
    {
        requerirRol($this->rolesLectura);
        $titulo = 'Historias clínicas';
        $busqueda = trim($_GET['busqueda'] ?? '');
        ['filas' => $pacientes, 'paginacion' => $paginacion] = $this->historiaModel->buscarPacientes($busqueda);
        require_once __DIR__ . '/../views/historia/pacientes.php';
    }

    // Ficha de la historia; se crea al primer uso (solo quien puede editar)
    public function ver(): void
    {
        requerirRol($this->rolesLectura);
        $idPaciente = (int) ($_GET['paciente'] ?? 0);
        $paciente = $idPaciente > 0 ? $this->pacienteModel->obtenerPaciente($idPaciente) : null;

        if (!$paciente) {
            mensaje('Paciente no encontrado.', 'error');
            redirigir('historia-pacientes');
        }

        $soloLectura = !tieneRol($this->rolesEdicion);
        $historia = $soloLectura
            ? $this->historiaModel->buscarPorPaciente($idPaciente)
            : $this->historiaModel->obtenerOCrear($idPaciente);

        $titulo = 'Historia clínica';
        $campos = HistoriaClinica::CAMPOS;
        $consultas = $historia ? $this->consultaModel->listarPorHistoria((int) $historia['id_historia']) : [];
        require_once __DIR__ . '/../views/historia/ver.php';
    }

    public function guardarAntecedentes(): void
    {
        requerirRol($this->rolesEdicion);
        $this->soloPost('historia-pacientes');

        $idPaciente = (int) ($_POST['id_paciente'] ?? 0);
        $historia = $idPaciente > 0 ? $this->historiaModel->buscarPorPaciente($idPaciente) : null;
        if (!$historia) {
            mensaje('Historia clínica no encontrada.', 'error');
            redirigir('historia-pacientes');
        }

        $datos = [];
        foreach (array_keys(HistoriaClinica::CAMPOS) as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? '') ?: null;
        }

        try {
            $this->historiaModel->actualizarAntecedentes((int) $historia['id_historia'], $datos);
            auditar('editar', 'historia/historias', (int) $historia['id_historia'], $datos);
            mensaje('Antecedentes guardados.');
        } catch (PDOException $e) {
            mensaje('No se pudieron guardar los antecedentes.', 'error');
        }
        redirigir('historia-ver&paciente=' . $idPaciente);
    }
}
