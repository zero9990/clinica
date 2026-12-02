-- =====================================================================
-- SISTEMA DE GESTIÓN PARA UNA CLÍNICA — Script completo de la base de datos
-- Motor: MariaDB 10.4+ (XAMPP / aaPanel)   ·   Juego de caracteres: utf8mb4
--
-- Contiene: estructura (39 tablas), claves foráneas y datos de prueba.
--
-- CÓMO USARLO (phpMyAdmin):
--   1. Crear una base vacía (ej. clinica_db) con cotejamiento utf8mb4_unicode_ci.
--   2. Seleccionarla → pestaña "Importar" → elegir este archivo → Continuar.
--
-- ⚠ ATENCIÓN: borra (DROP) las tablas del sistema si ya existen.
--   Úsalo en una base NUEVA o vacía; nunca sobre una base con datos reales.
--
-- CREDENCIALES DE PRUEBA
--   Administrador:      usuario: admin       contraseña: Admin123*
--   Usuario normal:     usuario: recepcion   contraseña: Prueba123*   (rol Recepción)
--   Otros roles (misma contraseña Prueba123*):
--     medico (Médico) · enfermeria (Enfermería) · farmacia (Farmacéutico) · caja (Cajero)
--   Cambia estas contraseñas desde "Mi perfil" al pasar a producción.
--
-- Las fechas de las citas y lotes son relativas a CURDATE(): siempre hay
-- citas "de hoy" y lotes vigentes, sin importar el día en que se importe.
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

-- ---------------------------------------------------------------------
-- Limpieza (orden indiferente: las FK están desactivadas)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS
    auditoria, detalle_comprobante, comprobantes_pago, dispensacion_medicamentos,
    detalle_receta, recetas_medicas, consulta_diagnostico, consultas_medicas,
    triaje, ingresos_hospitalizacion, citas, historia_clinica, horarios_medicos,
    medico_especialidades, medicos, empleados, contactos_emergencia_paciente,
    paciente_seguros, pacientes, lotes_medicamentos, medicamentos,
    categorias_medicamentos, proveedores, camas, habitaciones, areas_hospitalizacion,
    diagnosticos, especialidades, estados_cita, metodos_pago, tipos_comprobante,
    tipo_documento, seguros_salud, rol_permisos, permisos, usuarios, roles,
    modulos, configuracion;

-- =====================================================================
-- 1. ESTRUCTURA
-- =====================================================================

-- ----- Seguridad y configuración -----

