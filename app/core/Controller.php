<?php
// Clase base de todos los controladores: aquí va lo que antes estaba repetido en cada uno
abstract class Controller
{
    /**
     * Las acciones que guardan datos solo aceptan POST (formularios con token CSRF).
     * Si alguien entra por GET (ej. escribiendo la URL), vuelve a $rutaVolver sin hacer nada.
     */
    protected function soloPost(string $rutaVolver): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirigir($rutaVolver);
        }
    }
}
