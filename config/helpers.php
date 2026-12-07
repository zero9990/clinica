<?php
// Escapa texto para mostrarlo seguro en HTML
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// Valor de la configuración del sistema (tabla configuracion); $defecto si no existe o está vacío
function ajuste(string $clave, $defecto = null)
{
    global $clinica;
    $valor = $clinica[$clave] ?? null;
    return ($valor === null || $valor === '') ? $defecto : $valor;
}

// Importe con el símbolo de moneda configurado: "S/ 1,250.00"
function dinero($monto): string
{
    return ajuste('moneda', 'S/') . ' ' . number_format((float) $monto, 2);
}

// Indica si un módulo está activo
function moduloActivo(string $codigo): bool
{
    global $modulosActivos;
    return in_array($codigo, $modulosActivos ?? [], true);
}

// Indica si hay sesión iniciada
function estaLogueado(): bool
{
    return isset($_SESSION['usuario']);
}

// Indica si el rol del usuario está en la lista
function tieneRol(array $roles): bool
{
    return in_array($_SESSION['usuario']['rol'] ?? '', $roles, true);
}

// ----- Rutas limpias -----
// La ruta interna sigue siendo la de siempre ('paciente-editar' + id=5); solo cambia cómo se ve la URL:
//   'pacientes'                  ⇄  /pacientes
//   'paciente-editar' + id=5     ⇄  /pacientes/editar/5
//   'farmacia-lote-crear'        ⇄  /farmacia/lote/crear
// Cada "-" de la ruta es un "/" en la URL; el id numérico va al final del camino; el resto, en ?query.

// Primer segmento en singular => plural en la URL (solo cuando la ruta tiene acción: paciente-editar)
const RUTAS_PLURALES = [
    'paciente' => 'pacientes', 'medico' => 'medicos', 'especialidad' => 'especialidades',
    'cita' => 'citas', 'seguro' => 'seguros', 'usuario' => 'usuarios', 'horario' => 'horarios',
];

/**
 * URL limpia de una ruta. Acepta parámetros en un arreglo o en el formato antiguo 'ruta&clave=valor'.
 * Ej.: url('paciente-editar', ['id' => 5]) y url('paciente-editar&id=5') => /pacientes/editar/5
 */
function url(string $ruta, array $params = []): string
{
    if (str_contains($ruta, '&')) {
        [$ruta, $consulta] = explode('&', $ruta, 2);
        parse_str($consulta, $extra);
        $params = $extra + $params;
    }

    $partes = explode('-', $ruta);
    if (count($partes) > 1 && isset(RUTAS_PLURALES[$partes[0]])) {
        $partes[0] = RUTAS_PLURALES[$partes[0]];
    }
    $camino = implode('/', $partes);

    if (isset($params['id']) && ctype_digit((string) $params['id'])) {
        $camino .= '/' . $params['id'];
        unset($params['id']);
    }
    $consulta = http_build_query($params);   // omite los valores null
    return BASE_URL . '/' . $camino . ($consulta !== '' ? '?' . $consulta : '');
}

/**
 * Lee la ruta interna desde REQUEST_URI (inverso de url()). El id numérico final se deja en $_GET['id'],
 * así los controladores siguen leyendo $_GET['id'] como antes. Admite también enlaces antiguos ?ruta=.
 */
function rutaDesdeUri(): string
{
    if (isset($_GET['ruta'])) {
        return (string) $_GET['ruta'];
    }

    $camino = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (BASE_URL !== '' && str_starts_with($camino, BASE_URL)) {
        $camino = substr($camino, strlen(BASE_URL));
    }
    $camino = preg_replace('#^/index\.php#', '', $camino);
    $partes = array_values(array_filter(explode('/', $camino), 'strlen'));

    if (!$partes) {
        return estaLogueado() ? 'dashboard' : 'login';
    }
    foreach ($partes as $p) {
        if (!preg_match('/^[a-z0-9]+$/', $p)) {
            return '';   // caracteres no válidos: termina en 404
        }
    }
    if (count($partes) > 1 && ctype_digit(end($partes))) {
        $_GET['id'] = array_pop($partes);
    }
    $singular = array_search($partes[0], RUTAS_PLURALES, true);
    if (count($partes) > 1 && $singular !== false) {
        $partes[0] = $singular;
    }
    return implode('-', $partes);
}

