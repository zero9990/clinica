<?php
class CategoriaMedicamentoController extends Controller
{
    private CategoriaMedicamento $categoriaModel;
    private array $roles = ['Administrador', 'Farmacéutico'];

    public function __construct(PDO $conexion)
    {
        $this->categoriaModel = new CategoriaMedicamento($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Categorías de medicamentos';
        ['filas' => $categorias, 'paginacion' => $paginacion] = $this->categoriaModel->listar();
        require_once __DIR__ . '/../views/farmacia/categorias/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nueva categoría';
        $categoria = null;
        require_once __DIR__ . '/../views/farmacia/categorias/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia-categorias');
        $datos = $this->recogerDatos();

        if ($datos['nombre'] === '') {
            mensaje('El nombre es obligatorio.', 'error');
            redirigir('farmacia-categoria-crear');
        }

        try {
            $nuevoId = $this->categoriaModel->crear($datos);
            auditar('crear', 'farmacia/categorias', $nuevoId, $datos);
            mensaje('Categoría creada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Verifica que el nombre no esté repetido.', 'error');
        }
        redirigir('farmacia-categorias');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $categoria = $id > 0 ? $this->categoriaModel->buscarPorId($id) : null;

        if (!$categoria) {
            mensaje('Categoría no encontrada.', 'error');
            redirigir('farmacia-categorias');
        }

        $titulo = 'Editar categoría';
        require_once __DIR__ . '/../views/farmacia/categorias/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('farmacia-categorias');

        $id = (int) ($_POST['id_categoria'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0 || $datos['nombre'] === '') {
            mensaje('Revisa los datos de la categoría.', 'error');
            redirigir('farmacia-categorias');
        }

        try {
            $this->categoriaModel->actualizar($id, $datos);
            auditar('editar', 'farmacia/categorias', $id, $datos);
            mensaje('Categoría actualizada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Verifica que el nombre no esté repetido.', 'error');
        }
        redirigir('farmacia-categorias');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->categoriaModel->cambiarEstado($id, $estado);
            auditar('estado', 'farmacia/categorias', $id, ['estado' => $estado]);
        }
        redirigir('farmacia-categorias');
    }

    private function recogerDatos(): array
    {
        return [
            'nombre'      => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? '') ?: null,
            'estado'      => isset($_POST['estado']) ? 1 : 0
        ];
    }
}
