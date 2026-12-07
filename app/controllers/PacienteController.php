<?php
class PacienteController extends Controller
{
    private Paciente $pacienteModel;
    private array $roles = ['Administrador', 'Recepción', 'Médico', 'Enfermería'];

    public function __construct(PDO $conexion)
    {
        $this->pacienteModel = new Paciente($conexion);
    }

    public function index(): void
    {
        requerirRol($this->roles);
        $titulo = 'Pacientes';
        $busqueda = trim($_GET['busqueda'] ?? '');

        ['filas' => $pacientes, 'paginacion' => $paginacion] = $busqueda !== ''
            ? $this->pacienteModel->buscar($busqueda)
            : $this->pacienteModel->listar();

        require_once __DIR__ . '/../views/pacientes/index.php';
    }

    public function crear(): void
    {
        requerirRol($this->roles);
        $titulo = 'Nuevo paciente';
        $paciente = null;
        $tiposDocumento = $this->pacienteModel->listarTiposDocumento();
        require_once __DIR__ . '/../views/pacientes/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('pacientes');
        $datos = $this->recogerDatos();

        $error = $this->validar($datos);
        if ($error !== '') {
            volverConError($error, 'paciente-crear');
        }

        try {
            $nuevoId = $this->pacienteModel->crear($datos);
            auditar('crear', 'pacientes', $nuevoId, $datos);
            mensaje('Paciente creado correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo crear el paciente.'), 'paciente-crear');
        }
        redirigir('pacientes');
    }

    public function editar(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_GET['id'] ?? 0);
        $paciente = $id > 0 ? $this->pacienteModel->buscarPorId($id) : null;

        if (!$paciente) {
            mensaje('Paciente no encontrado.', 'error');
            redirigir('pacientes');
        }

        $titulo = 'Editar paciente';
        $tiposDocumento = $this->pacienteModel->listarTiposDocumento();
        require_once __DIR__ . '/../views/pacientes/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol($this->roles);
        $this->soloPost('pacientes');

        $id = (int) ($_POST['id_paciente'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0) {
            mensaje('Paciente no encontrado.', 'error');
            redirigir('pacientes');
        }
        $error = $this->validar($datos);
        if ($error !== '') {
            volverConError($error, 'paciente-editar&id=' . $id);
        }

        try {
            $this->pacienteModel->actualizar($id, $datos);
            auditar('editar', 'pacientes', $id, $datos);
            mensaje('Paciente actualizado correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo actualizar el paciente.'), 'paciente-editar&id=' . $id);
        }
        redirigir('pacientes');
    }

    public function cambiarEstado(): void
    {
        requerirRol($this->roles);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        if ($id > 0) {
            $this->pacienteModel->cambiarEstado($id, $estado);
            auditar('estado', 'pacientes', $id, ['estado' => $estado]);
        }
        redirigir('pacientes');
    }

    private function recogerDatos(): array
    {
        return [
            'id_tipo_documento' => (int) ($_POST['id_tipo_documento'] ?? 0),
            'numero_documento'  => trim($_POST['numero_documento'] ?? ''),
            'nombres'           => trim($_POST['nombres'] ?? ''),
            'apellido_paterno'  => trim($_POST['apellido_paterno'] ?? ''),
            'apellido_materno'  => trim($_POST['apellido_materno'] ?? '') ?: null,
            'fecha_nacimiento'  => trim($_POST['fecha_nacimiento'] ?? ''),
            'sexo'              => $_POST['sexo'] ?? '',
            'telefono'          => trim($_POST['telefono'] ?? '') ?: null,
            'email'             => trim($_POST['email'] ?? '') ?: null,
            'direccion'         => trim($_POST['direccion'] ?? '') ?: null,
            'estado'            => isset($_POST['estado']) ? 1 : 0
        ];
    }

    // Índice único de la tabla => mensaje si se repite
    private array $duplicados = [
        'uq_paciente_documento' => 'Ese documento ya está registrado para otro paciente.',
    ];

    // Devuelve el primer error indicando el campo ('' si todo está bien)
    private function validar(array $d): string
    {
        if ($d['id_tipo_documento'] <= 0) {
            return 'Selecciona el tipo de documento.';
        }
        if ($d['numero_documento'] === '') {
            return 'El número de documento es obligatorio.';
        }
        if ($d['id_tipo_documento'] === 1 && !preg_match('/^\d{8}$/', $d['numero_documento'])) {
            return 'El DNI debe tener exactamente 8 dígitos (solo números).';
        }
        if ($d['id_tipo_documento'] === 2 && !preg_match('/^[A-Za-z0-9]{9,12}$/', $d['numero_documento'])) {
            return 'El carné de extranjería debe tener de 9 a 12 letras o números.';
        }
        if ($d['id_tipo_documento'] === 3 && !preg_match('/^[A-Za-z0-9]{6,12}$/', $d['numero_documento'])) {
            return 'El pasaporte debe tener de 6 a 12 letras o números.';
        }
        if ($d['fecha_nacimiento'] === '') {
            return 'La fecha de nacimiento es obligatoria.';
        }
        if ($d['nombres'] === '') {
            return 'Los nombres son obligatorios.';
        }
        if ($d['apellido_paterno'] === '') {
            return 'El apellido paterno es obligatorio.';
        }
        if (!in_array($d['sexo'], ['M', 'F'], true)) {
            return 'Selecciona el sexo.';
        }
        if ($d['telefono'] !== null && !preg_match('/^\d{9}$/', $d['telefono'])) {
            return 'El teléfono debe tener 9 dígitos (solo números, ej. 987654321).';
        }
        if ($d['email'] !== null &&!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return 'El email no es válido.';
        }
        return '';
    }
}