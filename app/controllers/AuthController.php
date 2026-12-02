<?php
// Controla el inicio y cierre de sesión
class AuthController extends Controller
{
    // Bloqueo por fuerza bruta: tras MAX_INTENTOS fallidos, bloquea MINUTOS_BLOQUEO minutos
    private const MAX_INTENTOS = 5;
    private const MINUTOS_BLOQUEO = 15;

    private Usuario $usuarioModel;

    public function __construct(PDO $conexion)
    {
        $this->usuarioModel = new Usuario($conexion);
    }

    // Muestra el login (la vista puede usar $clinica)
    public function mostrarLogin(): void
    {
        global $clinica;
        require_once __DIR__ . '/../views/auth/login.php';
    }

    // Valida usuario y contraseña
    public function iniciarSesion(): void
    {
        $this->soloPost('login');

        $usuario  = trim($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($usuario === '' || $password === '') {
            $_SESSION['error_login'] = 'Completa todos los campos.';
            redirigir('login');
        }

        $datos = $this->usuarioModel->buscarPorUsuario($usuario);

        // Bloqueado: ni siquiera se revisa la contraseña
        if ($datos && $datos['bloqueado']) {
            $_SESSION['error_login'] = $this->mensajeBloqueo((int) $datos['minutos_bloqueo']);
            redirigir('login');
        }

        // Contraseña incorrecta: suma un intento (puede provocar el bloqueo)
        if ($datos && !password_verify($password, $datos['password'])) {
            $bloqueado = $this->usuarioModel->registrarIntentoFallido(
                (int) $datos['id_usuario'], self::MAX_INTENTOS, self::MINUTOS_BLOQUEO
            );
            if ($bloqueado) {
                auditar('bloqueo', 'sesion', (int) $datos['id_usuario'], 'Bloqueado por ' . self::MAX_INTENTOS . ' intentos fallidos', (int) $datos['id_usuario']);
            }
            $_SESSION['error_login'] = $bloqueado
                ? $this->mensajeBloqueo(self::MINUTOS_BLOQUEO)
                : 'Usuario o contraseña incorrectos.';
            redirigir('login');
        }

        // No existe o está inactivo: mismo mensaje genérico (no revela cuál de los dos)
        if (!$datos || !$datos['activo']) {
            $_SESSION['error_login'] = 'Usuario o contraseña incorrectos.';
            redirigir('login');
        }

        // Login correcto: contador a cero
        $this->usuarioModel->reiniciarIntentos((int) $datos['id_usuario']);

        // Evita fijación de sesión y renueva el token CSRF
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);

        // Datos que usarán el header, el sidebar y los permisos
        $_SESSION['usuario'] = [
            'id_usuario' => $datos['id_usuario'],
            'id_rol'     => $datos['id_rol'],
            'usuario'    => $datos['usuario'],
            'nombres'    => $datos['nombres'],
            'apellidos'  => $datos['apellidos'],
            'rol'        => $datos['rol']
        ];

        $this->usuarioModel->actualizarUltimoAcceso((int) $datos['id_usuario']);
        auditar('login', 'sesion', (int) $datos['id_usuario'], 'Inicio de sesión');
        redirigir('dashboard');
    }

    private function mensajeBloqueo(int $minutos): string
    {
        $minutos = max(1, $minutos);
        return "Demasiados intentos fallidos. El usuario está bloqueado; intenta en $minutos minuto" . ($minutos > 1 ? 's' : '') . '.';
    }

    // Cierra la sesión
    public function cerrarSesion(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();
        redirigir('login');
    }
}