<?php
// Horarios de atención de los médicos
class HorarioController extends Controller
{
    private HorarioMedico $horarioModel;
    private Medico $medicoModel;
    private array $roles = ['Administrador', 'Recepción'];

    public function __construct(PDO $conexion)
    {
        $this->horarioModel = new HorarioMedico($conexion);
        $this->medicoModel = new Medico($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Horarios de médicos';
        $idMedico = (int) ($_GET['medico'] ?? 0);
        ['filas' => $horarios, 'paginacion' => $paginacion] = $this->horarioModel->listar($idMedico);
        $medicos = $this->medicoModel->listarActivos();
        $dias = HorarioMedico::DIAS;
        require_once __DIR__ . '/../views/horarios/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo horario';
        $horario = null;
        $medicos = $this->medicoModel->listarActivos();
        $dias = HorarioMedico::DIAS;
        require_once __DIR__ . '/../views/horarios/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('horarios');
        $datos = $this->recogerDatos();

        $error = $this->validar($datos);
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('horario-crear');
        }

        try {
            $nuevoId = $this->horarioModel->crear($datos);
            auditar('crear', 'horarios', $nuevoId, $datos);
            mensaje('Horario creado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear el horario.', 'error');
        }
        redirigir('horarios');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $horario = $id > 0 ? $this->horarioModel->buscarPorId($id) : null;

        if (!$horario) {
            mensaje('Horario no encontrado.', 'error');
            redirigir('horarios');
        }

        $titulo = 'Editar horario';
        $medicos = $this->medicoModel->listarActivos();
        $dias = HorarioMedico::DIAS;
        require_once __DIR__ . '/../views/horarios/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('horarios');

        $id = (int) ($_POST['id_horario'] ?? 0);
        $datos = $this->recogerDatos();

        $error = $id > 0 ? $this->validar($datos, $id) : 'Horario no encontrado.';
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir($id > 0 ? 'horario-editar&id=' . $id : 'horarios');
        }

        try {
            $this->horarioModel->actualizar($id, $datos);
            auditar('editar', 'horarios', $id, $datos);
            mensaje('Horario actualizado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar el horario.', 'error');
        }
        redirigir('horarios');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);
        $horario = $id > 0 ? $this->horarioModel->buscarPorId($id) : null;

        // Al reactivar, no debe chocar con otro bloque activo
        if ($horario && $estado === 1 && $this->horarioModel->haySolape(
            (int) $horario['id_medico'], (int) $horario['dia_semana'], $horario['hora_inicio'], $horario['hora_fin'], $id
        )) {
            mensaje('No se puede activar: se cruza con otro horario activo del mismo médico.', 'error');
        } elseif ($horario) {
            $this->horarioModel->cambiarEstado($id, $estado);
            auditar('estado', 'horarios', $id, ['estado' => $estado]);
        }
        redirigir('horarios');
    }

    private function recogerDatos(): array
    {
        return [
            'id_medico'         => (int) ($_POST['id_medico'] ?? 0),
            'dia_semana'        => (int) ($_POST['dia_semana'] ?? 0),
            'hora_inicio'       => trim($_POST['hora_inicio'] ?? ''),
            'hora_fin'          => trim($_POST['hora_fin'] ?? ''),
            'duracion_cita_min' => (int) ($_POST['duracion_cita_min'] ?? 20),
            'consultorio'       => trim($_POST['consultorio'] ?? '') ?: null,
            'estado'            => isset($_POST['estado']) ? 1 : 0
        ];
    }

    // Devuelve el primer error ('' si todo está bien)
    private function validar(array $d, int $excluirId = 0): string
    {
        if ($d['id_medico'] <= 0 || !isset(HorarioMedico::DIAS[$d['dia_semana']])) {
            return 'Elige el médico y el día.';
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $d['hora_inicio']) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $d['hora_fin'])
            || $d['hora_fin'] <= $d['hora_inicio']) {
            return 'La hora de fin debe ser mayor que la de inicio.';
        }
        $minutosBloque = (strtotime($d['hora_fin']) - strtotime($d['hora_inicio'])) / 60;
        if ($d['duracion_cita_min'] < 5 || $d['duracion_cita_min'] > $minutosBloque) {
            return 'La duración de la cita debe ser de al menos 5 minutos y caber en el bloque (' . (int) $minutosBloque . ' min).';
        }
        if ($d['estado'] && $this->horarioModel->haySolape($d['id_medico'], $d['dia_semana'], $d['hora_inicio'], $d['hora_fin'], $excluirId)) {
            return 'Este bloque se cruza con otro horario activo del mismo médico ese día.';
        }
        return '';
    }
}
