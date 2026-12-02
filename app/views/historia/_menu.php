<?php
// Pestañas de Historia clínica: ruta => [texto, icono, prefijo de rutas que la marcan activa]
$pestanas = [
    'historia'              => ['Atención', 'bi-clipboard2-pulse', 'historia-consulta'],
    'historia-pacientes'    => ['Historias', 'bi-folder2-open', 'historia-ver'],
    'historia-diagnosticos' => ['Diagnósticos CIE-10', 'bi-journal-medical', 'historia-diagnostico'],
];
require __DIR__ . '/../layouts/pestanas.php';
