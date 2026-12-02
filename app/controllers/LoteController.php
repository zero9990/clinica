<?php
class LoteController extends Controller
{
    private Lote $loteModel;
    private Medicamento $medicamentoModel;
    private Proveedor $proveedorModel;
    private array $roles = ['Administrador', 'Farmacéutico'];

    public function __construct(PDO $conexion)
    {
        $this->loteModel = new Lote($conexion);
        $this->medicamentoModel = new Medicamento($conexion);
        $this->proveedorModel = new Proveedor($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Lotes';
        $idMedicamento = (int) ($_GET['medicamento'] ?? 0);

        $this->loteModel->actualizarEstados();
        ['filas' => $lotes, 'paginacion' => $paginacion] = $this->loteModel->listar($idMedicamento);
        $medicamentos = $this->medicamentoModel->listarActivos();
        $diasAlerta = Lote::DIAS_ALERTA;
        require_once __DIR__ . '/../views/farmacia/lotes/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo lote';
        $lote = null;
        $this->cargarListas($medicamentos, $proveedores);
        require_once __DIR__ . '/../views/farmacia/lotes/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia-lotes');
        $datos = $this->recogerDatos();
        $datos['id_medicamento'] = (int) ($_POST['id_medicamento'] ?? 0);
        $datos['cantidad_inicial'] = (int) ($_POST['cantidad_inicial'] ?? 0);
        unset($datos['stock_actual']);

        $error = $this->validar($datos);
        if ($datos['id_medicamento'] <= 0) {
            $error = 'Selecciona el medicamento.';
        } elseif ($datos['cantidad_inicial'] <= 0) {
            $error = 'La cantidad inicial debe ser mayor que cero.';
        } elseif ($datos['fecha_vencimiento'] <= date('Y-m-d')) {
            $error = 'No se puede registrar un lote ya vencido.';
        }
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('farmacia-lote-crear');
        }

        try {
            $nuevoId = $this->loteModel->crear($datos);
            auditar('crear', 'farmacia/lotes', $nuevoId, $datos);
            mensaje('Lote registrado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo registrar. Ese número de lote ya existe para el medicamento.', 'error');
        }
        redirigir('farmacia-lotes');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $lote = $id > 0 ? $this->loteModel->buscarPorId($id) : null;

        if (!$lote) {
            mensaje('Lote no encontrado.', 'error');
            redirigir('farmacia-lotes');
        }

        $titulo = 'Editar lote';
        $this->cargarListas($medicamentos, $proveedores);
        require_once __DIR__ . '/../views/farmacia/lotes/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia-lotes');

        $id = (int) ($_POST['id_lote'] ?? 0);
        $lote = $id > 0 ? $this->loteModel->buscarPorId($id) : null;
        $datos = $this->recogerDatos();

        $error = $lote ? $this->validar($datos) : 'Lote no encontrado.';
        if ($error === '' && $datos['stock_actual'] > (int) $lote['cantidad_inicial']) {
            $error = 'El stock no puede superar la cantidad inicial (' . $lote['cantidad_inicial'] . ').';
        }
        if ($error !== '') {
            mensaje($error, 'error');
            redirigir($lote ? 'farmacia-lote-editar&id=' . $id : 'farmacia-lotes');
        }

        try {
            $this->loteModel->actualizar($id, $datos);
            auditar('editar', 'farmacia/lotes', $id, $datos);
            mensaje('Lote actualizado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Ese número de lote ya existe para el medicamento.', 'error');
        }
        redirigir('farmacia-lotes');
    }

    // Bloquea o libera un lote (bloquear=1 / 0)
    public function bloquear(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $bloquear = (int) ($_POST['bloquear'] ?? 0) === 1;
            $this->loteModel->bloquear($id, $bloquear);
            auditar('estado', 'farmacia/lotes', $id, $bloquear ? 'Lote bloqueado' : 'Lote liberado');
            mensaje($bloquear ? 'Lote bloqueado.' : 'Lote liberado.');
        }
        redirigir('farmacia-lotes');
    }

    private function cargarListas(&$medicamentos, &$proveedores): void
    {
        $medicamentos = $this->medicamentoModel->listarActivos();
        $proveedores = $this->proveedorModel->listarActivos();
    }

    // Campos comunes a crear y editar
    private function recogerDatos(): array
    {
        return [
            'id_proveedor'      => (int) ($_POST['id_proveedor'] ?? 0),
            'numero_lote'       => trim($_POST['numero_lote'] ?? ''),
            'fecha_ingreso'     => trim($_POST['fecha_ingreso'] ?? '') ?: date('Y-m-d'),
            'fecha_vencimiento' => trim($_POST['fecha_vencimiento'] ?? ''),
            'stock_actual'      => (int) ($_POST['stock_actual'] ?? 0),
            'precio_compra'     => (float) ($_POST['precio_compra'] ?? 0)
        ];
    }

    // Devuelve el primer error ('' si todo está bien)
    private function validar(array $d): string
    {
        if ($d['id_proveedor'] <= 0 || $d['numero_lote'] === '' || $d['fecha_vencimiento'] === '') {
            return 'Proveedor, número de lote y fecha de vencimiento son obligatorios.';
        }
        if ($d['fecha_vencimiento'] <= $d['fecha_ingreso']) {
            return 'La fecha de vencimiento debe ser posterior a la de ingreso.';
        }
        if ($d['precio_compra'] < 0 || ($d['stock_actual'] ?? 0) < 0) {
            return 'El precio y el stock no pueden ser negativos.';
        }
        return '';
    }
}
