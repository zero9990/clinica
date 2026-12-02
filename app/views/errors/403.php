<?php
// 403: sin permiso para la sección o módulo desactivado
$codigo = 403;
$tituloError = 'Acceso denegado';
$icono = 'bi-shield-lock';
$mensaje = ($mensaje ?? '') !== '' ? $mensaje : 'No tienes permiso para entrar a esta sección.';
require __DIR__ . '/_plantilla.php';