// URL de un archivo de /public (css, js, imágenes)
function asset(string $archivo): string
{
    return BASE_URL . '/' . ltrim($archivo, '/');
}

// Redirige a una ruta del sistema (acepta 'ruta' o 'ruta&id=5')
function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

// Guarda un mensaje para mostrarlo en la siguiente página
function mensaje(string $texto, string $tipo = 'success'): void
{
    $_SESSION['mensaje'] = $texto;
    $_SESSION['tipo_mensaje'] = $tipo;
}

// Responde datos en JSON y termina (para búsquedas con fetch)
function responderJson($datos): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos);
    exit;
}

// ----- Paginación -----

// Registros por página por defecto en los listados
const POR_PAGINA = 15;

// Calcula la página actual (desde ?pagina=) y sus límites para un total de registros
function datosPaginacion(int $total, int $porPagina = POR_PAGINA): array
{
    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina = min(max(1, (int) ($_GET['pagina'] ?? 1)), $totalPaginas);

    $offset = ($pagina - 1) * $porPagina;

    return [
        'pagina'       => $pagina,
        'porPagina'    => $porPagina,
        'total'        => $total,
        'totalPaginas' => $totalPaginas,
        'offset'       => $offset,
        'desde'        => $offset + 1,                          // registros mostrados
        'hasta'        => min($offset + $porPagina, $total),
        'inicio'       => max(1, $pagina - 2),                  // ventana de 2 páginas a cada lado
        'fin'          => min($totalPaginas, $pagina + 2),
    ];
}

// URL de otra página conservando la ruta, el id y los filtros actuales
function urlPagina(int $pagina): string
{
    $params = $_GET;
    unset($params['ruta']);
    return url($_GET['ruta'] ?? 'dashboard', array_merge($params, ['pagina' => $pagina]));
}

// La consulta paginada (SQL) está en el modelo Paginador::consulta(); aquí solo el cálculo de páginas.

// ----- Auditoría -----

/**
 * Atajo para registrar una acción en la auditoría (el SQL está en el modelo Auditoria::registrar).
 * $accion: crear, editar, estado, anular, eliminar, login...  $modulo: ej. 'pacientes' o 'farmacia/lotes'.
 * $idUsuario: solo si aún no hay sesión (ej. login fallido); por defecto, el usuario en sesión.
 * Nunca interrumpe la operación principal: si falla, solo se registra en el log de PHP.
 */
function auditar(string $accion, string $modulo, ?int $idRegistro = null, $detalle = '', ?int $idUsuario = null): void
{
    global $conexion;
    try {
        (new Auditoria($conexion))->registrar($accion, $modulo, $idRegistro, $detalle, $idUsuario);
    } catch (Throwable $e) {
        error_log('Auditoría no registrada: ' . $e->getMessage());
    }
}

// ----- CSRF -----

// Token CSRF de la sesión (se crea la primera vez)
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Campo oculto con el token, para poner dentro de cada <form method="POST">
function campoCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// Indica si el token enviado por POST coincide con el de la sesión
function verificarCsrf(): bool
{
    $enviado = $_POST['csrf_token'] ?? '';
    return is_string($enviado) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $enviado);
}

/**
 * Botón que envía una acción por POST con token CSRF (reemplaza enlaces GET que cambian datos).
 * $datos: campos ocultos. $contenido: HTML del botón (no se escapa: usar solo texto fijo o e()).
 * $op: clase, confirmar (texto de data-confirmar), titulo, enLinea (true por defecto).
 */
function botonPost(string $ruta, array $datos, string $contenido, array $op = []): string
{
    $html = '<form method="POST" action="' . e(url($ruta)) . '" class="' . (($op['enLinea'] ?? true) ? 'd-inline' : 'm-0') . '">'
          . campoCsrf();
    foreach ($datos as $nombre => $valor) {
        $html .= '<input type="hidden" name="' . e($nombre) . '" value="' . e($valor) . '">';
    }
    $html .= '<button type="submit" class="' . e($op['clase'] ?? 'btn btn-sm btn-outline-secondary') . '"'
           . (!empty($op['titulo']) ? ' title="' . e($op['titulo']) . '" aria-label="' . e($op['titulo']) . '"' : '')
           . (!empty($op['confirmar']) ? ' data-confirmar="' . e($op['confirmar']) . '"' : '')
           . '>' . $contenido . '</button></form>';
    return $html;
}

