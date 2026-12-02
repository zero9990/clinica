<?php
class MedicoController extends Controller
{
    private Medico $medicoModel;
    private Especialidad $especialidadModel;
    private array $roles = ['Administrador', 'Recepción'];

    public function __construct(PDO $conexion)
    {
        $this->medicoModel = new Medico($conexion);
        $this->especialidadModel = new Especialidad($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Doctores';
        $busqueda = trim($_GET['busqueda'] ?? '');

        ['filas' => $medicos, 'paginacion' => $paginacion] = $busqueda !== ''
            ? $this->medicoModel->buscar($busqueda)
            : $this->medicoModel->listar();

        require_once __DIR__ . '/../views/medicos/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo doctor';
        $medico = null;
        $especialidades = $this->especialidadModel->listarActivas();
        require_once __DIR__ . '/../views/medicos/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('medicos');
        $datos = $this->recogerDatos();

        $error = $this->validar($datos);
        if ($error !== '') {
            volverConError($error, 'medico-crear');
        }

        try {
            $nuevoId = $this->medicoModel->crear($datos);
            auditar('crear', 'medicos', $nuevoId, $datos);
            mensaje('Doctor creado correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo crear el doctor.'), 'medico-crear');
        }
        redirigir('medicos');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $medico = $id > 0 ? $this->medicoModel->buscarPorId($id) : null;

        if (!$medico) {
            mensaje('Doctor no encontrado.', 'error');
            redirigir('medicos');
        }

        $titulo = 'Editar doctor';
        $especialidades = $this->especialidadModel->listarActivas();
        require_once __DIR__ . '/../views/medicos/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('medicos');

        $id = (int) ($_POST['id_medico'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0) {
            mensaje('Doctor no encontrado.', 'error');
            redirigir('medicos');
        }
        $error = $this->validar($datos);
        if ($error !== '') {
            volverConError($error, 'medico-editar&id=' . $id);
        }

        try {
            $this->medicoModel->actualizar($id, $datos);
            auditar('editar', 'medicos', $id, $datos);
            mensaje('Doctor actualizado correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo actualizar el doctor.'), 'medico-editar&id=' . $id);
        }
        redirigir('medicos');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->medicoModel->cambiarEstado($id, $estado);
            auditar('estado', 'medicos', $id, ['estado' => $estado]);
        }
        redirigir('medicos');
    }

    private function recogerDatos(): array
    {
        return [
            'dni'              => trim($_POST['dni'] ?? ''),
            'nombres'          => trim($_POST['nombres'] ?? ''),
            'apellido_paterno' => trim($_POST['apellido_paterno'] ?? ''),
            'apellido_materno' => trim($_POST['apellido_materno'] ?? '') ?: null,
            'telefono'         => trim($_POST['telefono'] ?? '') ?: null,
            'email'            => trim($_POST['email'] ?? '') ?: null,
            'cmp'              => trim($_POST['cmp'] ?? ''),
            'id_especialidad'  => (int) ($_POST['id_especialidad'] ?? 0),
            'estado'           => isset($_POST['estado']) ? 1 : 0
        ];
    }

    // Índice único => mensaje si se repite (DNI está en empleados, CMP en medicos)
    private array $duplicados = [
        'dni' => 'Ese DNI ya está registrado.',
        'cmp' => 'Ese CMP ya está registrado para otro doctor.',
    ];

    // Devuelve el primer error indicando el campo ('' si todo está bien)
    private function validar(array $d): string
    {
        if (!preg_match('/^\d{8}$/', $d['dni'])) {
            return 'El DNI debe tener 8 dígitos.';
        }
        if ($d['cmp'] === '') {
            return 'El CMP es obligatorio.';
        }
        if ($d['id_especialidad'] <= 0) {
            return 'Selecciona la especialidad principal.';
        }
        if ($d['nombres'] === '') {
            return 'Los nombres son obligatorios.';
        }
        if ($d['apellido_paterno'] === '') {
            return 'El apellido paterno es obligatorio.';
        }
        if ($d['email'] !== null && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return 'El email no es válido.';
        }
        return '';
    }
}