CREATE TABLE roles (
  id_rol      int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      varchar(50) NOT NULL,
  descripcion varchar(200) DEFAULT NULL,
  estado      tinyint(1) NOT NULL DEFAULT 1,
  created_at  timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id_rol),
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
  id_usuario        int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_rol            int(10) UNSIGNED NOT NULL,
  username          varchar(50) NOT NULL,
  nombres           varchar(80) NOT NULL DEFAULT '',
  apellidos         varchar(80) NOT NULL DEFAULT '',
  email             varchar(120) NOT NULL,
  telefono          varchar(20) DEFAULT NULL,
  password_hash     varchar(255) NOT NULL,
  ultimo_acceso     datetime DEFAULT NULL,
  intentos_fallidos tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta   datetime DEFAULT NULL,                  -- bloqueo tras 5 intentos fallidos
  estado            tinyint(1) NOT NULL DEFAULT 1,
  created_at        timestamp NOT NULL DEFAULT current_timestamp(),
  updated_at        timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id_usuario),
  UNIQUE KEY username (username),
  UNIQUE KEY email (email),
  KEY fk_usuarios_rol (id_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permisos (
  id_permiso  int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo      varchar(80) NOT NULL,
  nombre      varchar(100) NOT NULL,
  modulo      varchar(50) NOT NULL,
  descripcion varchar(200) DEFAULT NULL,
  PRIMARY KEY (id_permiso),
  UNIQUE KEY codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rol_permisos (
  id_rol     int(10) UNSIGNED NOT NULL,
  id_permiso int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (id_rol, id_permiso),
  KEY fk_rolperm_permiso (id_permiso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE configuracion (
  id_config            tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  nombre_clinica       varchar(120) NOT NULL DEFAULT 'Mi Clínica',
  logo                 varchar(255) DEFAULT NULL,
  ruc                  varchar(20) DEFAULT NULL,
  direccion            varchar(200) DEFAULT NULL,
  telefono             varchar(20) DEFAULT NULL,
  email                varchar(120) DEFAULT NULL,
  color_primario       varchar(7) NOT NULL DEFAULT '#0d6efd',
  moneda               varchar(5) NOT NULL DEFAULT 'S/',
  igv_porcentaje       decimal(5,2) NOT NULL DEFAULT 18.00,
  precios_incluyen_igv tinyint(1) NOT NULL DEFAULT 1,
  serie_factura        char(4) NOT NULL DEFAULT 'F001',
  serie_boleta         char(4) NOT NULL DEFAULT 'B001',
  updated_at           timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id_config),
  CONSTRAINT chk_config_unica CHECK (id_config = 1)        -- una sola fila
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE modulos (
  id_modulo int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo    varchar(30) NOT NULL,
  nombre    varchar(60) NOT NULL,
  icono     varchar(40) DEFAULT NULL,
  ruta      varchar(40) NOT NULL,
  orden     tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  es_nucleo tinyint(1) NOT NULL DEFAULT 0,                  -- 1 = no se puede desactivar
  estado    tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_modulo),
  UNIQUE KEY codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE auditoria (
  id_auditoria int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario   int(10) UNSIGNED DEFAULT NULL,
  accion       varchar(30) NOT NULL,                        -- crear, editar, estado, anular, login...
  modulo       varchar(60) NOT NULL,                        -- ej. pacientes o farmacia/lotes
  id_registro  int(10) UNSIGNED DEFAULT NULL,
  detalle      text DEFAULT NULL,                           -- texto o JSON (nunca contraseñas)
  ip           varchar(45) DEFAULT NULL,
  fecha        datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id_auditoria),
  KEY idx_auditoria_fecha (fecha),
  KEY idx_auditoria_usuario (id_usuario, fecha),
  KEY idx_auditoria_modulo (modulo, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----- Catálogos -----

CREATE TABLE tipo_documento (
  id_tipo_documento int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre            varchar(50) NOT NULL,
  abreviatura       varchar(10) NOT NULL,
  longitud          tinyint(3) UNSIGNED DEFAULT NULL,
  estado            tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_tipo_documento),
  UNIQUE KEY nombre (nombre),
  UNIQUE KEY abreviatura (abreviatura)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE especialidades (
  id_especialidad int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre          varchar(80) NOT NULL,
  descripcion     varchar(200) DEFAULT NULL,
  estado          tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_especialidad),
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE estados_cita (
  id_estado_cita int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre         varchar(30) NOT NULL,
  descripcion    varchar(100) DEFAULT NULL,
  color          varchar(7) DEFAULT NULL,
  PRIMARY KEY (id_estado_cita),
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE seguros_salud (
  id_seguro            int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre               varchar(100) NOT NULL,
  ruc                  char(11) DEFAULT NULL,
  tipo                 enum('EPS','SEGURO_PRIVADO','SIS','ESSALUD','PARTICULAR','CONVENIO') NOT NULL,
  telefono             varchar(20) DEFAULT NULL,
  email                varchar(120) DEFAULT NULL,
  cobertura_porcentaje decimal(5,2) NOT NULL DEFAULT 0.00,
  estado               tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_seguro),
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE diagnosticos (
  id_diagnostico int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_cie10   varchar(10) NOT NULL,
  descripcion    varchar(255) NOT NULL,
  capitulo       varchar(100) DEFAULT NULL,
  estado         tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_diagnostico),
  UNIQUE KEY codigo_cie10 (codigo_cie10),
  FULLTEXT KEY ft_diag_desc (descripcion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metodos_pago (
  id_metodo_pago      int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre              varchar(40) NOT NULL,
  requiere_referencia tinyint(1) NOT NULL DEFAULT 0,
  estado              tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_metodo_pago),
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipos_comprobante (
  id_tipo_comprobante int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_sunat        char(2) NOT NULL,
  nombre              varchar(40) NOT NULL,
  serie_prefijo       char(1) NOT NULL,
  estado              tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_tipo_comprobante),
  UNIQUE KEY codigo_sunat (codigo_sunat),
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----- Personas -----

CREATE TABLE empleados (
  id_empleado      int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario       int(10) UNSIGNED DEFAULT NULL,           -- usuario con que entra al sistema
  dni              char(8) NOT NULL,
  nombres          varchar(80) NOT NULL,
  apellido_paterno varchar(60) NOT NULL,
  apellido_materno varchar(60) DEFAULT NULL,
  fecha_nacimiento date DEFAULT NULL,
  sexo             enum('M','F') DEFAULT NULL,
  telefono         varchar(20) DEFAULT NULL,
  email            varchar(120) DEFAULT NULL,
  direccion        varchar(200) DEFAULT NULL,
  cargo            varchar(80) NOT NULL,
  fecha_ingreso    date NOT NULL,
  fecha_cese       date DEFAULT NULL,
  estado           tinyint(1) NOT NULL DEFAULT 1,
  created_at       timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id_empleado),
  UNIQUE KEY dni (dni),
  UNIQUE KEY id_usuario (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medicos (
  id_medico     int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_empleado   int(10) UNSIGNED NOT NULL,
  cmp           varchar(10) NOT NULL,
  rne           varchar(10) DEFAULT NULL,
  firma_digital varchar(255) DEFAULT NULL,
  sello         varchar(255) DEFAULT NULL,
  estado        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_medico),
  UNIQUE KEY id_empleado (id_empleado),
  UNIQUE KEY cmp (cmp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medico_especialidades (
  id_medico       int(10) UNSIGNED NOT NULL,
  id_especialidad int(10) UNSIGNED NOT NULL,
  es_principal    tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_medico, id_especialidad),
  KEY fk_medesp_especialidad (id_especialidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE horarios_medicos (
  id_horario        int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_medico         int(10) UNSIGNED NOT NULL,
  dia_semana        tinyint(3) UNSIGNED NOT NULL,           -- 1 = lunes ... 7 = domingo
  hora_inicio       time NOT NULL,
  hora_fin          time NOT NULL,
  duracion_cita_min smallint(5) UNSIGNED NOT NULL DEFAULT 20,
  consultorio       varchar(30) DEFAULT NULL,
  estado            tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_horario),
  KEY idx_horarios_medico_dia (id_medico, dia_semana),
  CONSTRAINT chk_horario_dia CHECK (dia_semana BETWEEN 1 AND 7),
  CONSTRAINT chk_horario_horas CHECK (hora_fin > hora_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pacientes (
  id_paciente       int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario        int(10) UNSIGNED DEFAULT NULL,
  id_tipo_documento int(10) UNSIGNED NOT NULL,
  numero_documento  varchar(20) NOT NULL,
  nombres           varchar(80) NOT NULL,
  apellido_paterno  varchar(60) NOT NULL,
  apellido_materno  varchar(60) DEFAULT NULL,
  fecha_nacimiento  date NOT NULL,
  sexo              enum('M','F') NOT NULL,
  estado_civil      enum('SOLTERO','CASADO','CONVIVIENTE','DIVORCIADO','VIUDO') DEFAULT NULL,
  grupo_sanguineo   enum('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
  telefono          varchar(20) DEFAULT NULL,
  email             varchar(120) DEFAULT NULL,
  direccion         varchar(200) DEFAULT NULL,
  distrito          varchar(80) DEFAULT NULL,
  provincia         varchar(80) DEFAULT NULL,
  departamento      varchar(80) DEFAULT NULL,
  ocupacion         varchar(80) DEFAULT NULL,
  estado            tinyint(1) NOT NULL DEFAULT 1,
  created_at        timestamp NOT NULL DEFAULT current_timestamp(),
  updated_at        timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id_paciente),
  UNIQUE KEY uq_paciente_documento (id_tipo_documento, numero_documento),
  UNIQUE KEY id_usuario (id_usuario),
  KEY idx_paciente_apellidos (apellido_paterno, apellido_materno, nombres)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE paciente_seguros (
  id_paciente_seguro int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_paciente        int(10) UNSIGNED NOT NULL,
  id_seguro          int(10) UNSIGNED NOT NULL,
  numero_poliza      varchar(40) NOT NULL,
  titular            varchar(150) DEFAULT NULL,
  fecha_inicio       date NOT NULL,
  fecha_fin          date DEFAULT NULL,
  estado             tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_paciente_seguro),
  UNIQUE KEY uq_paciente_poliza (id_seguro, numero_poliza),
  KEY fk_pacseg_paciente (id_paciente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contactos_emergencia_paciente (
  id_contacto      int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_paciente      int(10) UNSIGNED NOT NULL,
  nombre_completo  varchar(150) NOT NULL,
  parentesco       varchar(40) NOT NULL,
  telefono         varchar(20) NOT NULL,
  telefono_alterno varchar(20) DEFAULT NULL,
  direccion        varchar(200) DEFAULT NULL,
  PRIMARY KEY (id_contacto),
  KEY fk_contacto_paciente (id_paciente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----- Citas, triaje e historia clínica -----

CREATE TABLE citas (
  id_cita             int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_paciente         int(10) UNSIGNED NOT NULL,
  id_medico           int(10) UNSIGNED NOT NULL,
  id_especialidad     int(10) UNSIGNED NOT NULL,
  id_estado_cita      int(10) UNSIGNED NOT NULL,
  id_paciente_seguro  int(10) UNSIGNED DEFAULT NULL,
  id_usuario_registro int(10) UNSIGNED NOT NULL,
  fecha_cita          date NOT NULL,
  hora_inicio         time NOT NULL,
  hora_fin            time NOT NULL,
  motivo              varchar(255) DEFAULT NULL,
  observaciones       varchar(255) DEFAULT NULL,
  created_at          timestamp NOT NULL DEFAULT current_timestamp(),
  updated_at          timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (id_cita),
  KEY idx_cita_medico_horario (id_medico, fecha_cita, hora_inicio),
  KEY idx_cita_paciente (id_paciente, fecha_cita),
  KEY fk_citas_especialidad (id_especialidad),
  KEY fk_citas_estado (id_estado_cita),
  KEY fk_citas_pacseguro (id_paciente_seguro),
  KEY fk_citas_usuario (id_usuario_registro),
  CONSTRAINT chk_cita_horas CHECK (hora_fin > hora_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE triaje (
  id_triaje               int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_cita                 int(10) UNSIGNED NOT NULL,
  id_empleado             int(10) UNSIGNED NOT NULL,
  fecha_hora              datetime NOT NULL DEFAULT current_timestamp(),
  peso_kg                 decimal(5,2) DEFAULT NULL,
  talla_cm                decimal(5,2) DEFAULT NULL,
  imc                     decimal(5,2) DEFAULT NULL,
  temperatura_c           decimal(4,1) DEFAULT NULL,
  presion_sistolica       smallint(5) UNSIGNED DEFAULT NULL,
  presion_diastolica      smallint(5) UNSIGNED DEFAULT NULL,
  frecuencia_cardiaca     smallint(5) UNSIGNED DEFAULT NULL,
  frecuencia_respiratoria smallint(5) UNSIGNED DEFAULT NULL,
  saturacion_o2           tinyint(3) UNSIGNED DEFAULT NULL,
  nivel_prioridad         enum('I','II','III','IV','V') DEFAULT NULL,
  observaciones           varchar(255) DEFAULT NULL,
  PRIMARY KEY (id_triaje),
  UNIQUE KEY id_cita (id_cita),
  KEY fk_triaje_empleado (id_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historia_clinica (
  id_historia              int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_paciente              int(10) UNSIGNED NOT NULL,
  numero_historia          varchar(20) NOT NULL,
  fecha_apertura           date NOT NULL DEFAULT curdate(),
  antecedentes_personales  text DEFAULT NULL,
  antecedentes_familiares  text DEFAULT NULL,
  antecedentes_quirurgicos text DEFAULT NULL,
  alergias                 text DEFAULT NULL,
  medicacion_habitual      text DEFAULT NULL,
  habitos_nocivos          text DEFAULT NULL,
  observaciones            text DEFAULT NULL,
  estado                   tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_historia),
  UNIQUE KEY id_paciente (id_paciente),
  UNIQUE KEY numero_historia (numero_historia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE consultas_medicas (
  id_consulta      int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_historia      int(10) UNSIGNED NOT NULL,
  id_cita          int(10) UNSIGNED DEFAULT NULL,
  id_medico        int(10) UNSIGNED NOT NULL,
  fecha_hora       datetime NOT NULL DEFAULT current_timestamp(),
  motivo_consulta  text NOT NULL,
  anamnesis        text DEFAULT NULL,
  examen_fisico    text DEFAULT NULL,
  evolucion        text DEFAULT NULL,
  plan_tratamiento text DEFAULT NULL,
  indicaciones     text DEFAULT NULL,
  proxima_cita     date DEFAULT NULL,
  created_at       timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id_consulta),
  UNIQUE KEY id_cita (id_cita),
  KEY idx_consulta_historia (id_historia, fecha_hora),
  KEY fk_consulta_medico (id_medico)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE consulta_diagnostico (
  id_consulta    int(10) UNSIGNED NOT NULL,
  id_diagnostico int(10) UNSIGNED NOT NULL,
  tipo           enum('PRESUNTIVO','DEFINITIVO','REPETIDO') NOT NULL DEFAULT 'PRESUNTIVO',
  es_principal   tinyint(1) NOT NULL DEFAULT 0,
  observacion    varchar(255) DEFAULT NULL,
  PRIMARY KEY (id_consulta, id_diagnostico),
  KEY fk_consdiag_diagnostico (id_diagnostico)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recetas_medicas (
  id_receta              int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_consulta            int(10) UNSIGNED NOT NULL,
  numero_receta          varchar(20) NOT NULL,
  fecha_emision          date NOT NULL DEFAULT curdate(),
  vigencia_dias          smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  indicaciones_generales text DEFAULT NULL,
  estado                 enum('EMITIDA','DISPENSADA_PARCIAL','DISPENSADA','ANULADA') NOT NULL DEFAULT 'EMITIDA',
  PRIMARY KEY (id_receta),
  UNIQUE KEY numero_receta (numero_receta),
  KEY fk_receta_consulta (id_consulta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detalle_receta (
  id_detalle_receta  int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_receta          int(10) UNSIGNED NOT NULL,
  id_medicamento     int(10) UNSIGNED NOT NULL,
  dosis              varchar(60) NOT NULL,
  via_administracion varchar(40) DEFAULT NULL,
  frecuencia         varchar(60) NOT NULL,
  duracion_dias      smallint(5) UNSIGNED NOT NULL,
  cantidad_total     int(10) UNSIGNED NOT NULL,
  indicaciones       varchar(255) DEFAULT NULL,
  PRIMARY KEY (id_detalle_receta),
  KEY fk_detreceta_receta (id_receta),
  KEY fk_detreceta_medicamento (id_medicamento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----- Farmacia -----

CREATE TABLE categorias_medicamentos (
  id_categoria int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre       varchar(80) NOT NULL,
  descripcion  varchar(200) DEFAULT NULL,
  estado       tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_categoria),
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE proveedores (
  id_proveedor int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  ruc          char(11) NOT NULL,
  razon_social varchar(150) NOT NULL,
  contacto     varchar(100) DEFAULT NULL,
  telefono     varchar(20) DEFAULT NULL,
  email        varchar(120) DEFAULT NULL,
  direccion    varchar(200) DEFAULT NULL,
  estado       tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_proveedor),
  UNIQUE KEY ruc (ruc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medicamentos (
  id_medicamento     int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_categoria       int(10) UNSIGNED NOT NULL,
  codigo             varchar(30) NOT NULL,
  nombre_comercial   varchar(120) NOT NULL,
  principio_activo   varchar(120) NOT NULL,
  concentracion      varchar(40) DEFAULT NULL,
  forma_farmaceutica varchar(40) DEFAULT NULL,
  presentacion       varchar(60) DEFAULT NULL,
  laboratorio        varchar(100) DEFAULT NULL,
  precio_venta       decimal(10,2) NOT NULL DEFAULT 0.00,
  stock_minimo       int(10) UNSIGNED NOT NULL DEFAULT 10,
  requiere_receta    tinyint(1) NOT NULL DEFAULT 0,
  estado             tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_medicamento),
  UNIQUE KEY codigo (codigo),
  KEY idx_medic_nombre (nombre_comercial),
  KEY idx_medic_activo (principio_activo),
  KEY fk_medic_categoria (id_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lotes_medicamentos (
  id_lote           int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_medicamento    int(10) UNSIGNED NOT NULL,
  id_proveedor      int(10) UNSIGNED NOT NULL,
  numero_lote       varchar(40) NOT NULL,
  fecha_ingreso     date NOT NULL DEFAULT curdate(),
  fecha_vencimiento date NOT NULL,
  cantidad_inicial  int(10) UNSIGNED NOT NULL,
  stock_actual      int(10) UNSIGNED NOT NULL,
  precio_compra     decimal(10,2) NOT NULL,
  estado            enum('DISPONIBLE','AGOTADO','VENCIDO','BLOQUEADO') NOT NULL DEFAULT 'DISPONIBLE',
  PRIMARY KEY (id_lote),
  UNIQUE KEY uq_lote (id_medicamento, numero_lote),
  KEY idx_lote_vencimiento (fecha_vencimiento),
  KEY fk_lote_proveedor (id_proveedor),
  CONSTRAINT chk_lote_stock CHECK (stock_actual <= cantidad_inicial)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dispensacion_medicamentos (
  id_dispensacion   int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_paciente       int(10) UNSIGNED NOT NULL,
  id_lote           int(10) UNSIGNED NOT NULL,
  id_detalle_receta int(10) UNSIGNED DEFAULT NULL,
  id_usuario        int(10) UNSIGNED NOT NULL,
  fecha_hora        datetime NOT NULL DEFAULT current_timestamp(),
  cantidad          int(10) UNSIGNED NOT NULL,
  precio_unitario   decimal(10,2) NOT NULL,
  tipo              enum('VENTA','ENTREGA_HOSPITALIZADO','CORTESIA') NOT NULL DEFAULT 'VENTA',
  observaciones     varchar(255) DEFAULT NULL,
  PRIMARY KEY (id_dispensacion),
  KEY idx_disp_paciente (id_paciente, fecha_hora),
  KEY fk_disp_lote (id_lote),
  KEY fk_disp_detreceta (id_detalle_receta),
  KEY fk_disp_usuario (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----- Facturación -----

CREATE TABLE comprobantes_pago (
  id_comprobante       int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_tipo_comprobante  int(10) UNSIGNED NOT NULL,
  id_paciente          int(10) UNSIGNED NOT NULL,
  id_metodo_pago       int(10) UNSIGNED NOT NULL,
  id_usuario           int(10) UNSIGNED NOT NULL,
  id_cita              int(10) UNSIGNED DEFAULT NULL,
  serie                char(4) NOT NULL,
  numero               int(10) UNSIGNED NOT NULL,
  fecha_emision        datetime NOT NULL DEFAULT current_timestamp(),
  ruc_cliente          char(11) DEFAULT NULL,
  razon_social_cliente varchar(150) DEFAULT NULL,
  referencia_pago      varchar(50) DEFAULT NULL,
  subtotal             decimal(12,2) NOT NULL DEFAULT 0.00,
  igv                  decimal(12,2) NOT NULL DEFAULT 0.00,
  descuento            decimal(12,2) NOT NULL DEFAULT 0.00,
  total                decimal(12,2) NOT NULL DEFAULT 0.00,
  estado               enum('EMITIDO','ANULADO','PENDIENTE') NOT NULL DEFAULT 'EMITIDO',
  PRIMARY KEY (id_comprobante),
  UNIQUE KEY uq_comprobante (id_tipo_comprobante, serie, numero),
  KEY idx_comp_paciente (id_paciente, fecha_emision),
  KEY fk_comp_metodo (id_metodo_pago),
  KEY fk_comp_usuario (id_usuario),
  KEY fk_comp_cita (id_cita)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detalle_comprobante (
  id_detalle      int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_comprobante  int(10) UNSIGNED NOT NULL,
  tipo_item       enum('CONSULTA','MEDICAMENTO','PROCEDIMIENTO','HOSPITALIZACION','OTRO') NOT NULL,
  id_dispensacion int(10) UNSIGNED DEFAULT NULL,
  descripcion     varchar(200) NOT NULL,
  cantidad        decimal(10,2) NOT NULL DEFAULT 1.00,
  precio_unitario decimal(10,2) NOT NULL,
  descuento       decimal(10,2) NOT NULL DEFAULT 0.00,
  subtotal        decimal(12,2) NOT NULL,
  PRIMARY KEY (id_detalle),
  KEY fk_detcomp_comprobante (id_comprobante),
  KEY fk_detcomp_dispensacion (id_dispensacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----- Hospitalización -----

CREATE TABLE areas_hospitalizacion (
  id_area     int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      varchar(60) NOT NULL,
  piso        tinyint(4) DEFAULT NULL,
  descripcion varchar(200) DEFAULT NULL,
  estado      tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_area),
  UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE habitaciones (
  id_habitacion int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_area       int(10) UNSIGNED NOT NULL,
  numero        varchar(10) NOT NULL,
  tipo          enum('INDIVIDUAL','DOBLE','MULTIPLE','AISLAMIENTO') NOT NULL DEFAULT 'INDIVIDUAL',
  capacidad     tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  tarifa_dia    decimal(10,2) NOT NULL DEFAULT 0.00,
  estado        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_habitacion),
  UNIQUE KEY uq_habitacion (id_area, numero)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE camas (
  id_cama       int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_habitacion int(10) UNSIGNED NOT NULL,
  codigo        varchar(10) NOT NULL,
  estado        enum('DISPONIBLE','OCUPADA','MANTENIMIENTO','LIMPIEZA','RESERVADA') NOT NULL DEFAULT 'DISPONIBLE',
  PRIMARY KEY (id_cama),
  UNIQUE KEY uq_cama (id_habitacion, codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ingresos_hospitalizacion (
  id_ingreso             int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_paciente            int(10) UNSIGNED NOT NULL,
  id_cama                int(10) UNSIGNED NOT NULL,
  id_medico              int(10) UNSIGNED NOT NULL,
  id_diagnostico_ingreso int(10) UNSIGNED DEFAULT NULL,
  id_usuario_registro    int(10) UNSIGNED NOT NULL,
  fecha_ingreso          datetime NOT NULL DEFAULT current_timestamp(),
  fecha_alta             datetime DEFAULT NULL,
  motivo_ingreso         varchar(255) NOT NULL,
  tipo_alta              enum('MEJORADO','REFERIDO','VOLUNTARIA','FALLECIDO') DEFAULT NULL,
  observaciones          text DEFAULT NULL,
  estado                 enum('INTERNADO','ALTA','TRANSFERIDO') NOT NULL DEFAULT 'INTERNADO',
  PRIMARY KEY (id_ingreso),
  KEY idx_ingreso_paciente (id_paciente, fecha_ingreso),
  KEY idx_ingreso_estado (estado),
  KEY fk_ingreso_cama (id_cama),
  KEY fk_ingreso_medico (id_medico),
  KEY fk_ingreso_diagnostico (id_diagnostico_ingreso),
  KEY fk_ingreso_usuario (id_usuario_registro),
  CONSTRAINT chk_ingreso_alta CHECK (fecha_alta IS NULL OR fecha_alta >= fecha_ingreso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 2. CLAVES FORÁNEAS
-- =====================================================================

ALTER TABLE usuarios
  ADD CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol) REFERENCES roles (id_rol) ON UPDATE CASCADE;

ALTER TABLE rol_permisos
  ADD CONSTRAINT fk_rolperm_permiso FOREIGN KEY (id_permiso) REFERENCES permisos (id_permiso) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_rolperm_rol     FOREIGN KEY (id_rol)     REFERENCES roles (id_rol)        ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE auditoria
  ADD CONSTRAINT fk_auditoria_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE empleados
  ADD CONSTRAINT fk_empleados_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE medicos
  ADD CONSTRAINT fk_medicos_empleado FOREIGN KEY (id_empleado) REFERENCES empleados (id_empleado) ON UPDATE CASCADE;

ALTER TABLE medico_especialidades
  ADD CONSTRAINT fk_medesp_especialidad FOREIGN KEY (id_especialidad) REFERENCES especialidades (id_especialidad) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_medesp_medico       FOREIGN KEY (id_medico)       REFERENCES medicos (id_medico)             ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE horarios_medicos
  ADD CONSTRAINT fk_horarios_medico FOREIGN KEY (id_medico) REFERENCES medicos (id_medico) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE pacientes
  ADD CONSTRAINT fk_pacientes_tipodoc FOREIGN KEY (id_tipo_documento) REFERENCES tipo_documento (id_tipo_documento) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_pacientes_usuario FOREIGN KEY (id_usuario)        REFERENCES usuarios (id_usuario)              ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE paciente_seguros
  ADD CONSTRAINT fk_pacseg_paciente FOREIGN KEY (id_paciente) REFERENCES pacientes (id_paciente)   ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_pacseg_seguro   FOREIGN KEY (id_seguro)   REFERENCES seguros_salud (id_seguro) ON UPDATE CASCADE;

ALTER TABLE contactos_emergencia_paciente
  ADD CONSTRAINT fk_contacto_paciente FOREIGN KEY (id_paciente) REFERENCES pacientes (id_paciente) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE citas
  ADD CONSTRAINT fk_citas_especialidad FOREIGN KEY (id_especialidad)     REFERENCES especialidades (id_especialidad)        ON UPDATE CASCADE,
  ADD CONSTRAINT fk_citas_estado       FOREIGN KEY (id_estado_cita)      REFERENCES estados_cita (id_estado_cita)           ON UPDATE CASCADE,
  ADD CONSTRAINT fk_citas_medico       FOREIGN KEY (id_medico)           REFERENCES medicos (id_medico)                     ON UPDATE CASCADE,
  ADD CONSTRAINT fk_citas_paciente     FOREIGN KEY (id_paciente)         REFERENCES pacientes (id_paciente)                 ON UPDATE CASCADE,
  ADD CONSTRAINT fk_citas_pacseguro    FOREIGN KEY (id_paciente_seguro)  REFERENCES paciente_seguros (id_paciente_seguro)   ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_citas_usuario      FOREIGN KEY (id_usuario_registro) REFERENCES usuarios (id_usuario)                   ON UPDATE CASCADE;

ALTER TABLE triaje
  ADD CONSTRAINT fk_triaje_cita     FOREIGN KEY (id_cita)     REFERENCES citas (id_cita)         ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_triaje_empleado FOREIGN KEY (id_empleado) REFERENCES empleados (id_empleado) ON UPDATE CASCADE;

ALTER TABLE historia_clinica
  ADD CONSTRAINT fk_historia_paciente FOREIGN KEY (id_paciente) REFERENCES pacientes (id_paciente) ON UPDATE CASCADE;

ALTER TABLE consultas_medicas
  ADD CONSTRAINT fk_consulta_cita     FOREIGN KEY (id_cita)     REFERENCES citas (id_cita)                ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_consulta_historia FOREIGN KEY (id_historia) REFERENCES historia_clinica (id_historia) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_consulta_medico   FOREIGN KEY (id_medico)   REFERENCES medicos (id_medico)            ON UPDATE CASCADE;

ALTER TABLE consulta_diagnostico
  ADD CONSTRAINT fk_consdiag_consulta    FOREIGN KEY (id_consulta)    REFERENCES consultas_medicas (id_consulta) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_consdiag_diagnostico FOREIGN KEY (id_diagnostico) REFERENCES diagnosticos (id_diagnostico)   ON UPDATE CASCADE;

ALTER TABLE recetas_medicas
  ADD CONSTRAINT fk_receta_consulta FOREIGN KEY (id_consulta) REFERENCES consultas_medicas (id_consulta) ON UPDATE CASCADE;

ALTER TABLE detalle_receta
  ADD CONSTRAINT fk_detreceta_medicamento FOREIGN KEY (id_medicamento) REFERENCES medicamentos (id_medicamento) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_detreceta_receta      FOREIGN KEY (id_receta)      REFERENCES recetas_medicas (id_receta)   ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE medicamentos
  ADD CONSTRAINT fk_medic_categoria FOREIGN KEY (id_categoria) REFERENCES categorias_medicamentos (id_categoria) ON UPDATE CASCADE;

ALTER TABLE lotes_medicamentos
  ADD CONSTRAINT fk_lote_medicamento FOREIGN KEY (id_medicamento) REFERENCES medicamentos (id_medicamento) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_lote_proveedor   FOREIGN KEY (id_proveedor)   REFERENCES proveedores (id_proveedor)   ON UPDATE CASCADE;

ALTER TABLE dispensacion_medicamentos
  ADD CONSTRAINT fk_disp_detreceta FOREIGN KEY (id_detalle_receta) REFERENCES detalle_receta (id_detalle_receta) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_disp_lote      FOREIGN KEY (id_lote)           REFERENCES lotes_medicamentos (id_lote)       ON UPDATE CASCADE,
  ADD CONSTRAINT fk_disp_paciente  FOREIGN KEY (id_paciente)       REFERENCES pacientes (id_paciente)            ON UPDATE CASCADE,
  ADD CONSTRAINT fk_disp_usuario   FOREIGN KEY (id_usuario)        REFERENCES usuarios (id_usuario)              ON UPDATE CASCADE;

ALTER TABLE comprobantes_pago
  ADD CONSTRAINT fk_comp_cita     FOREIGN KEY (id_cita)             REFERENCES citas (id_cita)                         ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_comp_metodo   FOREIGN KEY (id_metodo_pago)      REFERENCES metodos_pago (id_metodo_pago)           ON UPDATE CASCADE,
  ADD CONSTRAINT fk_comp_paciente FOREIGN KEY (id_paciente)         REFERENCES pacientes (id_paciente)                 ON UPDATE CASCADE,
  ADD CONSTRAINT fk_comp_tipo     FOREIGN KEY (id_tipo_comprobante) REFERENCES tipos_comprobante (id_tipo_comprobante) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_comp_usuario  FOREIGN KEY (id_usuario)          REFERENCES usuarios (id_usuario)                   ON UPDATE CASCADE;

ALTER TABLE detalle_comprobante
  ADD CONSTRAINT fk_detcomp_comprobante  FOREIGN KEY (id_comprobante)  REFERENCES comprobantes_pago (id_comprobante)          ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_detcomp_dispensacion FOREIGN KEY (id_dispensacion) REFERENCES dispensacion_medicamentos (id_dispensacion) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE habitaciones
  ADD CONSTRAINT fk_hab_area FOREIGN KEY (id_area) REFERENCES areas_hospitalizacion (id_area) ON UPDATE CASCADE;

ALTER TABLE camas
  ADD CONSTRAINT fk_cama_habitacion FOREIGN KEY (id_habitacion) REFERENCES habitaciones (id_habitacion) ON UPDATE CASCADE;

ALTER TABLE ingresos_hospitalizacion
  ADD CONSTRAINT fk_ingreso_cama        FOREIGN KEY (id_cama)                REFERENCES camas (id_cama)               ON UPDATE CASCADE,
  ADD CONSTRAINT fk_ingreso_diagnostico FOREIGN KEY (id_diagnostico_ingreso) REFERENCES diagnosticos (id_diagnostico) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_ingreso_medico      FOREIGN KEY (id_medico)              REFERENCES medicos (id_medico)           ON UPDATE CASCADE,
  ADD CONSTRAINT fk_ingreso_paciente    FOREIGN KEY (id_paciente)            REFERENCES pacientes (id_paciente)       ON UPDATE CASCADE,
  ADD CONSTRAINT fk_ingreso_usuario     FOREIGN KEY (id_usuario_registro)    REFERENCES usuarios (id_usuario)         ON UPDATE CASCADE;

-- =====================================================================
-- 3. DATOS INICIALES Y DE PRUEBA
-- =====================================================================

-- ----- Configuración de la clínica (una sola fila) -----
INSERT INTO configuracion (id_config, nombre_clinica, logo, ruc, direccion, telefono, email, color_primario,
                           moneda, igv_porcentaje, precios_incluyen_igv, serie_factura, serie_boleta) VALUES
(1, 'Clínica Demo', NULL, '20601234567', 'Av. Principal 123, Lima', '01 234 5678', 'contacto@clinica.test', '#0d6efd',
 'S/', 18.00, 1, 'F001', 'B001');

-- ----- Módulos del menú (es_nucleo = 1: no se pueden desactivar) -----
INSERT INTO modulos (id_modulo, codigo, nombre, icono, ruta, orden, es_nucleo, estado) VALUES
(1,  'dashboard',       'Inicio',           'bi-speedometer2',     'dashboard',       1,  1, 1),
(2,  'pacientes',       'Pacientes',        'bi-people',           'pacientes',       2,  0, 1),
(3,  'medicos',         'Doctores',         'bi-person-badge',     'medicos',         3,  0, 1),
(4,  'horarios',        'Horarios',         'bi-clock',            'horarios',        4,  0, 1),
(5,  'especialidades',  'Especialidades',   'bi-bookmark-heart',   'especialidades',  5,  0, 1),
(6,  'citas',           'Citas',            'bi-calendar-check',   'citas',           6,  0, 1),
(7,  'triaje',          'Triaje',           'bi-heart-pulse',      'triaje',          7,  0, 1),
(8,  'historia',        'Historia clínica', 'bi-clipboard2-pulse', 'historia',        8,  0, 1),
(9,  'farmacia',        'Farmacia',         'bi-capsule',          'farmacia',        9,  0, 1),
(10, 'facturacion',     'Facturación',      'bi-receipt',          'facturacion',     10, 0, 1),
(11, 'hospitalizacion', 'Hospitalización',  'bi-hospital',         'hospitalizacion', 11, 0, 1),
(12, 'seguros',         'Seguros',          'bi-shield-check',     'seguros',         12, 0, 1),
(13, 'usuarios',        'Usuarios',         'bi-person-gear',      'usuarios',        13, 1, 1),
(14, 'configuracion',   'Configuración',    'bi-gear',             'configuracion',   14, 1, 1),
(15, 'auditoria',       'Auditoría',        'bi-journal-text',     'auditoria',       15, 1, 1);

-- ----- Roles (los nombres los usa el código en requerirRol) -----
INSERT INTO roles (id_rol, nombre, descripcion) VALUES
(1, 'Administrador', 'Acceso total al sistema'),
(2, 'Recepción',     'Pacientes, citas, doctores y horarios'),
(3, 'Médico',        'Atención, historia clínica y recetas'),
(4, 'Enfermería',    'Triaje y apoyo en hospitalización'),
(5, 'Farmacéutico',  'Medicamentos, lotes y dispensación'),
(6, 'Cajero',        'Comprobantes de pago y caja');

-- ----- Usuarios de prueba -----
-- admin → Admin123*      ·      los demás → Prueba123*
INSERT INTO usuarios (id_usuario, id_rol, username, nombres, apellidos, email, telefono, password_hash, estado) VALUES
(1, 1, 'admin',      'Administrador', 'del Sistema',     'admin@clinica.test',      '999000001', '$2y$10$fRWuiV7UpjtQ4oU5DoSCYuEZDAXBps61AxF4xbG.qCgirueG8eAm.', 1),
(2, 2, 'recepcion',  'María',         'López Gutiérrez', 'recepcion@clinica.test',  '999000002', '$2y$10$JXCXE3kfhycIAkbkzVPp5.OAsco53b81Ih7YRAdsW8eULTIiLHDE.', 1),
(3, 3, 'medico',     'Carlos',        'Ramírez Torres',  'medico@clinica.test',     '999000003', '$2y$10$JXCXE3kfhycIAkbkzVPp5.OAsco53b81Ih7YRAdsW8eULTIiLHDE.', 1),
(4, 4, 'enfermeria', 'Rosa',          'Huamán Quispe',   'enfermeria@clinica.test', '999000004', '$2y$10$JXCXE3kfhycIAkbkzVPp5.OAsco53b81Ih7YRAdsW8eULTIiLHDE.', 1),
(5, 5, 'farmacia',   'Jorge',         'Salazar Vega',    'farmacia@clinica.test',   '999000005', '$2y$10$JXCXE3kfhycIAkbkzVPp5.OAsco53b81Ih7YRAdsW8eULTIiLHDE.', 1),
(6, 6, 'caja',       'Ana',           'Paredes Díaz',    'caja@clinica.test',       '999000006', '$2y$10$JXCXE3kfhycIAkbkzVPp5.OAsco53b81Ih7YRAdsW8eULTIiLHDE.', 1);

-- ----- Catálogos -----
INSERT INTO tipo_documento (id_tipo_documento, nombre, abreviatura, longitud) VALUES
(1, 'Documento Nacional de Identidad', 'DNI', 8),
(2, 'Carné de extranjería',            'CE',  12),
(3, 'Pasaporte',                       'PAS', 12);

INSERT INTO especialidades (id_especialidad, nombre, descripcion) VALUES
(1, 'Medicina General', 'Atención primaria y consulta general'),
(2, 'Pediatría',        'Atención de niños y adolescentes'),
(3, 'Cardiología',      'Enfermedades del corazón y sistema circulatorio'),
(4, 'Ginecología',      'Salud de la mujer'),
(5, 'Traumatología',    'Lesiones del sistema osteomuscular');

INSERT INTO estados_cita (id_estado_cita, nombre, descripcion, color) VALUES
(1, 'Programada',  'Cita agendada',                         '#0d6efd'),
(2, 'Confirmada',  'El paciente confirmó su asistencia',    '#0dcaf0'),
(3, 'En espera',   'El paciente llegó y espera atención',   '#ffc107'),
(4, 'En atención', 'Triado o en consulta',                  '#fd7e14'),
(5, 'Atendida',    'Consulta finalizada',                   '#198754'),
(6, 'Cancelada',   'Cita cancelada',                        '#dc3545'),
(7, 'No asistió',  'El paciente no se presentó',            '#6c757d');

INSERT INTO seguros_salud (id_seguro, nombre, ruc, tipo, telefono, email, cobertura_porcentaje) VALUES
(1, 'SIS',               NULL,          'SIS',            '113',         NULL,                    100.00),
(2, 'EsSalud',           '20131257750', 'ESSALUD',        '01 411 8000', NULL,                    100.00),
(3, 'Rímac EPS',         '20414955020', 'EPS',            '01 411 1111', 'eps@rimac.test',         80.00),
(4, 'Pacífico Seguros',  '20332970411', 'SEGURO_PRIVADO', '01 513 5000', 'contacto@pacifico.test', 70.00);

INSERT INTO diagnosticos (id_diagnostico, codigo_cie10, descripcion, capitulo) VALUES
(1,  'A09',   'Diarrea y gastroenteritis de presunto origen infeccioso',               'Ciertas enfermedades infecciosas y parasitarias'),
(2,  'B34.9', 'Infección viral, no especificada',                                      'Ciertas enfermedades infecciosas y parasitarias'),
(3,  'E11.9', 'Diabetes mellitus tipo 2 sin complicaciones',                           'Enfermedades endocrinas, nutricionales y metabólicas'),
(4,  'E66.9', 'Obesidad, no especificada',                                             'Enfermedades endocrinas, nutricionales y metabólicas'),
(5,  'F41.9', 'Trastorno de ansiedad, no especificado',                                'Trastornos mentales y del comportamiento'),
(6,  'I10',   'Hipertensión esencial (primaria)',                                      'Enfermedades del sistema circulatorio'),
(7,  'J00',   'Rinofaringitis aguda (resfriado común)',                                'Enfermedades del sistema respiratorio'),
(8,  'J02.9', 'Faringitis aguda, no especificada',                                     'Enfermedades del sistema respiratorio'),
(9,  'J06.9', 'Infección aguda de las vías respiratorias superiores, no especificada', 'Enfermedades del sistema respiratorio'),
(10, 'J45.9', 'Asma, no especificada',                                                 'Enfermedades del sistema respiratorio'),
(11, 'K29.7', 'Gastritis, no especificada',                                            'Enfermedades del sistema digestivo'),
(12, 'K52.9', 'Gastroenteritis y colitis no infecciosas, no especificadas',            'Enfermedades del sistema digestivo'),
(13, 'L30.9', 'Dermatitis, no especificada',                                           'Enfermedades de la piel y del tejido subcutáneo'),
(14, 'M54.5', 'Lumbago no especificado',                                               'Enfermedades del sistema osteomuscular'),
(15, 'N39.0', 'Infección de vías urinarias, sitio no especificado',                    'Enfermedades del sistema genitourinario'),
(16, 'R50.9', 'Fiebre, no especificada',                                               'Síntomas, signos y hallazgos anormales'),
(17, 'R51',   'Cefalea',                                                               'Síntomas, signos y hallazgos anormales'),
(18, 'Z00.0', 'Examen médico general',                                                 'Factores que influyen en el estado de salud');

INSERT INTO metodos_pago (id_metodo_pago, nombre, requiere_referencia) VALUES
(1, 'Efectivo',                 0),
(2, 'Tarjeta de débito/crédito', 1),
(3, 'Yape',                     1),
(4, 'Plin',                     1),
(5, 'Transferencia bancaria',   1);

INSERT INTO tipos_comprobante (id_tipo_comprobante, codigo_sunat, nombre, serie_prefijo) VALUES
(1, '01', 'Factura',          'F'),
(2, '03', 'Boleta de venta',  'B'),
(3, '12', 'Ticket',           'T');

-- ----- Empleados (vinculados a su usuario: así Enfermería puede triar y el médico atender) -----
INSERT INTO empleados (id_empleado, id_usuario, dni, nombres, apellido_paterno, apellido_materno, fecha_nacimiento, sexo,
                       telefono, email, cargo, fecha_ingreso) VALUES
(1, 3,    '40112233', 'Carlos', 'Ramírez',   'Torres',    '1980-04-12', 'M', '999000003', 'medico@clinica.test',     'Médico',                '2020-03-01'),
(2, NULL, '41223344', 'Lucía',  'Fernández', 'Rojas',     '1985-09-23', 'F', '999000007', 'lfernandez@clinica.test', 'Médico',                '2021-06-15'),
(3, 4,    '42334455', 'Rosa',   'Huamán',    'Quispe',    '1990-01-30', 'F', '999000004', 'enfermeria@clinica.test', 'Enfermera',             '2022-01-10'),
(4, 5,    '43445566', 'Jorge',  'Salazar',   'Vega',      '1988-07-05', 'M', '999000005', 'farmacia@clinica.test',   'Químico farmacéutico',  '2022-05-02'),
(5, 6,    '44556677', 'Ana',    'Paredes',   'Díaz',      '1995-11-18', 'F', '999000006', 'caja@clinica.test',       'Cajera',                '2023-02-01'),
(6, 2,    '45667788', 'María',  'López',     'Gutiérrez', '1993-03-27', 'F', '999000002', 'recepcion@clinica.test',  'Recepcionista',         '2023-02-01');

INSERT INTO medicos (id_medico, id_empleado, cmp, rne) VALUES
(1, 1, '045678', NULL),
(2, 2, '052341', '031245');

INSERT INTO medico_especialidades (id_medico, id_especialidad, es_principal) VALUES
(1, 1, 1),
(1, 3, 0),
(2, 2, 1);

-- Dr. Ramírez: lunes a sábado 08:00–13:00 y lunes a viernes 14:00–18:00 · Dra. Fernández: lun, mié y vie 09:00–13:00
INSERT INTO horarios_medicos (id_medico, dia_semana, hora_inicio, hora_fin, duracion_cita_min, consultorio) VALUES
(1, 1, '08:00', '13:00', 20, 'C-101'), (1, 2, '08:00', '13:00', 20, 'C-101'), (1, 3, '08:00', '13:00', 20, 'C-101'),
(1, 4, '08:00', '13:00', 20, 'C-101'), (1, 5, '08:00', '13:00', 20, 'C-101'), (1, 6, '08:00', '13:00', 20, 'C-101'),
(1, 1, '14:00', '18:00', 20, 'C-101'), (1, 2, '14:00', '18:00', 20, 'C-101'), (1, 3, '14:00', '18:00', 20, 'C-101'),
(1, 4, '14:00', '18:00', 20, 'C-101'), (1, 5, '14:00', '18:00', 20, 'C-101'),
(2, 1, '09:00', '13:00', 30, 'C-102'), (2, 3, '09:00', '13:00', 30, 'C-102'), (2, 5, '09:00', '13:00', 30, 'C-102');

-- ----- Pacientes -----
INSERT INTO pacientes (id_paciente, id_tipo_documento, numero_documento, nombres, apellido_paterno, apellido_materno,
                       fecha_nacimiento, sexo, estado_civil, grupo_sanguineo, telefono, email, direccion,
                       distrito, provincia, departamento, ocupacion) VALUES
(1, 1, '70123456', 'Juan',    'Pérez',   'Mendoza', '1990-05-14', 'M', 'CASADO',  'O+', '987654321', 'juan.perez@correo.test', 'Jr. Las Flores 456',  'Miraflores',   'Lima',     'Lima',     'Contador'),
(2, 1, '71234567', 'Carmen',  'Rojas',   'Salas',   '1975-11-02', 'F', 'VIUDO',   'A+', '987111222', NULL,                     'Av. Grau 789',        'Barranco',     'Lima',     'Lima',     'Docente'),
(3, 1, '72345678', 'Luis',    'García',  'Ccori',   '2001-02-20', 'M', 'SOLTERO', 'B+', '986333444', 'luis.garcia@correo.test','Calle Real 120',      'San Juan de Lurigancho', 'Lima', 'Lima', 'Estudiante'),
(4, 1, '78456789', 'Sofía',   'Chávez',  'Ramos',   '2019-08-09', 'F', NULL,      NULL, '985555666', NULL,                     'Av. Arequipa 2020',   'Lince',        'Lima',     'Lima',     NULL),
(5, 2, '001234567890', 'Diego', 'Morales', 'Ortiz', '1968-12-01', 'M', 'CASADO',  'O-', '984777888', NULL,                     'Calle Los Pinos 33',  'Surco',        'Lima',     'Lima',     'Comerciante');

INSERT INTO paciente_seguros (id_paciente_seguro, id_paciente, id_seguro, numero_poliza, titular, fecha_inicio, fecha_fin) VALUES
(1, 1, 3, 'RIM-000123',   NULL,                 '2026-01-01', NULL),
(2, 3, 1, 'SIS-72345678', NULL,                 '2025-03-15', NULL),
(3, 4, 4, 'PAC-554433',   'Pedro Chávez León',  '2025-08-01', '2027-07-31');

INSERT INTO contactos_emergencia_paciente (id_paciente, nombre_completo, parentesco, telefono, telefono_alterno, direccion) VALUES
(1, 'Elena Mendoza Ríos', 'Esposa', '987000111', NULL,        'Jr. Las Flores 456'),
(4, 'Pedro Chávez León',  'Padre',  '985000222', '014445566', 'Av. Arequipa 2020');

-- ----- Citas (fechas relativas a hoy) -----
-- 1: ayer, atendida (con triaje, consulta, receta y boleta) · 2-3: hoy · 4 y 6: próximos días · 5: cancelada
INSERT INTO citas (id_cita, id_paciente, id_medico, id_especialidad, id_estado_cita, id_paciente_seguro, id_usuario_registro,
                   fecha_cita, hora_inicio, hora_fin, motivo, observaciones) VALUES
(1, 1, 1, 1, 5, NULL, 2, CURDATE() - INTERVAL 1 DAY, '09:00', '09:20', 'Dolor de garganta y fiebre', NULL),
(2, 2, 1, 1, 1, NULL, 2, CURDATE(),                  '10:00', '10:20', 'Control de presión arterial', NULL),
(3, 3, 1, 1, 2, 2,    2, CURDATE(),                  '10:20', '10:40', 'Dolor lumbar', 'Paciente SIS'),
(4, 4, 2, 2, 1, 3,    2, CURDATE() + INTERVAL 1 DAY, '09:00', '09:30', 'Control de niño sano', NULL),
(5, 5, 1, 1, 6, NULL, 2, CURDATE() - INTERVAL 2 DAY, '11:00', '11:20', 'Chequeo general', 'Canceló por teléfono'),
(6, 2, 1, 1, 1, NULL, 2, CURDATE() + INTERVAL 2 DAY, '15:00', '15:20', 'Resultados de laboratorio', NULL);

-- ----- Historia clínica, triaje, consulta y receta de la cita 1 -----
INSERT INTO historia_clinica (id_historia, id_paciente, numero_historia, fecha_apertura, antecedentes_personales,
                              antecedentes_familiares, alergias, medicacion_habitual) VALUES
(1, 1, 'HC-000001', CURDATE() - INTERVAL 1 DAY, 'Sin antecedentes de importancia', 'Padre hipertenso', 'Penicilina', NULL),
(2, 2, 'HC-000002', CURDATE() - INTERVAL 30 DAY, 'Hipertensión arterial desde 2018', 'Madre diabética', NULL, 'Losartán 50 mg cada 24 horas');

INSERT INTO triaje (id_triaje, id_cita, id_empleado, fecha_hora, peso_kg, talla_cm, imc, temperatura_c, presion_sistolica,
                    presion_diastolica, frecuencia_cardiaca, frecuencia_respiratoria, saturacion_o2, nivel_prioridad, observaciones) VALUES
(1, 1, 3, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '08:50:00'), 70.00, 168.00, 24.80, 38.2, 120, 80, 88, 18, 97, 'III', 'Febril, odinofagia');

INSERT INTO consultas_medicas (id_consulta, id_historia, id_cita, id_medico, fecha_hora, motivo_consulta, anamnesis,
                               examen_fisico, plan_tratamiento, indicaciones, proxima_cita) VALUES
(1, 1, 1, 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:05:00'),
 'Dolor de garganta y fiebre de 2 días',
 'Odinofagia intensa, fiebre no cuantificada, sin tos.',
 'Faringe congestiva con exudado, adenopatías cervicales dolorosas.',
 'Antibiótico (no penicilínico por alergia) y analgésico.',
 'Abundantes líquidos, reposo 48 horas. Volver si persiste la fiebre.',
 CURDATE() + INTERVAL 6 DAY);

INSERT INTO consulta_diagnostico (id_consulta, id_diagnostico, tipo, es_principal, observacion) VALUES
(1, 8,  'DEFINITIVO', 1, NULL),
(1, 16, 'PRESUNTIVO', 0, NULL);

-- ----- Farmacia -----
INSERT INTO categorias_medicamentos (id_categoria, nombre, descripcion) VALUES
(1, 'Analgésicos',       'Alivio del dolor y la fiebre'),
(2, 'Antibióticos',      'Tratamiento de infecciones bacterianas'),
(3, 'Antiinflamatorios', 'AINEs y corticoides'),
(4, 'Antihipertensivos', 'Control de la presión arterial'),
(5, 'Antidiabéticos',    'Control de la glucosa');

INSERT INTO proveedores (id_proveedor, ruc, razon_social, contacto, telefono, email, direccion) VALUES
(1, '20100055237', 'Droguería Andina S.A.C.',          'Pedro Gómez', '01 555 1234', 'ventas@andina.test', 'Av. Industrial 450, Lima'),
(2, '20512345678', 'Distribuidora Salud Perú S.A.C.',  'Laura Ríos',  '01 555 9876', 'pedidos@saludperu.test', 'Calle Comercio 89, Callao');

INSERT INTO medicamentos (id_medicamento, id_categoria, codigo, nombre_comercial, principio_activo, concentracion,
                          forma_farmaceutica, presentacion, laboratorio, precio_venta, stock_minimo, requiere_receta) VALUES
(1, 1, 'MED-001', 'Paracetamol',  'Paracetamol',  '500 mg', 'Tableta', 'Caja x 100', 'Genfar',    0.50, 50, 0),
(2, 3, 'MED-002', 'Ibuprofeno',   'Ibuprofeno',   '400 mg', 'Tableta', 'Caja x 100', 'Portugal',  0.60, 50, 0),
(3, 2, 'MED-003', 'Azitromicina', 'Azitromicina', '500 mg', 'Tableta', 'Caja x 3',   'Medifarma', 3.50, 20, 1),
(4, 4, 'MED-004', 'Losartán',     'Losartán potásico', '50 mg', 'Tableta', 'Caja x 30', 'Farmindustria', 0.80, 30, 1),
(5, 5, 'MED-005', 'Metformina',   'Metformina',   '850 mg', 'Tableta', 'Caja x 30',  'Genfar',    0.40, 30, 1),
(6, 2, 'MED-006', 'Amoxicilina',  'Amoxicilina',  '500 mg', 'Cápsula', 'Caja x 100', 'Medifarma', 1.20, 30, 1);

-- Lote 4: por vencer y bajo el mínimo · lote 6: vencido (para ver las alertas de Farmacia)
INSERT INTO lotes_medicamentos (id_lote, id_medicamento, id_proveedor, numero_lote, fecha_ingreso, fecha_vencimiento,
                                cantidad_inicial, stock_actual, precio_compra, estado) VALUES
(1, 1, 1, 'L-PAR-2601', CURDATE() - INTERVAL 30 DAY,  CURDATE() + INTERVAL 365 DAY, 500, 500, 0.20, 'DISPONIBLE'),
(2, 2, 1, 'L-IBU-2601', CURDATE() - INTERVAL 30 DAY,  CURDATE() + INTERVAL 200 DAY, 300, 300, 0.25, 'DISPONIBLE'),
(3, 3, 2, 'L-AZI-2602', CURDATE() - INTERVAL 15 DAY,  CURDATE() + INTERVAL 300 DAY, 100, 100, 1.80, 'DISPONIBLE'),
(4, 4, 2, 'L-LOS-2601', CURDATE() - INTERVAL 120 DAY, CURDATE() + INTERVAL 45 DAY,   60,  25, 0.35, 'DISPONIBLE'),
(5, 5, 1, 'L-MET-2601', CURDATE() - INTERVAL 10 DAY,  CURDATE() + INTERVAL 500 DAY, 200, 200, 0.15, 'DISPONIBLE'),
(6, 6, 2, 'L-AMO-2512', CURDATE() - INTERVAL 400 DAY, CURDATE() - INTERVAL 10 DAY,  100,  40, 0.50, 'VENCIDO');

INSERT INTO recetas_medicas (id_receta, id_consulta, numero_receta, fecha_emision, vigencia_dias, indicaciones_generales, estado) VALUES
(1, 1, 'RX-000001', CURDATE() - INTERVAL 1 DAY, 30, 'Completar el tratamiento antibiótico.', 'EMITIDA');

INSERT INTO detalle_receta (id_detalle_receta, id_receta, id_medicamento, dosis, via_administracion, frecuencia,
                            duracion_dias, cantidad_total, indicaciones) VALUES
(1, 1, 3, '500 mg', 'Oral', 'Cada 24 horas', 3, 3, 'Una hora antes del desayuno'),
(2, 1, 1, '500 mg', 'Oral', 'Cada 8 horas',  3, 9, 'Solo si hay dolor o fiebre');

-- ----- Facturación: boleta de la consulta de la cita 1 (precio con IGV incluido) -----
INSERT INTO comprobantes_pago (id_comprobante, id_tipo_comprobante, id_paciente, id_metodo_pago, id_usuario, id_cita,
                               serie, numero, fecha_emision, subtotal, igv, descuento, total, estado) VALUES
(1, 2, 1, 1, 6, 1, 'B001', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:40:00'), 42.37, 7.63, 0.00, 50.00, 'EMITIDO');

INSERT INTO detalle_comprobante (id_comprobante, tipo_item, id_dispensacion, descripcion, cantidad, precio_unitario, descuento, subtotal) VALUES
(1, 'CONSULTA', NULL, 'Consulta médica - Medicina General', 1.00, 50.00, 0.00, 50.00);

-- ----- Hospitalización -----
INSERT INTO areas_hospitalizacion (id_area, nombre, piso, descripcion) VALUES
(1, 'Medicina Interna', 2, 'Hospitalización de adultos'),
(2, 'Pediatría',        3, 'Hospitalización pediátrica');

INSERT INTO habitaciones (id_habitacion, id_area, numero, tipo, capacidad, tarifa_dia) VALUES
(1, 1, '201', 'DOBLE',      2, 150.00),
(2, 1, '202', 'INDIVIDUAL', 1, 220.00),
(3, 2, '301', 'MULTIPLE',   3, 120.00);

INSERT INTO camas (id_cama, id_habitacion, codigo, estado) VALUES
(1, 1, 'A', 'DISPONIBLE'),
(2, 1, 'B', 'OCUPADA'),
(3, 2, 'A', 'LIMPIEZA'),
(4, 3, 'A', 'DISPONIBLE'),
(5, 3, 'B', 'DISPONIBLE'),
(6, 3, 'C', 'MANTENIMIENTO');

INSERT INTO ingresos_hospitalizacion (id_ingreso, id_paciente, id_cama, id_medico, id_diagnostico_ingreso, id_usuario_registro,
                                      fecha_ingreso, motivo_ingreso, estado) VALUES
(1, 5, 2, 1, 6, 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '16:30:00'), 'Crisis hipertensiva', 'INTERNADO');

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;
