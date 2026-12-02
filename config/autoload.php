<?php
/**
 * Autoloader propio (sin Composer ni namespaces).
 * Cuando el código usa una clase que aún no se cargó (ej. new Paciente(...)),
 * PHP llama a esta función, que busca el archivo "NombreClase.php" en estas carpetas, en orden:
 *   app/core         clases base (Controller)
 *   app/controllers  controladores (PacienteController.php)
 *   app/models       modelos (Paciente.php)
 *   config           infraestructura (Database.php)
 * Regla: cada clase va en un archivo con su mismo nombre. Así no hace falta ningún require_once.
 */
spl_autoload_register(function (string $clase): void {
    // Solo nombres simples (letras, números y _): evita rutas como "../algo"
    if (!preg_match('/^\w+$/', $clase)) {
        return;
    }
    $raiz = dirname(__DIR__);
    foreach (['app/core', 'app/controllers', 'app/models', 'config'] as $carpeta) {
        $archivo = "$raiz/$carpeta/$clase.php";
        if (is_file($archivo)) {
            require $archivo;
            return;
        }
    }
});
