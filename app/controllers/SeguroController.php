<?php
class SeguroController extends Controller
{
    private Seguro $seguroModel;
    private array $roles = ['Administrador', 'Recepción', 'Cajero'];
    private array $tipos = ['EPS', 'SEGURO_PRIVADO', 'SIS', 'ESSALUD', 'PARTICULAR', 'CONVENIO'];

    public function __construct(PDO $conexion)
    {
        $this->seguroModel = new Seguro($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Seguros de salud';
        ['filas' => $seguros, 'paginacion' => $paginacion] = $this->seguroModel->listar();
        require_once __DIR__ . '/../views/seguros/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo seguro';
        $seguro = null;
        $tipos = $this->tipos;
        require_once __DIR__ . '/../views/seguros/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('seguros');
        $datos = $this->recogerDatos();

        $error = $this->validar($datos);
        if ($error !== '') {
            volverConError($error, 'seguro-crear');
        }

        try {
            $nuevoId = $this->seguroModel->crear($datos);
            auditar('crear', 'seguros', $nuevoId, $datos);
            mensaje('Seguro creado correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo crear el seguro.'), 'seguro-crear');
        }
        redirigir('seguros');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $seguro = $id > 0 ? $this->seguroModel->buscarPorId($id) : null;

        if (!$seguro) {
            mensaje('Seguro no encontrado.', 'error');
            redirigir('seguros');
        }

        $titulo = 'Editar seguro';
        $tipos = $this->tipos;
        require_once __DIR__ . '/../views/seguros/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('seguros');

        $id = (int) ($_POST['id_seguro'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0) {
            mensaje('Seguro no encontrado.', 'error');
            redirigir('seguros');
        }
        $error = $this->validar($datos);
        if ($error !== '') {
            volverConError($error, 'seguro-editar&id=' . $id);
        }

        try {
            $this->seguroModel->actualizar($id, $datos);
            auditar('editar', 'seguros', $id, $datos);
            mensaje('Seguro actualizado correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo actualizar el seguro.'), 'seguro-editar&id=' . $id);
        }
        redirigir('seguros');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->seguroModel->cambiarEstado($id, $estado);
            auditar('estado', 'seguros', $id, ['estado' => $estado]);
        }
        redirigir('seguros');
    }

    private function recogerDatos(): array
    {
        return [
            'nombre'    => trim($_POST['nombre'] ?? ''),
            'ruc'       => trim($_POST['ruc'] ?? '') ?: null,
            'tipo'      => $_POST['tipo'] ?? '',
            'telefono'  => trim($_POST['telefono'] ?? '') ?: null,
            'email'     => trim($_POST['email'] ?? '') ?: null,
            'cobertura' => (float) ($_POST['cobertura'] ?? 0),
            'estado'    => isset($_POST['estado']) ? 1 : 0
        ];
    }

    // Índice único de la tabla => mensaje si se repite
    private array $duplicados = [
        'nombre' => 'Ya existe un seguro con ese nombre.',
    ];

    // Devuelve el primer error indicando el campo ('' si todo está bien)
    private function validar(array $d): string
    {
        if ($d['nombre'] === '') {
            return 'El nombre del seguro es obligatorio.';
        }
        if (!in_array($d['tipo'], $this->tipos, true)) {
            return 'Selecciona el tipo de seguro.';
        }
        if ($d['cobertura'] < 0 || $d['cobertura'] > 100) {
            return 'La cobertura debe estar entre 0 y 100 %.';
        }
        if ($d['ruc'] !== null && !preg_match('/^\d{11}$/', $d['ruc'])) {
            return 'El RUC debe tener 11 dígitos.';
        }
        if ($d['email'] !== null && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return 'El email no es válido.';
        }
        return '';
    }
}