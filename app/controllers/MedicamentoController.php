<?php
// Pantalla principal de Farmacia: catálogo de medicamentos con alertas
class MedicamentoController extends Controller
{
    private Medicamento $medicamentoModel;
    private CategoriaMedicamento $categoriaModel;
    private Lote $loteModel;
    private array $roles = ['Administrador', 'Farmacéutico'];

    public function __construct(PDO $conexion)
    {
        $this->medicamentoModel = new Medicamento($conexion);
        $this->categoriaModel = new CategoriaMedicamento($conexion);
        $this->loteModel = new Lote($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Farmacia';
        $busqueda = trim($_GET['busqueda'] ?? '');

        $this->loteModel->actualizarEstados();
        ['filas' => $medicamentos, 'paginacion' => $paginacion] = $this->medicamentoModel->listar($busqueda);
        $porVencer = $this->loteModel->porVencer();
        $diasAlerta = Lote::DIAS_ALERTA;

        // Alerta: todos los medicamentos activos bajo el mínimo (no solo los de esta página)
        $stockBajo = $this->medicamentoModel->listarStockBajo();
        require_once __DIR__ . '/../views/farmacia/medicamentos/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo medicamento';
        $medicamento = null;
        $categorias = $this->categoriaModel->listarActivas();
        require_once __DIR__ . '/../views/farmacia/medicamentos/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia');
        $datos = $this->recogerDatos();

        if (!$this->datosValidos($datos)) {
            mensaje('Revisa los datos: código, nombre, principio activo y categoría son obligatorios; precio y stock mínimo no pueden ser negativos.', 'error');
            redirigir('farmacia-medicamento-crear');
        }

        try {
            $nuevoId = $this->medicamentoModel->crear($datos);
            auditar('crear', 'farmacia/medicamentos', $nuevoId, $datos);
            mensaje('Medicamento creado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Verifica que el código no esté repetido.', 'error');
        }
        redirigir('farmacia');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $medicamento = $id > 0 ? $this->medicamentoModel->buscarPorId($id) : null;

        if (!$medicamento) {
            mensaje('Medicamento no encontrado.', 'error');
            redirigir('farmacia');
        }

        $titulo = 'Editar medicamento';
        $categorias = $this->categoriaModel->listarActivas();
        require_once __DIR__ . '/../views/farmacia/medicamentos/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia');

        $id = (int) ($_POST['id_medicamento'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0 || !$this->datosValidos($datos)) {
            mensaje('Revisa los datos del medicamento.', 'error');
            redirigir('farmacia');
        }

        try {
            $this->medicamentoModel->actualizar($id, $datos);
            auditar('editar', 'farmacia/medicamentos', $id, $datos);
            mensaje('Medicamento actualizado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Verifica que el código no esté repetido.', 'error');
        }
        redirigir('farmacia');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->medicamentoModel->cambiarEstado($id, $estado);
            auditar('estado', 'farmacia/medicamentos', $id, ['estado' => $estado]);
        }
        redirigir('farmacia');
    }

    private function recogerDatos(): array
    {
        return [
            'id_categoria'       => (int) ($_POST['id_categoria'] ?? 0),
            'codigo'             => trim($_POST['codigo'] ?? ''),
            'nombre_comercial'   => trim($_POST['nombre_comercial'] ?? ''),
            'principio_activo'   => trim($_POST['principio_activo'] ?? ''),
            'concentracion'      => trim($_POST['concentracion'] ?? '') ?: null,
            'forma_farmaceutica' => trim($_POST['forma_farmaceutica'] ?? '') ?: null,
            'presentacion'       => trim($_POST['presentacion'] ?? '') ?: null,
            'laboratorio'        => trim($_POST['laboratorio'] ?? '') ?: null,
            'precio_venta'       => (float) ($_POST['precio_venta'] ?? 0),
            'stock_minimo'       => (int) ($_POST['stock_minimo'] ?? 0),
            'requiere_receta'    => isset($_POST['requiere_receta']) ? 1 : 0,
            'estado'             => isset($_POST['estado']) ? 1 : 0
        ];
    }

    private function datosValidos(array $d): bool
    {
        return $d['id_categoria'] > 0
            && $d['codigo'] !== ''
            && $d['nombre_comercial'] !== ''
            && $d['principio_activo'] !== ''
            && $d['precio_venta'] >= 0
            && $d['stock_minimo'] >= 0;
    }
}
