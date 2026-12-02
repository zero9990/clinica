<?php
// Cargador propio del archivo .env (sin librerías externas).
// Formato: una variable por línea CLAVE=valor. Las líneas que empiezan con # son comentarios.
// Los valores pueden ir entre comillas simples o dobles (se quitan al leerlos).

function cargarEnv(string $archivo): void
{
    if (!is_file($archivo)) {
        http_response_code(500);
        exit('Falta el archivo .env. Copia .env.example como .env y completa los datos de conexión.');
    }

    foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
            continue;
        }
        [$clave, $valor] = array_map('trim', explode('=', $linea, 2));

        // Quita las comillas que envuelven el valor: "abc" o 'abc'
        $largo = strlen($valor);
        if ($largo >= 2 && in_array($valor[0], ['"', "'"], true) && $valor[$largo - 1] === $valor[0]) {
            $valor = substr($valor, 1, -1);
        }
        $_ENV[$clave] = $valor;
    }
}

// Lee una variable del .env (o el valor por defecto si no está definida)
function env(string $clave, ?string $defecto = null): ?string
{
    return $_ENV[$clave] ?? $defecto;
}
