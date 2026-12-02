<?php
// Registro en storage/logs y páginas de error (403, 404, 500)

// ¿La petición llegó por HTTPS? (también detrás de un proxy o balanceador, ej. Nginx de aaPanel o AWS)
function esHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/**
 * Escribe una línea en el log del día (storage/logs/AAAA-MM-DD.log).
 * Incluye la URL, el método, la IP y el usuario para poder rastrear el problema.
 */
function registrarLog(string $nivel, string $mensaje): void
{
    $contexto = sprintf(
        '%s %s | IP %s | usuario %s',
        $_SERVER['REQUEST_METHOD'] ?? 'CLI',
        $_SERVER['REQUEST_URI'] ?? '-',
        $_SERVER['REMOTE_ADDR'] ?? '-',
        $_SESSION['usuario']['usuario'] ?? 'invitado'
    );
    error_log("[$nivel] $mensaje | $contexto");
}

/**
 * Registra el error y muestra la vista app/views/errors/{codigo}.php. Termina la petición.
 * $mensaje: texto para el usuario (opcional). $e: excepción con el detalle técnico (va al log).
 */
function mostrarError(int $codigo, string $mensaje = '', ?Throwable $e = null): never
{
    $codigo = in_array($codigo, [403, 404, 500], true) ? $codigo : 500;
    registrarLog($codigo === 500 ? 'ERROR' : 'AVISO', "HTTP $codigo" . ($mensaje !== '' ? " - $mensaje" : '') . ($e ? "\n$e" : ''));

    // Descarta lo que se haya impreso a medias y responde con el código correcto
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($codigo);
        header('Content-Type: text/html; charset=utf-8');
    }

    // En desarrollo se muestra el detalle técnico; en producción nunca
    $detalle = (defined('ENTORNO') && ENTORNO === 'desarrollo' && $e) ? (string) $e : '';
    require dirname(__DIR__) . "/app/views/errors/$codigo.php";
    exit;
}
