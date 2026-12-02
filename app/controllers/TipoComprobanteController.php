<?php
// Catálogo de tipos de comprobante (solo administrador)
class TipoComprobanteController extends Controller
{
    private TipoComprobante $tipoModel;
    private array $roles = ['Administrador'];

    public function __construct(PDO $conexion)
    {
        $this->tipoModel = new TipoComprobante($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Tipos de comprobante';
        ['filas' => $tipos, 'paginacion' => $paginacion] = $this->tipoModel->listar();
        require_once __DIR__ . '/../views/facturacion/tipos/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo tipo de comprobante';
        $tipo = null;
        require_once __DIR__ . '/../views/facturacion/tipos/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('facturacion-tipos');
        $datos = $this->recogerDatos();

        if (!$this->datosValidos($datos)) {
            mensaje('Revisa los datos: código SUNAT de 2 dígitos, nombre y prefijo de serie de 1 letra.', 'error');
            redirigir('facturacion-tipo-crear');
        }

        try {
            $nuevoId = $this->tipoModel->crear($datos);
            auditar('crear', 'facturacion/tipos', $nuevoId, $datos);
            mensaje('Tipo de comprobante creado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Verifica que el código y el nombre no estén repetidos.', 'error');
        }
        redirigir('facturacion-tipos');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $tipo = $id > 0 ? $this->tipoModel->buscarPorId($id) : null;

        if (!$tipo) {
            mensaje('Tipo de comprobante no encontrado.', 'error');
            redirigir('facturacion-tipos');
        }

        $titulo = 'Editar tipo de comprobante';
        require_once __DIR__ . '/../views/facturacion/tipos/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('facturacion-tipos');

        $id = (int) ($_POST['id_tipo_comprobante'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0 || !$this->datosValidos($datos)) {
            mensaje('Revisa los datos del tipo de comprobante.', 'error');
            redirigir('facturacion-tipos');
        }

        try {
            $this->tipoModel->actualizar($id, $datos);
            auditar('editar', 'facturacion/tipos', $id, $datos);
            mensaje('Tipo de comprobante actualizado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Verifica que el código y el nombre no estén repetidos.', 'error');
        }
        redirigir('facturacion-tipos');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->tipoModel->cambiarEstado($id, $estado);
            auditar('estado', 'facturacion/tipos', $id, ['estado' => $estado]);
        }
        redirigir('facturacion-tipos');
    }

    private function recogerDatos(): array
    {
        return [
            'codigo_sunat'  => trim($_POST['codigo_sunat'] ?? ''),
            'nombre'        => trim($_POST['nombre'] ?? ''),
            'serie_prefijo' => strtoupper(trim($_POST['serie_prefijo'] ?? '')),
            'estado'        => isset($_POST['estado']) ? 1 : 0
        ];
    }

    private function datosValidos(array $d): bool
    {
        return preg_match('/^\d{2}$/', $d['codigo_sunat']) === 1
            && $d['nombre'] !== ''
            && preg_match('/^[A-Z]$/', $d['serie_prefijo']) === 1;
    }
}
