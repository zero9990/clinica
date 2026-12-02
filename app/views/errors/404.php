<?php
// 404: la ruta no existe
$codigo = 404;
$tituloError = 'Página no encontrada';
$icono = 'bi-signpost-split';
$mensaje = ($mensaje ?? '') !== '' ? $mensaje : 'La dirección que buscas no existe o fue movida.';
require __DIR__ . '/_plantilla.php';
