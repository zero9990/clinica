<?php
// Gestión de usuarios (solo administrador)
class UsuarioController extends Controller
{
    private Usuario $usuarioModel;

    public function __construct(PDO $conexion)
    {
        $this->usuarioModel = new Usuario($conexion);
    }

    public function index(): void
    {
        requerirRol(['Administrador']);
        $titulo = 'Usuarios';
        $busqueda = trim($_GET['busqueda'] ?? '');

        ['filas' => $usuarios, 'paginacion' => $paginacion] = $busqueda !== ''
            ? $this->usuarioModel->buscar($busqueda)
            : $this->usuarioModel->listar();

        require_once __DIR__ . '/../views/usuarios/index.php';
    }

    public function crear(): void
    {
        requerirRol(['Administrador']);
        $titulo = 'Nuevo usuario';
        $usuario = null;
        $roles = $this->usuarioModel->listarRoles();
        require_once __DIR__ . '/../views/usuarios/formulario.php';
    }

    public function guardar(): void
    {
        requerirRol(['Administrador']);
        $this->soloPost('usuarios');
        $datos = $this->recogerDatos();

        $error = $this->validar($datos, true);
        if ($error !== '') {
            volverConError($error, 'usuario-crear');
        }

        try {
            $nuevoId = $this->usuarioModel->crear($datos);
            auditar('crear', 'usuarios', $nuevoId, $datos);
            mensaje('Usuario creado correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo crear el usuario.'), 'usuario-crear');
        }
        redirigir('usuarios');
    }

    public function editar(): void
    {
        requerirRol(['Administrador']);
        $id = (int) ($_GET['id'] ?? 0);
        $usuario = $id > 0 ? $this->usuarioModel->buscarPorId($id) : null;

        if (!$usuario) {
            mensaje('Usuario no encontrado.', 'error');
            redirigir('usuarios');
        }

        $titulo = 'Editar usuario';
        $roles = $this->usuarioModel->listarRoles();
        require_once __DIR__ . '/../views/usuarios/formulario.php';
    }

    public function actualizar(): void
    {
        requerirRol(['Administrador']);
        $this->soloPost('usuarios');

        $id = (int) ($_POST['id_usuario'] ?? 0);
        $datos = $this->recogerDatos();

        if ($id <= 0) {
            mensaje('Usuario no encontrado.', 'error');
            redirigir('usuarios');
        }
        $error = $this->validar($datos, false);
        if ($error !== '') {
            volverConError($error, 'usuario-editar&id=' . $id);
        }

        try {
            $this->usuarioModel->actualizar($id, $datos);
            auditar('editar', 'usuarios', $id, $datos);
            mensaje('Usuario actualizado correctamente.');
        } catch (PDOException $e) {
            volverConError(mensajeErrorBD($e, $this->duplicados, 'No se pudo actualizar el usuario.'), 'usuario-editar&id=' . $id);
        }
        redirigir('usuarios');
    }

    public function cambiarEstado(): void
    {
        requerirRol(['Administrador']);
        $id = (int) ($_POST['id'] ?? 0);
        $estado = (int) ($_POST['estado'] ?? 0);

        // Un administrador no puede desactivarse a sí mismo
        if ($id === (int) $_SESSION['usuario']['id_usuario']) {
            mensaje('No puedes desactivar tu propio usuario.', 'error');
            redirigir('usuarios');
        }

        if ($id > 0) {
            $this->usuarioModel->cambiarEstado($id, $estado);
            auditar('estado', 'usuarios', $id, ['estado' => $estado]);
        }
        redirigir('usuarios');
    }

    private function recogerDatos(): array
    {
        return [
            'id_rol'    => (int) ($_POST['id_rol'] ?? 0),
            'usuario'   => trim($_POST['usuario'] ?? ''),
            'password'  => $_POST['password'] ?? '',
            'nombres'   => trim($_POST['nombres'] ?? ''),
            'apellidos' => trim($_POST['apellidos'] ?? ''),
            'email'     => trim($_POST['email'] ?? ''),
            'telefono'  => trim($_POST['telefono'] ?? '') ?: null,
            'activo'    => isset($_POST['activo']) ? 1 : 0
        ];
    }

    // Índice único de la tabla => mensaje si se repite
    private array $duplicados = [
        'username' => 'Ese nombre de usuario ya está registrado.',
        'email'    => 'Ese email ya está registrado por otro usuario.',
    ];

    // Devuelve el primer error indicando el campo ('' si todo está bien)
    private function validar(array $d, bool $nuevo): string
    {
        if ($d['nombres'] === '') {
            return 'Los nombres son obligatorios.';
        }
        if ($d['apellidos'] === '') {
            return 'Los apellidos son obligatorios.';
        }
        if ($d['usuario'] === '') {
            return 'El nombre de usuario es obligatorio.';
        }
        if ($nuevo && strlen($d['password']) < 6) {
            return 'La contraseña debe tener al menos 6 caracteres.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return 'El email no es válido.';
        }
        if ($d['id_rol'] <= 0) {
            return 'Selecciona un rol.';
        }
        return '';
    }
}