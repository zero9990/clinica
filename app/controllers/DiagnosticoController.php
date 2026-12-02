<?php
// Catálogo CIE-10
class DiagnosticoController extends Controller
{
    private Diagnostico $diagnosticoModel;
    private array $rolesEdicion = ['Administrador', 'Médico'];
    private array $rolesLectura = ['Administrador', 'Médico', 'Enfermería'];

    public function __construct(PDO $conexion)
    {
        $this->diagnosticoModel = new Diagnostico($conexion);
    }

    public function index(): void
    {
        requerirRol($this->rolesLectura);
        $titulo = 'Diagnósticos CIE-10';
        $busqueda = trim($_GET['busqueda'] ?? '');
        ['filas' => $diagnosticos, 'paginacion' => $paginacion] = $this->diagnosticoModel->listar($busqueda);
        $soloLectura = !tieneRol($this->rolesEdicion);
        require_once __DIR__ . '/../views/historia/diagnosticos/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->rolesEdicion);
        $titulo = 'Nuevo diagnóstico';
        $diagnostico = null;
        require_once __DIR__ . '/../views/historia/diagnosticos/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->rolesEdicion);
        $this->soloPost('historia-diagnosticos');
        $datos = $this->recogerDatos();

        if (!$this->datosValidos($datos)) {
            mensaje('Revisa los datos: código CIE-10 válido (ej. J06.9) y descripción obligatoria.', 'error');
            redirigir('historia-diagnostico-crear');
        }

        try {
            $nuevoId = $this->diagnosticoModel->crear($datos);
            auditar('crear', 'historia/diagnosticos', $nuevoId, $datos);
            mensaje('Diagnóstico creado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo crear. Verifica que el código no esté repetido.', 'error');
        }
        redirigir('historia-diagnosticos');
    }

    public function editar(): void
    {
        requerirRol($this->rolesEdicion);
        $id = (int) ($_GET['id'] ?? 0);
        $diagnostico = $id > 0 ? $this->diagnosticoModel->buscarPorId($id) : null;

        if (!$diagnostico) {
            mensaje('Diagnóstico no encontrado.', 'error');
            redirigir('historia-diagnosticos');
        }

        $titulo = 'Editar diagnóstico';
        require_once __DIR__ . '/../views/historia/diagnosticos/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->rolesEdicion);
        $this->soloPost('historia-diagnosticos');

        $id = (int) ($_POST['id_diagnostico'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0 || !$this->datosValidos($datos)) {
            mensaje('Revisa los datos del diagnóstico.', 'error');
            redirigir('historia-diagnosticos');
        }

        try {
            $this->diagnosticoModel->actualizar($id, $datos);
            auditar('editar', 'historia/diagnosticos', $id, $datos);
            mensaje('Diagnóstico actualizado correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo actualizar. Verifica que el código no esté repetido.', 'error');
        }
        redirigir('historia-diagnosticos');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->rolesEdicion);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->diagnosticoModel->cambiarEstado($id, $estado);
            auditar('estado', 'historia/diagnosticos', $id, ['estado' => $estado]);
        }
        redirigir('historia-diagnosticos');
    }

    private function recogerDatos(): array
    {
        return [
            'codigo_cie10' => strtoupper(trim($_POST['codigo_cie10'] ?? '')),
            'descripcion'  => trim($_POST['descripcion'] ?? ''),
            'capitulo'     => trim($_POST['capitulo'] ?? '') ?: null,
            'estado'       => isset($_POST['estado']) ? 1 : 0
        ];
    }

    // Código CIE-10: letra + 2 dígitos, con subcategoría opcional (A09, J06.9, E11.65)
    private function datosValidos(array $d): bool
    {
        return preg_match('/^[A-Z]\d{2}(\.\d{1,2})?$/', $d['codigo_cie10']) === 1
            && $d['descripcion'] !== '';
    }
}
