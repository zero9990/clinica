<?php
// Pestañas de Hospitalización: ruta => [texto, icono, prefijo de rutas que la marcan activa]
$pestanas = [
    'hospitalizacion'          => ['Mapa de camas', 'bi-grid-3x3-gap', 'hospitalizacion-mapa'],
    'hospitalizacion-ingresos' => ['Hospitalizados', 'bi-person-lines-fill', 'hospitalizacion-ingreso'],
];
// Infraestructura: solo el administrador
if (tieneRol(['Administrador'])) {
    $pestanas['hospitalizacion-areas'] = ['Áreas', 'bi-building', 'hospitalizacion-area'];
    $pestanas['hospitalizacion-habitaciones'] = ['Habitaciones', 'bi-door-closed', 'hospitalizacion-habitacion'];
    $pestanas['hospitalizacion-camas'] = ['Camas', 'bi-hospital', 'hospitalizacion-cama'];
}
require __DIR__ . '/../layouts/pestanas.php';