// ----- Datos del formulario anterior (para volver al formulario sin perder lo escrito) -----

// Guarda lo enviado para mostrarlo en la siguiente petición (nunca contraseñas ni token)
function guardarAntiguo(array $datos): void
{
    $_SESSION['antiguo'] = array_filter(
        $datos,
        fn($clave) => !preg_match('/password|csrf/i', (string) $clave),
        ARRAY_FILTER_USE_KEY
    );
    $GLOBALS['antiguo_guardado'] = true;   // evita que el cierre de esta misma petición lo borre
}

// Indica si hay datos del formulario anterior
function hayAntiguo(): bool
{
    return isset($_SESSION['antiguo']);
}

// Valor anterior de un campo; si no hubo envío, $porDefecto (ej. el valor de la base)
function old(string $campo, $porDefecto = '')
{
    if (!hayAntiguo() || !array_key_exists($campo, $_SESSION['antiguo'])) {
        return $porDefecto;
    }
    return $_SESSION['antiguo'][$campo];
}

// Casillas: el navegador no envía las desmarcadas, así que si hubo envío y no está, estaba desmarcada
function oldCheck(string $campo, bool $porDefecto): bool
{
    return hayAntiguo() ? !empty($_SESSION['antiguo'][$campo]) : $porDefecto;
}

// Se llama al terminar cada petición: borra los datos anteriores ya mostrados
function limpiarAntiguo(bool $habiaAlInicio): void
{
    if ($habiaAlInicio && empty($GLOBALS['antiguo_guardado'])) {
        unset($_SESSION['antiguo']);
    }
}

// Vuelve al formulario con el error y lo que el usuario escribió
function volverConError(string $texto, string $ruta): void
{
    guardarAntiguo($_POST);
    mensaje($texto, 'error');
    redirigir($ruta);
}

/**
 * Mensaje claro para un error de base de datos al guardar.
 * $duplicados: nombre del índice único => mensaje (ej. 'dni' => 'Ese DNI ya está registrado.').
 */
function mensajeErrorBD(PDOException $e, array $duplicados, string $porDefecto): string
{
    // 1062 = valor repetido en un índice único; el mensaje trae el nombre del índice
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        if (preg_match("/for key '(?:[^'.]+\.)?([^']+)'/", $e->getMessage(), $m) && isset($duplicados[$m[1]])) {
            return $duplicados[$m[1]];
        }
        return 'Ya existe un registro con esos datos.';
    }
    error_log('Error al guardar: ' . $e->getMessage());
    return $porDefecto;
}

// Exige sesión y que el rol esté permitido
function requerirRol(array $roles): void
{
    if (!estaLogueado()) {
        redirigir('login');
    }
    if (!tieneRol($roles)) {
        mostrarError(403, 'No tienes permiso para entrar a esa sección.');
    }
}

// ===== A2 – Contraste (fórmula WCAG 2.1) =====
// Luminancia relativa de un color #rrggbb (0 = negro, 1 = blanco)
function luminancia(string $hex): float
{
    $hex = ltrim($hex, '#');
    $canales = array_map(fn($i) => hexdec(substr($hex, $i, 2)) / 255, [0, 2, 4]);
    $lin = array_map(fn($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $canales);
    return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
}

// Contraste del color frente al texto blanco (de 1 a 21; WCAG AA pide 4,5)
function contrasteConBlanco(string $hex): float
{
    return 1.05 / (luminancia($hex) + 0.05);
}

// Devuelve el color de texto (blanco o negro) que mejor se lee sobre ese fondo
function colorTexto(string $hex): string
{
    $l = luminancia($hex);
    return (1.05 / ($l + 0.05)) >= (($l + 0.05) / 0.05) ? '#fff' : '#000';
}