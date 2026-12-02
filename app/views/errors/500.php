<?php
// 500: error interno (el detalle técnico queda en storage/logs)
$codigo = 500;
$tituloError = 'Error interno del servidor';
$icono = 'bi-exclamation-octagon';
$mensaje = ($mensaje ?? '') !== '' ? $mensaje : 'Ocurrió un error inesperado. Intenta nuevamente o contacta al administrador.';
require __DIR__ . '/_plantilla.php';
