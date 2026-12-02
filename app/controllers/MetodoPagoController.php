<?php
// Catálogo de métodos de pago (solo administrador)
class MetodoPagoController extends Controller
{
    private MetodoPago $metodoModel;
    private array $roles = ['Administrador'];

    public function __construct(PDO $conexion)
    {
        $this->metodoModel = new MetodoPago($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Métodos de pago';
        ['filas' => $metodos, 'paginacion' => $paginacion] = $this->metodoModel->listar();
        require_once __DIR__ . '/../views/facturacion/metodos/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo método de pago';
        $metodo = null;
        require_once __DIR__ . '/../views/facturacion/metodos/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('facturacion-metodos');
        $datos = $this->recogerDatos();

        if ($datos['nombre'] === '') {
            mensaje('El nombre es obligatorio.', 'error');
            redirigir('facturacion-metodo-crear');
        }

        try {
            $nuevoId = $this->metodoModel->crear($datos);
            auditar('crear', 'facturacion/metodos', $nuevoId, $datos);
            mensaje('Método de pago creado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Verifica que el nombre no esté repetido.', 'error');
        }
        redirigir('facturacion-metodos');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $metodo = $id > 0 ? $this->metodoModel->buscarPorId($id) : null;

        if (!$metodo) {
            mensaje('Método de pago no encontrado.', 'error');
            redirigir('facturacion-metodos');
        }

        $titulo = 'Editar método de pago';
        require_once __DIR__ . '/../views/facturacion/metodos/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('facturacion-metodos');

        $id = (int) ($_POST['id_metodo_pago'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0 || $datos['nombre'] === '') {
            mensaje('Revisa los datos del método de pago.', 'error');
            redirigir('facturacion-metodos');
        }

        try {
            $this->metodoModel->actualizar($id, $datos);
            auditar('editar', 'facturacion/metodos', $id, $datos);
            mensaje('Método de pago actualizado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Verifica que el nombre no esté repetido.', 'error');
        }
        redirigir('facturacion-metodos');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->metodoModel->cambiarEstado($id, $estado);
            auditar('estado', 'facturacion/metodos', $id, ['estado' => $estado]);
        }
        redirigir('facturacion-metodos');
    }

    private function recogerDatos(): array
    {
        return [
            'nombre'              => trim($_POST['nombre'] ?? ''),
            'requiere_referencia' => isset($_POST['requiere_referencia']) ? 1 : 0,
            'estado'              => isset($_POST['estado']) ? 1 : 0
        ];
    }
}
