<?php
// Conexión PDO. Los datos de conexión se leen del archivo .env (ver .env.example)
class Database
{
    public function connect(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', 'localhost'),
            env('DB_PORT', '3306'),
            env('DB_NAME', '')
        );

        try {
            $conexion = new PDO($dsn, env('DB_USER', ''), env('DB_PASS', ''));
            $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $conexion->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            // NOW() y CURDATE() de MySQL con la misma zona horaria que PHP (ej. '-05:00')
            $conexion->exec("SET time_zone = '" . date('P') . "'");
            return $conexion;
        } catch (PDOException $e) {
            // El detalle va al log; el usuario ve la página de error 500
            mostrarError(500, 'No se pudo conectar con la base de datos. Intenta más tarde.', $e);
        }
    }
}
