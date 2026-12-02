<?php
// Áreas de hospitalización (solo administrador)
class AreaHospitalizacionController extends Controller
{
    private AreaHospitalizacion $areaModel;
    private array $roles = ['Administrador'];

    public function __construct(PDO $conexion)
    {
        $this->areaModel = new AreaHospitalizacion($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Áreas de hospitalización';
        ['filas' => $areas, 'paginacion' => $paginacion] = $this->areaModel->listar();
        require_once __DIR__ . '/../views/hospitalizacion/areas/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nueva área';
        $area = null;
        require_once __DIR__ . '/../views/hospitalizacion/areas/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('hospitalizacion-areas');
        $datos = $this->recogerDatos();

        if ($datos['nombre'] === '') {
            mensaje('El nombre es obligatorio.', 'error');
            redirigir('hospitalizacion-area-crear');
        }

        try {
            $nuevoId = $this->areaModel->crear($datos);
            auditar('crear', 'hospitalizacion/areas', $nuevoId, $datos);
            mensaje('Área creada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Verifica que el nombre no esté repetido.', 'error');
        }
        redirigir('hospitalizacion-areas');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $area = $id > 0 ? $this->areaModel->buscarPorId($id) : null;

        if (!$area) {
            mensaje('Área no encontrada.', 'error');
            redirigir('hospitalizacion-areas');
        }

        $titulo = 'Editar área';
        require_once __DIR__ . '/../views/hospitalizacion/areas/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('hospitalizacion-areas');

        $id = (int) ($_POST['id_area'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0 || $datos['nombre'] === '') {
            mensaje('Revisa los datos del área.', 'error');
            redirigir('hospitalizacion-areas');
        }

        try {
            $this->areaModel->actualizar($id, $datos);
            auditar('editar', 'hospitalizacion/areas', $id, $datos);
            mensaje('Área actualizada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Verifica que el nombre no esté repetido.', 'error');
        }
        redirigir('hospitalizacion-areas');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->areaModel->cambiarEstado($id, $estado);
            auditar('estado', 'hospitalizacion/areas', $id, ['estado' => $estado]);
        }
        redirigir('hospitalizacion-areas');
    }

    private function recogerDatos(): array
    {
        $piso = trim($_POST['piso'] ?? '');
        return [
            'nombre'      => trim($_POST['nombre'] ?? ''),
            'piso'        => $piso === '' ? null : (int) $piso,
            'descripcion' => trim($_POST['descripcion'] ?? '') ?: null,
            'estado'      => isset($_POST['estado']) ? 1 : 0
        ];
    }
}
