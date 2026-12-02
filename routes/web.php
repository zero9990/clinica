<?php
// Router: los modelos y controladores los carga el autoloader (config/autoload.php)

// Ruta interna desde la URL limpia: /pacientes/editar/5 => 'paciente-editar' y $_GET['id'] = 5
$ruta = rutaDesdeUri();
$_GET['ruta'] = $ruta;   // la usan el menú, las pestañas y la paginación

// Rutas sin sesión
$rutasPublicas = ['login', 'login-procesar'];
if (!estaLogueado() && !in_array($ruta, $rutasPublicas, true)) {
    redirigir('login');
}

// CSRF: todo POST debe traer el token de la sesión (aplica a todos los controladores)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verificarCsrf()) {
    if (!estaLogueado()) {
        $_SESSION['error_login'] = 'La sesión expiró. Intenta nuevamente.';
        redirigir('login');
    }
    mensaje('La sesión expiró o la solicitud no es válida. Intenta nuevamente.', 'error');
    redirigir('dashboard');
}

// Acciones que cambian datos: solo por POST (nunca por un enlace GET)
if (preg_match('/-(estado|eliminar|quitar|anular|bloquear|llegada)$/', $ruta) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    mensaje('Acción no permitida.', 'error');
    redirigir('dashboard');
}

// Prefijo de la ruta => módulo (tabla modulos)
$prefijoModulo = [
    'paciente' => 'pacientes',          'pacientes' => 'pacientes',
    'medico' => 'medicos',              'medicos' => 'medicos',
    'especialidad' => 'especialidades', 'especialidades' => 'especialidades',
    'cita' => 'citas',                  'citas' => 'citas',
    'seguro' => 'seguros',              'seguros' => 'seguros',
    'triaje' => 'triaje',
    'farmacia' => 'farmacia',
    'historia' => 'historia',
    'facturacion' => 'facturacion',
    'hospitalizacion' => 'hospitalizacion',
    'auditoria' => 'auditoria',
    'horario' => 'horarios',            'horarios' => 'horarios',
];

// Bloquea rutas de módulos desactivados
$prefijo = explode('-', $ruta)[0];
if (isset($prefijoModulo[$prefijo]) && !moduloActivo($prefijoModulo[$prefijo])) {
    mostrarError(403, 'Este módulo no está disponible.');
}

// Controladores
$authController          = new AuthController($conexion);
$dashboardController     = new DashboardController($conexion);
$perfilController        = new PerfilController($conexion);
$usuarioController       = new UsuarioController($conexion);
$pacienteController      = new PacienteController($conexion);
$medicoController        = new MedicoController($conexion);
$especialidadController  = new EspecialidadController($conexion);
$citaController          = new CitaController($conexion);
$configuracionController = new ConfiguracionController($conexion);
$seguroController        = new SeguroController($conexion);
$detalleController       = new PacienteDetalleController($conexion);
$triajeController        = new TriajeController($conexion);
$categoriaMedController  = new CategoriaMedicamentoController($conexion);
$proveedorController     = new ProveedorController($conexion);
$medicamentoController   = new MedicamentoController($conexion);
$loteController          = new LoteController($conexion);
$dispensacionController  = new DispensacionController($conexion);
$historiaController      = new HistoriaClinicaController($conexion);
$consultaController      = new ConsultaController($conexion);
$diagnosticoController   = new DiagnosticoController($conexion);
$recetaController        = new RecetaController($conexion);
$comprobanteController   = new ComprobanteController($conexion);
$metodoPagoController    = new MetodoPagoController($conexion);
$tipoComprobanteCtrl     = new TipoComprobanteController($conexion);
$areaHospController      = new AreaHospitalizacionController($conexion);
$habitacionController    = new HabitacionController($conexion);
$camaController          = new CamaController($conexion);
$ingresoController       = new IngresoController($conexion);
$auditoriaController     = new AuditoriaController($conexion);
$horarioController       = new HorarioController($conexion);

