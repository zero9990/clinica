<?php
// Mapa de camas (todos los roles del módulo) y CRUD de camas (administrador)
class CamaController extends Controller
{
    private Cama $camaModel;
    private Habitacion $habitacionModel;
    private array $rolesModulo = ['Administrador', 'Médico', 'Enfermería'];
    private array $rolesAdmin = ['Administrador'];

    public function __construct(PDO $conexion)
    {
        $this->camaModel = new Cama($conexion);
        $this->habitacionModel = new Habitacion($conexion);
    }

    // Mapa agrupado: área => habitación => camas
    public function mapa(): void
    {
        requerirRol($this->rolesModulo);
        $titulo = 'Mapa de camas';
        $estados = Cama::ESTADOS;
        $estadosManuales = Cama::ESTADOS_MANUALES;
        $estadosIngreso = Cama::ESTADOS_INGRESO;

        $areas = [];
        $conteo = array_fill_keys(array_keys($estados), 0);
        foreach ($this->camaModel->mapa() as $c) {
            $areas[$c['id_area']]['nombre'] = $c['area'];
            $areas[$c['id_area']]['piso'] = $c['piso'];
            $areas[$c['id_area']]['habitaciones'][$c['id_habitacion']]['numero'] = $c['habitacion'];
            $areas[$c['id_area']]['habitaciones'][$c['id_habitacion']]['tipo'] = $c['tipo'];
            $areas[$c['id_area']]['habitaciones'][$c['id_habitacion']]['camas'][] = $c;
            $conteo[$c['estado']]++;
        }
        require_once __DIR__ . '/../views/hospitalizacion/mapa.php';
    }

    // Cambio manual de estado desde el mapa (no aplica a camas ocupadas)
    public function cambiarEstado(): void
    {
        requerirRol($this->rolesModulo);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = $_POST['estado'] ?? '';

        if ($id <= 0 || !in_array($estado, Cama::ESTADOS_MANUALES, true)) {
            mensaje('Estado no válido.', 'error');
        } elseif ($this->camaModel->cambiarEstado($id, $estado)) {
            auditar('estado', 'hospitalizacion/camas', $id, ['estado' => $estado]);
            mensaje('Cama marcada como ' . Cama::ESTADOS[$estado][0] . '.');
        } else {
            mensaje('No se pudo cambiar: la cama está ocupada (usa el alta) o no existe.', 'error');
        }
        redirigir(($_POST['volver'] ?? '') === 'camas' ? 'hospitalizacion-camas' : 'hospitalizacion');
    }

    // ----- CRUD (administrador) -----

    public function index(): void
    {
        requerirRol($this->rolesAdmin);
        $titulo = 'Camas';
        $idHabitacion = (int) ($_GET['habitacion'] ?? 0);
        ['filas' => $camas, 'paginacion' => $paginacion] = $this->camaModel->listar($idHabitacion);
        $habitaciones = $this->habitacionModel->listarActivas();
        $estados = Cama::ESTADOS;
        require_once __DIR__ . '/../views/hospitalizacion/camas/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->rolesAdmin);
        $titulo = 'Nueva cama';
        $cama = null;
        $habitaciones = $this->habitacionModel->listarActivas();
        $estadosManuales = Cama::ESTADOS_MANUALES;
        require_once __DIR__ . '/../views/hospitalizacion/camas/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->rolesAdmin);
        $this->soloPost('hospitalizacion-camas');

        $datos = [
            'id_habitacion' => (int) ($_POST['id_habitacion'] ?? 0),
            'codigo'        => strtoupper(trim($_POST['codigo'] ?? '')),
            'estado'        => $_POST['estado'] ?? 'DISPONIBLE',
        ];

        $error = $this->validar($datos['id_habitacion'], $datos['codigo']);
        if ($error === '' && !in_array($datos['estado'], Cama::ESTADOS_MANUALES, true)) {
            $error = 'Estado inicial no válido.';
        }
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('hospitalizacion-cama-crear');
        }

        try {
            $nuevoId = $this->camaModel->crear($datos);
            auditar('crear', 'hospitalizacion/camas', $nuevoId, $datos);
            mensaje('Cama creada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Ese código ya existe en la habitación.', 'error');
        }
        redirigir('hospitalizacion-camas');
    }

    public function editar(): void
    {
        requerirRol($this->rolesAdmin);
        $id = (int) ($_GET['id'] ?? 0);
        $cama = $id > 0 ? $this->camaModel->buscarPorId($id) : null;

        if (!$cama) {
            mensaje('Cama no encontrada.', 'error');
            redirigir('hospitalizacion-camas');
        }
        if ($cama['estado'] === 'OCUPADA') {
            mensaje('No se puede editar una cama ocupada.', 'error');
            redirigir('hospitalizacion-camas');
        }

        $titulo = 'Editar cama';
        $habitaciones = $this->habitacionModel->listarActivas();
        $estadosManuales = Cama::ESTADOS_MANUALES;
        require_once __DIR__ . '/../views/hospitalizacion/camas/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->rolesAdmin);
        $this->soloPost('hospitalizacion-camas');

        $id = (int) ($_POST['id_cama'] ?? 0);
        $cama = $id > 0 ? $this->camaModel->buscarPorId($id) : null;
        $datos = [
            'id_habitacion' => (int) ($_POST['id_habitacion'] ?? 0),
            'codigo'        => strtoupper(trim($_POST['codigo'] ?? '')),
        ];

        // Si cambia de habitación, la nueva debe tener capacidad libre
        $cambiaHabitacion = $cama && (int) $cama['id_habitacion'] !== $datos['id_habitacion'];
        $error = $cama ? $this->validar($datos['id_habitacion'], $datos['codigo'], $cambiaHabitacion) : 'Cama no encontrada.';
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('hospitalizacion-camas');
        }

        try {
            if ($this->camaModel->actualizar($id, $datos)) {
                auditar('editar', 'hospitalizacion/camas', $id, $datos);
                mensaje('Cama actualizada correctamente.');
            } else {
                mensaje('No hubo cambios o la cama está ocupada.', 'error');
            }
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Ese código ya existe en la habitación.', 'error');
        }
        redirigir('hospitalizacion-camas');
    }

    public function eliminar(): void
    {
        requerirRol($this->rolesAdmin);
        $id = (int) ($_POST['id'] ?? 0);

        try {
            $this->camaModel->eliminar($id);
            auditar('eliminar', 'hospitalizacion/camas', $id);
            mensaje('Cama eliminada.');
        } catch (PDOException $e) {
            mensaje('No se puede eliminar: la cama tiene historial de ingresos. Ponla en mantenimiento.', 'error');
        }
        redirigir('hospitalizacion-camas');
    }

    // Valida habitación, código y (opcional) que haya capacidad libre
    private function validar(int $idHabitacion, string $codigo, bool $revisarCapacidad = true): string
    {
        $habitacion = $idHabitacion > 0 ? $this->habitacionModel->buscarPorId($idHabitacion) : null;

        if (!$habitacion || $codigo === '') {
            return 'Elige la habitación e ingresa el código de la cama.';
        }
        if ($revisarCapacidad && $this->habitacionModel->contarCamas($idHabitacion) >= (int) $habitacion['capacidad']) {
            return 'La habitación ya tiene todas sus camas (capacidad ' . $habitacion['capacidad'] . ').';
        }
        return '';
    }
}
