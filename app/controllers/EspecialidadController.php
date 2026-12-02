<?php
class EspecialidadController extends Controller
{
    private Especialidad $especialidadModel;
    private array $roles = ['Administrador', 'Recepción'];

    public function __construct(PDO $conexion)
    {
        $this->especialidadModel = new Especialidad($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Especialidades';
        $especialidades = $this->especialidadModel->listar();
        require_once __DIR__ . '/../views/especialidades/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nueva especialidad';
        $especialidad = null;
        require_once __DIR__ . '/../views/especialidades/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('especialidades');
        $datos = $this->recogerDatos();

        if ($datos['nombre'] === '') {
            volverConError('El nombre de la especialidad es obligatorio.', 'especialidad-crear');
        }

        try {
            $nuevoId = $this->especialidadModel->crear($datos);
            auditar('crear', 'especialidades', $nuevoId, $datos);
            mensaje('Especialidad creada correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo crear la especialidad.'), 'especialidad-crear');
        }
        redirigir('especialidades');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $especialidad = $id > 0 ? $this->especialidadModel->buscarPorId($id) : null;

        if (!$especialidad) {
            mensaje('Especialidad no encontrada.', 'error');
            redirigir('especialidades');
        }

        $titulo = 'Editar especialidad';
        require_once __DIR__ . '/../views/especialidades/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('especialidades');

        $id = (int) ($_POST['id_especialidad'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0) {
            mensaje('Especialidad no encontrada.', 'error');
            redirigir('especialidades');
        }
        if ($datos['nombre'] === '') {
            volverConError('El nombre de la especialidad es obligatorio.', 'especialidad-editar&id=' . $id);
        }

        try {
            $this->especialidadModel->actualizar($id, $datos);
            auditar('editar', 'especialidades', $id, $datos);
            mensaje('Especialidad actualizada correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo actualizar la especialidad.'), 'especialidad-editar&id=' . $id);
        }
        redirigir('especialidades');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->especialidadModel->cambiarEstado($id, $estado);
            auditar('estado', 'especialidades', $id, ['estado' => $estado]);
        }
        redirigir('especialidades');
    }

    // Índice único de la tabla => mensaje si se repite
    private array $duplicados = [
        'nombre' => 'Ya existe una especialidad con ese nombre.',
    ];

    private function recogerDatos(): array
    {
        return [
            'nombre'      => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? '') ?: null,
            'estado'      => isset($_POST['estado']) ? 1 : 0
        ];
    }
}