switch ($ruta) {

    // Sesión
    case 'login':              $authController->mostrarLogin();   break;
    case 'login-procesar':     $authController->iniciarSesion();  break;
    case 'logout':             $authController->cerrarSesion();   break;

    // Panel
    case 'dashboard':          $dashboardController->index();     break;

    // Mi perfil (cualquier usuario con sesión)
    case 'perfil':             $perfilController->index();            break;
    case 'perfil-password':    $perfilController->cambiarPassword();  break;

    // Usuarios
    case 'usuarios':           $usuarioController->index();         break;
    case 'usuario-crear':      $usuarioController->crear();         break;
    case 'usuario-guardar':    $usuarioController->guardar();       break;
    case 'usuario-editar':     $usuarioController->editar();        break;
    case 'usuario-actualizar': $usuarioController->actualizar();    break;
    case 'usuario-estado':     $usuarioController->cambiarEstado(); break;

    // Pacientes
    case 'pacientes':           $pacienteController->index();         break;
    case 'paciente-crear':      $pacienteController->crear();         break;
    case 'paciente-guardar':    $pacienteController->guardar();       break;
    case 'paciente-editar':     $pacienteController->editar();        break;
    case 'paciente-actualizar': $pacienteController->actualizar();    break;
    case 'paciente-estado':     $pacienteController->cambiarEstado(); break;

    // Ficha del paciente (seguros y contactos)
    case 'paciente-ficha':            $detalleController->ver();             break;
    case 'paciente-seguro-agregar':   $detalleController->agregarSeguro();   break;
    case 'paciente-seguro-quitar':    $detalleController->quitarSeguro();    break;
    case 'paciente-contacto-agregar': $detalleController->agregarContacto(); break;
    case 'paciente-contacto-quitar':  $detalleController->quitarContacto();  break;

    // Seguros de salud
    case 'seguros':            $seguroController->index();         break;
    case 'seguro-crear':       $seguroController->crear();         break;
    case 'seguro-guardar':     $seguroController->guardar();       break;
    case 'seguro-editar':      $seguroController->editar();        break;
    case 'seguro-actualizar':  $seguroController->actualizar();    break;
    case 'seguro-estado':      $seguroController->cambiarEstado(); break;

    // Doctores
    case 'medicos':            $medicoController->index();         break;
    case 'medico-crear':       $medicoController->crear();         break;
    case 'medico-guardar':     $medicoController->guardar();       break;
    case 'medico-editar':      $medicoController->editar();        break;
    case 'medico-actualizar':  $medicoController->actualizar();    break;
    case 'medico-estado':      $medicoController->cambiarEstado(); break;

    // Especialidades
    case 'especialidades':          $especialidadController->index();         break;
    case 'especialidad-crear':      $especialidadController->crear();         break;
    case 'especialidad-guardar':    $especialidadController->guardar();       break;
    case 'especialidad-editar':     $especialidadController->editar();        break;
    case 'especialidad-actualizar': $especialidadController->actualizar();    break;
    case 'especialidad-estado':     $especialidadController->cambiarEstado(); break;

    // Citas
    case 'citas':              $citaController->index();         break;
    case 'cita-crear':         $citaController->crear();         break;
    case 'cita-guardar':       $citaController->guardar();       break;
    case 'cita-editar':        $citaController->editar();        break;
    case 'cita-actualizar':    $citaController->actualizar();    break;
    case 'cita-estado':        $citaController->cambiarEstado(); break;
    case 'cita-llegada':       $citaController->registrarLlegada(); break;
    case 'cita-calendario':    $citaController->calendario();     break;

    // Horarios de médicos
    case 'horarios':           $horarioController->index();         break;
    case 'horario-crear':      $horarioController->crear();         break;
    case 'horario-guardar':    $horarioController->guardar();       break;
    case 'horario-editar':     $horarioController->editar();        break;
    case 'horario-actualizar': $horarioController->actualizar();    break;
    case 'horario-estado':     $horarioController->cambiarEstado(); break;

    // Triaje
    case 'triaje':             $triajeController->index();     break;
    case 'triaje-registrar':   $triajeController->registrar(); break;
    case 'triaje-guardar':     $triajeController->guardar();   break;

    // Historia clínica: atención y consulta
    case 'historia':                                $consultaController->index();             break;
    case 'historia-consulta':                       $consultaController->atender();           break;
    case 'historia-consulta-guardar':               $consultaController->guardar();           break;
    case 'historia-consulta-diagnostico-agregar':   $consultaController->agregarDiagnostico(); break;
    case 'historia-consulta-diagnostico-quitar':    $consultaController->quitarDiagnostico(); break;
    case 'historia-cie10-buscar':                   $consultaController->buscarCie10();       break;

    // Historia clínica: historias por paciente
    case 'historia-pacientes':                      $historiaController->pacientes();           break;
    case 'historia-ver':                            $historiaController->ver();                 break;
    case 'historia-antecedentes-guardar':           $historiaController->guardarAntecedentes(); break;

    // Historia clínica: recetas
    case 'historia-receta-crear':                   $recetaController->crear();       break;
    case 'historia-receta-item-agregar':            $recetaController->agregarItem(); break;
    case 'historia-receta-item-quitar':             $recetaController->quitarItem();  break;
    case 'historia-receta-anular':                  $recetaController->anular();      break;
    case 'historia-receta-imprimir':                $recetaController->imprimir();    break;

    // Historia clínica: catálogo CIE-10
    case 'historia-diagnosticos':                   $diagnosticoController->index();         break;
    case 'historia-diagnostico-crear':              $diagnosticoController->crear();         break;
    case 'historia-diagnostico-guardar':            $diagnosticoController->guardar();       break;
    case 'historia-diagnostico-editar':             $diagnosticoController->editar();        break;
    case 'historia-diagnostico-actualizar':         $diagnosticoController->actualizar();    break;
    case 'historia-diagnostico-estado':             $diagnosticoController->cambiarEstado(); break;

    // Facturación: comprobantes y caja
    case 'facturacion':                      $comprobanteController->index();   break;
    case 'facturacion-emitir':               $comprobanteController->crear();   break;
    case 'facturacion-emitir-guardar':       $comprobanteController->guardar(); break;
    case 'facturacion-ver':                  $comprobanteController->ver();     break;
    case 'facturacion-anular':               $comprobanteController->anular();  break;
    case 'facturacion-caja':                 $comprobanteController->caja();    break;

    // Facturación: métodos de pago (administrador)
    case 'facturacion-metodos':              $metodoPagoController->index();         break;
    case 'facturacion-metodo-crear':         $metodoPagoController->crear();         break;
    case 'facturacion-metodo-guardar':       $metodoPagoController->guardar();       break;
    case 'facturacion-metodo-editar':        $metodoPagoController->editar();        break;
    case 'facturacion-metodo-actualizar':    $metodoPagoController->actualizar();    break;
    case 'facturacion-metodo-estado':        $metodoPagoController->cambiarEstado(); break;

    // Facturación: tipos de comprobante (administrador)
    case 'facturacion-tipos':                $tipoComprobanteCtrl->index();         break;
    case 'facturacion-tipo-crear':           $tipoComprobanteCtrl->crear();         break;
    case 'facturacion-tipo-guardar':         $tipoComprobanteCtrl->guardar();       break;
    case 'facturacion-tipo-editar':          $tipoComprobanteCtrl->editar();        break;
    case 'facturacion-tipo-actualizar':      $tipoComprobanteCtrl->actualizar();    break;
    case 'facturacion-tipo-estado':          $tipoComprobanteCtrl->cambiarEstado(); break;

    // Hospitalización: mapa, ingresos y altas
    case 'hospitalizacion':                       $camaController->mapa();           break;
    case 'hospitalizacion-cama-estado':           $camaController->cambiarEstado();  break;
    case 'hospitalizacion-ingresos':              $ingresoController->index();       break;
    case 'hospitalizacion-ingreso-crear':         $ingresoController->crear();       break;
    case 'hospitalizacion-ingreso-guardar':       $ingresoController->guardar();     break;
    case 'hospitalizacion-alta':                  $ingresoController->alta();        break;
    case 'hospitalizacion-alta-guardar':          $ingresoController->darAlta();     break;
    case 'hospitalizacion-cie10-buscar':          $ingresoController->buscarCie10(); break;

    // Hospitalización: áreas (administrador)
    case 'hospitalizacion-areas':                 $areaHospController->index();         break;
    case 'hospitalizacion-area-crear':            $areaHospController->crear();         break;
    case 'hospitalizacion-area-guardar':          $areaHospController->guardar();       break;
    case 'hospitalizacion-area-editar':           $areaHospController->editar();        break;
    case 'hospitalizacion-area-actualizar':       $areaHospController->actualizar();    break;
    case 'hospitalizacion-area-estado':           $areaHospController->cambiarEstado(); break;

    // Hospitalización: habitaciones (administrador)
    case 'hospitalizacion-habitaciones':          $habitacionController->index();         break;
    case 'hospitalizacion-habitacion-crear':      $habitacionController->crear();         break;
    case 'hospitalizacion-habitacion-guardar':    $habitacionController->guardar();       break;
    case 'hospitalizacion-habitacion-editar':     $habitacionController->editar();        break;
    case 'hospitalizacion-habitacion-actualizar': $habitacionController->actualizar();    break;
    case 'hospitalizacion-habitacion-estado':     $habitacionController->cambiarEstado(); break;

    // Hospitalización: camas (administrador)
    case 'hospitalizacion-camas':                 $camaController->index();      break;
    case 'hospitalizacion-cama-crear':            $camaController->crear();      break;
    case 'hospitalizacion-cama-guardar':          $camaController->guardar();    break;
    case 'hospitalizacion-cama-editar':           $camaController->editar();     break;
    case 'hospitalizacion-cama-actualizar':       $camaController->actualizar(); break;
    case 'hospitalizacion-cama-eliminar':         $camaController->eliminar();   break;

    // Farmacia: medicamentos (pantalla principal con alertas)
    case 'farmacia':                         $medicamentoController->index();         break;
    case 'farmacia-medicamento-crear':       $medicamentoController->crear();         break;
    case 'farmacia-medicamento-guardar':     $medicamentoController->guardar();       break;
    case 'farmacia-medicamento-editar':      $medicamentoController->editar();        break;
    case 'farmacia-medicamento-actualizar':  $medicamentoController->actualizar();    break;
    case 'farmacia-medicamento-estado':      $medicamentoController->cambiarEstado(); break;

    // Farmacia: lotes
    case 'farmacia-lotes':                   $loteController->index();      break;
    case 'farmacia-lote-crear':              $loteController->crear();      break;
    case 'farmacia-lote-guardar':            $loteController->guardar();    break;
    case 'farmacia-lote-editar':             $loteController->editar();     break;
    case 'farmacia-lote-actualizar':         $loteController->actualizar(); break;
    case 'farmacia-lote-bloquear':           $loteController->bloquear();   break;

    // Farmacia: dispensación
    case 'farmacia-dispensaciones':          $dispensacionController->index();   break;
    case 'farmacia-dispensar':               $dispensacionController->crear();   break;
    case 'farmacia-dispensar-guardar':       $dispensacionController->guardar(); break;

    // Farmacia: categorías
    case 'farmacia-categorias':              $categoriaMedController->index();         break;
    case 'farmacia-categoria-crear':         $categoriaMedController->crear();         break;
    case 'farmacia-categoria-guardar':       $categoriaMedController->guardar();       break;
    case 'farmacia-categoria-editar':        $categoriaMedController->editar();        break;
    case 'farmacia-categoria-actualizar':    $categoriaMedController->actualizar();    break;
    case 'farmacia-categoria-estado':        $categoriaMedController->cambiarEstado(); break;

    // Farmacia: proveedores
    case 'farmacia-proveedores':             $proveedorController->index();         break;
    case 'farmacia-proveedor-crear':         $proveedorController->crear();         break;
    case 'farmacia-proveedor-guardar':       $proveedorController->guardar();       break;
    case 'farmacia-proveedor-editar':        $proveedorController->editar();        break;
    case 'farmacia-proveedor-actualizar':    $proveedorController->actualizar();    break;
    case 'farmacia-proveedor-estado':        $proveedorController->cambiarEstado(); break;

    // Auditoría (solo administrador)
    case 'auditoria':              $auditoriaController->index();     break;

    // Configuración de la clínica
    case 'configuracion':          $configuracionController->index();   break;
    case 'configuracion-guardar':  $configuracionController->guardar(); break;

    default:
        mostrarError(404);
}