<?php
// Pestañas de Farmacia: ruta => [texto, icono, prefijo de rutas que la marcan activa]
$pestanas = [
    'farmacia'                => ['Medicamentos', 'bi-capsule', 'farmacia-medicamento'],
    'farmacia-lotes'          => ['Lotes', 'bi-box-seam', 'farmacia-lote'],
    'farmacia-dispensaciones' => ['Dispensación', 'bi-bag-check', 'farmacia-dispens'],
    'farmacia-categorias'     => ['Categorías', 'bi-tags', 'farmacia-categori'],
    'farmacia-proveedores'    => ['Proveedores', 'bi-truck', 'farmacia-proveedor'],
];
require __DIR__ . '/../layouts/pestanas.php';
