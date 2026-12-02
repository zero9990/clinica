<?php
// Arranque de la aplicación: .env, constantes, errores y cookie de sesión (antes de session_start)

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/errores.php';

cargarEnv(dirname(__DIR__) . '/.env');

// 'desarrollo' muestra el detalle de los errores; 'produccion' solo la página genérica.
// Se define en el .env (APP_ENV). Si falta, se asume producción (lo más seguro).
define('ENTORNO', env('APP_ENV', 'produccion') === 'desarrollo' ? 'desarrollo' : 'produccion');

// Zona horaria del sistema (fechas, "hoy", validación de citas pasadas...)
define('ZONA_HORARIA', env('APP_TIMEZONE', 'America/Lima'));
date_default_timezone_set(ZONA_HORARIA);

// Carpeta pública dentro del dominio: '' en el servidor (raíz = /public) o '/clinica/public' en XAMPP.
// Se usa para armar las rutas limpias (/pacientes/editar/5) y los recursos (css, js, imágenes).
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));

// Logs: todos los errores de PHP y los de la aplicación van a storage/logs/AAAA-MM-DD.log
define('CARPETA_LOGS', dirname(__DIR__) . '/storage/logs');
if (!is_dir(CARPETA_LOGS)) {
    @mkdir(CARPETA_LOGS, 0775, true);
}
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', CARPETA_LOGS . '/' . date('Y-m-d') . '.log');
ini_set('display_errors', ENTORNO === 'desarrollo' ? '1' : '0');

// Excepción no controlada: se registra y se muestra la página 500
set_exception_handler(function (Throwable $e): void {
    mostrarError(500, '', $e);
});

// Error fatal (memoria, sintaxis en un include...): también página 500
register_shutdown_function(function (): void {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        mostrarError(500, '', new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
    }
});

// Cookie de sesión: no accesible desde JavaScript, no enviada por otros sitios en POST
// y "secure" (solo viaja por HTTPS) únicamente cuando la petición llegó por HTTPS
session_set_cookie_params([
    'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => esHttps(),
]);
