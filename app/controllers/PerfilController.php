<?php
// Mi perfil: datos propios y cambio de contraseña (cualquier usuario con sesión)
class PerfilController extends Controller
{
    // Reglas mínimas de la contraseña nueva
    private const LARGO_MINIMO = 8;

    private Usuario $usuarioModel;

    public function __construct(PDO $conexion)
    {
        $this->usuarioModel = new Usuario($conexion);
    }

    public function index(): void
    {
        $titulo = 'Mi perfil';
        $usuario = $this->usuarioModel->buscarPorId((int) $_SESSION['usuario']['id_usuario']);
        $largoMinimo = self::LARGO_MINIMO;
        require_once __DIR__ . '/../views/perfil/index.php';
    }

    public function cambiarPassword(): void
    {
        $this->soloPost('perfil');

        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];
        $actual = $_POST['password_actual'] ?? '';
        $nueva = $_POST['password_nueva'] ?? '';
        $confirmacion = $_POST['password_confirmacion'] ?? '';
        $hash = $this->usuarioModel->obtenerHash($idUsuario);

        $error = '';
        if (!$hash || !password_verify($actual, $hash)) {
            $error = 'La contraseña actual no es correcta.';
        } elseif (mb_strlen($nueva) < self::LARGO_MINIMO || !preg_match('/[A-Za-z]/', $nueva) || !preg_match('/\d/', $nueva)) {
            $error = 'La nueva contraseña debe tener al menos ' . self::LARGO_MINIMO . ' caracteres, con letras y números.';
        } elseif ($nueva !== $confirmacion) {
            $error = 'La confirmación no coincide con la nueva contraseña.';
        } elseif (password_verify($nueva, $hash)) {
            $error = 'La nueva contraseña debe ser distinta de la actual.';
        }

        if ($error !== '') {
            mensaje($error, 'error');
            redirigir('perfil');
        }

        try {
            $this->usuarioModel->cambiarPassword($idUsuario, $nueva);
            auditar('editar', 'usuarios', $idUsuario, 'Cambio de contraseña propia (Mi perfil)');
            session_regenerate_id(true);
            mensaje('Contraseña actualizada correctamente.');
        } catch (PDOException $e) {
            mensaje('No se pudo cambiar la contraseña. Intenta nuevamente.', 'error');
        }
        redirigir('perfil');
    }
}
