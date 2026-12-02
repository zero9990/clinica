<?php
// Habitaciones (solo administrador)
class HabitacionController extends Controller
{
    private Habitacion $habitacionModel;
    private AreaHospitalizacion $areaModel;
    private array $roles = ['Administrador'];

    public function __construct(PDO $conexion)
    {
        $this->habitacionModel = new Habitacion($conexion);
        $this->areaModel = new AreaHospitalizacion($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Habitaciones';
        $idArea = (int) ($_GET['area'] ?? 0);
        ['filas' => $habitaciones, 'paginacion' => $paginacion] = $this->habitacionModel->listar($idArea);
        $areas = $this->areaModel->listarActivas();
        require_once __DIR__ . '/../views/hospitalizacion/habitaciones/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nueva habitación';
        $habitacion = null;
        $areas = $this->areaModel->listarActivas();
        $tipos = Habitacion::TIPOS;
        require_once __DIR__ . '/../views/hospitalizacion/habitaciones/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('hospitalizacion-habitaciones');
        $datos = $this->recogerDatos();

        if (!$this->datosValidos($datos)) {
            mensaje('Revisa los datos: área, número, tipo, capacidad (1 a 20) y tarifa no negativa.', 'error');
            redirigir('hospitalizacion-habitacion-crear');
        }

        try {
            $nuevoId = $this->habitacionModel->crear($datos);
            auditar('crear', 'hospitalizacion/habitaciones', $nuevoId, $datos);
            mensaje('Habitación creada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Ese número ya existe en el área.', 'error');
        }
        redirigir('hospitalizacion-habitaciones');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $habitacion = $id > 0 ? $this->habitacionModel->buscarPorId($id) : null;

        if (!$habitacion) {
            mensaje('Habitación no encontrada.', 'error');
            redirigir('hospitalizacion-habitaciones');
        }

        $titulo = 'Editar habitación';
        $areas = $this->areaModel->listarActivas();
        $tipos = Habitacion::TIPOS;
        require_once __DIR__ . '/../views/hospitalizacion/habitaciones/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('hospitalizacion-habitaciones');

        $id = (int) ($_POST['id_habitacion'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0 || !$this->datosValidos($datos)) {
            mensaje('Revisa los datos de la habitación.', 'error');
            redirigir('hospitalizacion-habitaciones');
        }

        // La capacidad no puede quedar por debajo de las camas ya registradas
        $camas = $this->habitacionModel->contarCamas($id);
        if ($datos['capacidad'] < $camas) {
            mensaje("La habitación ya tiene $camas camas; la capacidad no puede ser menor.", 'error');
            redirigir('hospitalizacion-habitacion-editar&id=' . $id);
        }

        try {
            $this->habitacionModel->actualizar($id, $datos);
            auditar('editar', 'hospitalizacion/habitaciones', $id, $datos);
            mensaje('Habitación actualizada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Ese número ya existe en el área.', 'error');
        }
        redirigir('hospitalizacion-habitaciones');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->habitacionModel->cambiarEstado($id, $estado);
            auditar('estado', 'hospitalizacion/habitaciones', $id, ['estado' => $estado]);
        }
        redirigir('hospitalizacion-habitaciones');
    }

    private function recogerDatos(): array
    {
        return [
            'id_area'    => (int) ($_POST['id_area'] ?? 0),
            'numero'     => trim($_POST['numero'] ?? ''),
            'tipo'       => $_POST['tipo'] ?? '',
            'capacidad'  => (int) ($_POST['capacidad'] ?? 1),
            'tarifa_dia' => (float) ($_POST['tarifa_dia'] ?? 0),
            'estado'     => isset($_POST['estado']) ? 1 : 0
        ];
    }

    private function datosValidos(array $d): bool
    {
        return $d['id_area'] > 0
            && $d['numero'] !== ''
            && in_array($d['tipo'], Habitacion::TIPOS, true)
            && $d['capacidad'] >= 1 && $d['capacidad'] <= 20
            && $d['tarifa_dia'] >= 0;
    }
}
