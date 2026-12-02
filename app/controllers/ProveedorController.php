<?php
class ProveedorController extends Controller
{
    private Proveedor $proveedorModel;
    private array $roles = ['Administrador', 'Farmacéutico'];

    public function __construct(PDO $conexion)
    {
        $this->proveedorModel = new Proveedor($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Proveedores';
        ['filas' => $proveedores, 'paginacion' => $paginacion] = $this->proveedorModel->listar();
        require_once __DIR__ . '/../views/farmacia/proveedores/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo proveedor';
        $proveedor = null;
        require_once __DIR__ . '/../views/farmacia/proveedores/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia-proveedores');
        $datos = $this->recogerDatos();

        if (!$this->datosValidos($datos)) {
            mensaje('Revisa los datos (RUC de 11 dígitos y razón social obligatorios).', 'error');
            redirigir('farmacia-proveedor-crear');
        }

        try {
            $nuevoId = $this->proveedorModel->crear($datos);
            auditar('crear', 'farmacia/proveedores', $nuevoId, $datos);
            mensaje('Proveedor creado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Verifica que el RUC no esté repetido.', 'error');
        }
        redirigir('farmacia-proveedores');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $proveedor = $id > 0 ? $this->proveedorModel->buscarPorId($id) : null;

        if (!$proveedor) {
            mensaje('Proveedor no encontrado.', 'error');
            redirigir('farmacia-proveedores');
        }

        $titulo = 'Editar proveedor';
        require_once __DIR__ . '/../views/farmacia/proveedores/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia-proveedores');

        $id = (int) ($_POST['id_proveedor'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0 || !$this->datosValidos($datos)) {
            mensaje('Revisa los datos del proveedor.', 'error');
            redirigir('farmacia-proveedores');
        }

        try {
            $this->proveedorModel->actualizar($id, $datos);
            auditar('editar', 'farmacia/proveedores', $id, $datos);
            mensaje('Proveedor actualizado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Verifica que el RUC no esté repetido.', 'error');
        }
        redirigir('farmacia-proveedores');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->proveedorModel->cambiarEstado($id, $estado);
            auditar('estado', 'farmacia/proveedores', $id, ['estado' => $estado]);
        }
        redirigir('farmacia-proveedores');
    }

    private function recogerDatos(): array
    {
        return [
            'ruc'          => trim($_POST['ruc'] ?? ''),
            'razon_social' => trim($_POST['razon_social'] ?? ''),
            'contacto'     => trim($_POST['contacto'] ?? '') ?: null,
            'telefono'     => trim($_POST['telefono'] ?? '') ?: null,
            'email'        => trim($_POST['email'] ?? '') ?: null,
            'direccion'    => trim($_POST['direccion'] ?? '') ?: null,
            'estado'       => isset($_POST['estado']) ? 1 : 0
        ];
    }

    private function datosValidos(array $d): bool
    {
        return preg_match('/^\d{11}$/', $d['ruc']) === 1
            && $d['razon_social'] !== ''
            && ($d['email'] === null || filter_var($d['email'], FILTER_VALIDATE_EMAIL));
    }
}
