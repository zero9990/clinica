<?php
// Punto de entrada único (front controller): todas las URLs llegan aquí (ver .htaccess / Nginx try_files)

// .env, constantes, manejo de errores y cookie de sesión (antes de iniciar la sesión)
require_once __DIR__ . '/../config/app.php';
// Autoloader propio: carga modelos, controladores y clases base bajo demanda
require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/helpers.php';

session_start();

// Datos del formulario anterior: se usan en esta petición y se borran al terminarla
register_shutdown_function('limpiarAntiguo', isset($_SESSION['antiguo']));

// Conexión a la base de datos
$database = new Database();
$conexion = $database->connect();

// Datos de la clínica y módulos (disponibles en las vistas)
$configModel = new Configuracion($conexion);
$clinica = $configModel->obtener();
$modulos = $configModel->listarModulos();

// Códigos de los módulos activos
$modulosActivos = [];
foreach ($modulos as $m) {
    if ($m['estado']) {
        $modulosActivos[] = $m['codigo'];
    }
}

require_once __DIR__ . '/../routes/web.php';
