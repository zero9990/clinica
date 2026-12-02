<?php
// Pestañas de Facturación: ruta => [texto, icono, prefijo de rutas que la marcan activa]
$pestanas = [
    'facturacion'         => ['Comprobantes', 'bi-receipt', 'facturacion-ver'],
    'facturacion-emitir'  => ['Emitir', 'bi-plus-square', 'facturacion-emitir'],
    'facturacion-caja'    => ['Caja del día', 'bi-cash-stack', 'facturacion-caja'],
];
// Catálogos: solo el administrador
if (tieneRol(['Administrador'])) {
    $pestanas['facturacion-metodos'] = ['Métodos de pago', 'bi-credit-card', 'facturacion-metodo'];
    $pestanas['facturacion-tipos'] = ['Tipos de comprobante', 'bi-file-earmark-text', 'facturacion-tipo'];
}
require __DIR__ . '/../layouts/pestanas.php';
