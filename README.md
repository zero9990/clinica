# Sistema de Gestión para una Clínica

**URL pública:** https://mi-clinica.duckdns.org
**Infraestructura:** AWS EC2 t3.small · Ubuntu 24.04 LTS · aaPanel · PHP 8.4 · MariaDB 10.11 · HTTPS con Let's Encrypt

![Arquitectura de despliegue](docs/arquitectura.png)

Aplicación web para administrar una clínica: pacientes, doctores y horarios, citas con calendario, triaje, historia clínica con consultas y recetas, farmacia con inventario por lotes, facturación (boletas y facturas), hospitalización con mapa de camas, auditoría y configuración.

Está hecha en **PHP 8.2 + MariaDB** con una arquitectura **MVC propia**, sin frameworks ni Composer.

---

## Contenido

1. [Credenciales de prueba](#1-credenciales-de-prueba)
2. [Tecnologías y requisitos](#2-tecnologías-y-requisitos)
3. [Instalación local (XAMPP)](#3-instalación-local-xampp)
4. [Despliegue en el servidor (aaPanel + Nginx + HTTPS)](#4-despliegue-en-el-servidor-aapanel--nginx--https)
5. [Arquitectura MVC](#5-arquitectura-mvc)
6. [Estructura de carpetas](#6-estructura-de-carpetas)
7. [Autoloader propio](#7-autoloader-propio)
8. [Rutas limpias](#8-rutas-limpias)
9. [Configuración con .env](#9-configuración-con-env)
10. [Seguridad](#10-seguridad)
11. [Errores y logs](#11-errores-y-logs)
12. [Base de datos](#12-base-de-datos)
13. [Módulos y roles](#13-módulos-y-roles)
14. [Repositorio Git](#14-repositorio-git)
15. [Respaldo y monitoreo](#15-respaldo-y-monitoreo)

---

## 1. Credenciales de prueba

Se crean al importar `database/clinica_db.sql`:

| Rol | Usuario | Contraseña |
|---|---|---|
| **Administrador** | `admin` | `Admin123*` |
| **Usuario normal** (Recepción) | `recepcion` | `Prueba123*` |
| Médico | `medico` | `Prueba123*` |
| Enfermería | `enfermeria` | `Prueba123*` |
| Farmacéutico | `farmacia` | `Prueba123*` |
| Cajero | `caja` | `Prueba123*` |

> No hay registro público: los usuarios los crea el administrador en **Usuarios**.
> Tras 5 contraseñas incorrectas seguidas, el usuario queda bloqueado 15 minutos.

## 2. Tecnologías y requisitos

| Componente | Versión / detalle |
|---|---|
| PHP | 8.2 o superior (extensiones `pdo_mysql`, `mbstring`, `fileinfo`) |
| Base de datos | MariaDB 10.4+ |
| Servidor web | Apache con `mod_rewrite` (XAMPP) o Nginx (aaPanel) |
| Interfaz | Bootstrap 5.3 y Bootstrap Icons (CDN), JavaScript sin librerías |
| Acceso a datos | PDO con consultas preparadas |

## 3. Instalación local (XAMPP)

1. Copiar el proyecto en `C:\xampp\htdocs\clinica`.
2. En phpMyAdmin crear la base `clinica_db` (cotejamiento `utf8mb4_unicode_ci`) e **importar** `database/clinica_db.sql`.
3. Copiar `.env.example` como `.env` y completar los datos. En XAMPP normalmente son:
   ```ini
   APP_ENV=desarrollo
   DB_HOST=localhost
   DB_NAME=clinica_db
   DB_USER=root
   DB_PASS=
   ```
4. Abrir **http://localhost/clinica/** (redirige a `/clinica/public/`).

`mod_rewrite` ya viene activo en XAMPP; las rutas limpias funcionan con `public/.htaccess`.

## 4. Despliegue en el servidor (aaPanel + Nginx + HTTPS)

1. **Sitio:** *Website → Add site* con el dominio y **PHP 8.2**.
2. **Archivos:** subir el proyecto (o `git clone`) a la carpeta del sitio, por ejemplo `/www/wwwroot/clinica`.
3. **Carpeta pública:** en el sitio → *Site directory* → **Running directory = `/public`**. Desmarcar *anti-XSS (open_basedir)* si impide leer `../config`.
4. **Rutas limpias:** en el sitio → *URL rewrite* pegar:
   ```nginx
   location / {
       try_files $uri $uri/ /index.php?$query_string;
   }

   # Nunca servir archivos ocultos (.env, .git, .htaccess)
   location ~ /\. {
       deny all;
   }
   ```
5. **Base de datos:** *Databases → Add database* (usuario propio, **nunca root**) e importar `database/clinica_db.sql`.
6. **.env:** copiar `.env.example` como `.env` con los datos de la base del paso 5 y `APP_ENV=produccion`.
7. **Permisos de escritura** para el usuario `www`:
   ```bash
   chown -R www:www storage/logs public/images/logos
   chmod -R 775 storage/logs public/images/logos
   ```
8. **HTTPS:** en el sitio → *SSL → Let's Encrypt* → emitir el certificado y activar **Force HTTPS**.
   La cookie de sesión se marca `secure` automáticamente cuando la petición llega por HTTPS.
9. Entrar con `admin / Admin123*` y **cambiar las contraseñas de prueba** desde *Mi perfil*.

## 5. Arquitectura MVC

```
Navegador ──► public/index.php ──► routes/web.php ──► Controlador ──► Modelo ──► MariaDB
                (front controller)    (router)          (valida)       (SQL/PDO)
                                                            │
                                                            └──► Vista (solo HTML)
```

| Capa | Carpeta | Responsabilidad |
|---|---|---|
| **Modelo** | `app/models` | Todo el SQL (PDO preparado) y las transacciones. Es lo único que toca la base. |
| **Controlador** | `app/controllers` | Recibe la petición, revisa permisos, **valida** los datos, llama al modelo y prepara lo que la vista necesita. No contiene SQL. |
| **Vista** | `app/views` | Solo muestra datos ya preparados (HTML con `<?= e(...) ?>`). No consulta la base ni decide reglas de negocio. |
| **Clase base** | `app/core/Controller.php` | Código común de los controladores (`soloPost()`). |
| **Helpers** | `config/helpers.php` | Funciones reutilizables: `e()`, `url()`, `redirigir()`, `mensaje()`, `requerirRol()`, CSRF, paginación, `old()`... |

## 6. Estructura de carpetas

```
clinica/
├── app/
│   ├── core/           Controller.php (clase base)
│   ├── controllers/    30 controladores (PacienteController.php, CitaController.php...)
│   ├── models/         Modelos con el SQL (Paciente.php, Cita.php, Paginador.php...)
│   └── views/          Vistas por módulo + layouts/ + errors/ (403, 404, 500)
├── config/
│   ├── app.php         Arranque: .env, constantes, errores, cookie de sesión
│   ├── autoload.php    Autoloader propio (spl_autoload_register)
│   ├── env.php         Cargador propio del archivo .env
│   ├── errores.php     Logs y páginas de error
│   ├── helpers.php     Funciones de ayuda
│   └── Database.php    Conexión PDO (datos desde .env)
├── database/
│   └── clinica_db.sql  Estructura + claves foráneas + datos de prueba
├── public/             ÚNICA carpeta accesible desde el navegador
│   ├── index.php       Punto de entrada
│   ├── .htaccess       Rutas limpias en Apache
│   ├── css/ js/ images/logos/
├── routes/web.php      Tabla de rutas y filtros (sesión, CSRF, POST, módulos)
├── storage/logs/       Logs diarios (AAAA-MM-DD.log)
├── .env.example        Plantilla de configuración
└── README.md
```

## 7. Autoloader propio

El enunciado permite *"Autoload PSR-4 con Composer o autoloader propio documentado"*. Se usa un **autoloader propio sin namespaces** (`config/autoload.php`):

```php
spl_autoload_register(function (string $clase): void {
    if (!preg_match('/^\w+$/', $clase)) return;          // solo nombres simples
    $raiz = dirname(__DIR__);
    foreach (['app/core', 'app/controllers', 'app/models', 'config'] as $carpeta) {
        $archivo = "$raiz/$carpeta/$clase.php";
        if (is_file($archivo)) { require $archivo; return; }
    }
});
```

**Cómo funciona:** cuando el código hace `new Paciente($conexion)` y la clase aún no existe, PHP llama a esta función con `"Paciente"`. Esta busca `Paciente.php` en las carpetas, en orden, y lo incluye.

**Regla:** cada clase vive en un archivo con su mismo nombre (`PacienteController` → `app/controllers/PacienteController.php`). Gracias a eso no hay ningún `require_once` de modelos ni controladores en el proyecto.

## 8. Rutas limpias

Las URLs no muestran `index.php` ni parámetros técnicos. `rutaDesdeUri()` lee `REQUEST_URI`, y `url()` hace el camino inverso:

| URL | Ruta interna | Acción |
|---|---|---|
| `/pacientes` | `pacientes` | `PacienteController::index` |
| `/pacientes/crear` | `paciente-crear` | `PacienteController::crear` |
| `/pacientes/editar/5` | `paciente-editar` + `id=5` | `PacienteController::editar` |
| `/citas/calendario?medico=2` | `cita-calendario` | `CitaController::calendario` |
| `/farmacia/lote/crear` | `farmacia-lote-crear` | `LoteController::crear` |

**Reglas:**
- Cada `/` de la URL es un `-` de la ruta interna.
- Un número al final es el `id`; queda en `$_GET['id']`, así que los controladores no cambiaron.
- En los módulos principales la URL usa el plural (`/pacientes/editar/5` ⇄ `paciente-editar`).

En las vistas y controladores siempre se usa `url('paciente-editar', ['id' => 5])` o `redirigir('paciente-editar&id=5')`, nunca una URL escrita a mano. Los recursos estáticos usan `asset('css/style.css')`. Así la aplicación funciona igual en la raíz del dominio (servidor) y en una subcarpeta (`/clinica/public` en XAMPP).

- **Nginx** (aaPanel): bloque `try_files` de la [sección 4](#4-despliegue-en-el-servidor-aapanel--nginx--https).
- **Apache** (XAMPP): `public/.htaccess`.

## 9. Configuración con .env

Las credenciales **no están en el código**. `config/env.php` es un cargador propio que lee `.env` (líneas `CLAVE=valor`, comentarios con `#`) y deja los valores disponibles con `env('CLAVE')`.

| Variable | Uso |
|---|---|
| `APP_ENV` | `desarrollo` muestra el detalle de los errores; `produccion` solo la página genérica |
| `APP_TIMEZONE` | Zona horaria (por defecto `America/Lima`) |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Conexión a MariaDB |

`.env` está en `.gitignore`; al repositorio solo se sube `.env.example`.

## 10. Seguridad

- **Contraseñas** con `password_hash()` / `password_verify()`.
- **Bloqueo por fuerza bruta:** 5 intentos fallidos → 15 minutos bloqueado (`usuarios.bloqueado_hasta`).
- **CSRF:** todo formulario POST lleva un token de sesión que se verifica con `hash_equals` en `routes/web.php`.
- **Solo POST** para las acciones que cambian datos (`-estado`, `-eliminar`, `-anular`...), además de `soloPost()` en el controlador base.
- **Inyección SQL:** solo consultas preparadas de PDO con `EMULATE_PREPARES=false`.
- **XSS:** toda salida pasa por `e()` (`htmlspecialchars`).
- **Sesión:** `session_regenerate_id()` al iniciar sesión. La cookie es `HttpOnly` y `SameSite=Lax`, y es **`Secure` solo cuando hay HTTPS** (también detrás de un proxy, con `X-Forwarded-Proto`).
- **Permisos por rol** con `requerirRol()`. Los módulos desactivados en Configuración devuelven 403.
- **Auditoría:** se registra quién creó, editó, anuló o cambió de estado cada registro, además de los inicios de sesión y los bloqueos.
- Solo `public/` es accesible desde la web. En XAMPP, el `.htaccess` de la raíz bloquea `app/`, `config/`, `database/`, `storage/` y `.env`.

## 11. Errores y logs

| Situación | Respuesta |
|---|---|
| Ruta inexistente | Vista `errors/404.php` (HTTP 404) |
| Sin permiso o módulo desactivado | Vista `errors/403.php` (HTTP 403) |
| Excepción no controlada, error fatal o base caída | Vista `errors/500.php` (HTTP 500) |

Todo se registra en **`storage/logs/AAAA-MM-DD.log`**, con la URL, el método, la IP, el usuario y el detalle técnico. En `APP_ENV=desarrollo` la página 500 también muestra el detalle; en producción nunca.

## 12. Base de datos

`database/clinica_db.sql` crea **39 tablas** InnoDB `utf8mb4` con sus claves foráneas, índices y restricciones `CHECK`, y carga datos de prueba:

- 6 usuarios (uno por rol) vinculados a sus empleados
- 2 doctores con especialidades y horarios
- 5 pacientes con seguros y contactos
- Citas de ayer, de hoy y de los próximos días; las fechas son relativas a la importación, así que siempre hay citas "de hoy"
- Una atención completa: triaje, consulta con diagnóstico CIE-10, receta y boleta
- Medicamentos con lotes, incluido uno por vencer y otro vencido, para ver las alertas de farmacia
- Áreas, habitaciones y camas, con un paciente hospitalizado

Tablas principales: `pacientes`, `medicos`, `empleados`, `citas`, `triaje`, `historia_clinica`, `consultas_medicas`, `recetas_medicas`, `medicamentos`, `lotes_medicamentos`, `dispensacion_medicamentos`, `comprobantes_pago`, `ingresos_hospitalizacion`, `camas`, `usuarios`, `roles`, `modulos`, `auditoria` y `configuracion`.

> ⚠ El script hace `DROP TABLE IF EXISTS`: impórtalo en una base **nueva o vacía**.

## 13. Módulos y roles

| Módulo | Qué hace | Roles |
|---|---|---|
| Inicio | Totales del día y citas de hoy | Todos |
| Pacientes | Registro, ficha, seguros y contactos de emergencia | Administrador, Recepción, Médico, Enfermería |
| Doctores / Especialidades / Horarios | Médicos, especialidades y bloques de atención | Administrador, Recepción |
| Citas | Agenda con validación de horario y choques, calendario semanal, llegada y estados | Administrador, Recepción, Médico, Enfermería |
| Triaje | Signos vitales, IMC y prioridad | Administrador, Enfermería |
| Historia clínica | Consultas, diagnósticos CIE-10, antecedentes y recetas imprimibles | Administrador y Médico (Enfermería solo lectura) |
| Farmacia | Medicamentos, lotes, alertas de stock y vencimiento, dispensación | Administrador, Farmacéutico |
| Facturación | Boletas y facturas con IGV configurable, anulación y caja diaria | Administrador, Cajero |
| Hospitalización | Mapa de camas, ingresos y altas | Administrador, Médico, Enfermería |
| Seguros | Aseguradoras y coberturas | Administrador, Recepción, Cajero |
| Usuarios / Configuración / Auditoría | Cuentas, datos de la clínica, módulos activos e historial de acciones | Administrador |

**Ciclo de vida de una cita:** Programada → Confirmada → *(llegada)* En espera → *(triaje)* En atención → *(consulta)* Atendida. También puede terminar en Cancelada o No asistió.

## 14. Repositorio Git

Pasos para publicar el código (requiere [Git](https://git-scm.com/download/win) instalado):

```bash
cd C:\xampp\htdocs\clinica
git init
git add .
git commit -m "Sistema de gestión para una clínica"
git branch -M main
git remote add origin https://github.com/USUARIO/clinica.git
git push -u origin main
```

Antes del primer commit, conviene comprobar con `git status` que **`.env` no aparezca** en la lista; está excluido en `.gitignore`.

## 15. Respaldo y monitoreo

| Elemento | Detalle |
|---|---|
| Backup de la base de datos | Tarea Cron de aaPanel, diaria a las 02:00, conserva 7 copias |
| Backup del proyecto | `scripts/backup.sh` en una tarea Cron de aaPanel, diario a las 02:30, conserva 7 copias |
| Copia fuera de la instancia | Bucket privado de Amazon S3, con un rol IAM que solo tiene acceso a ese bucket |
| RPO | 24 horas |
| RTO | 1 hora |
| Monitoreo | Alarma de Amazon CloudWatch con notificación por correo |
| Renovación SSL | Tarea automática de aaPanel para Let's Encrypt |

Diagrama entidad-relación (tablas principales): [docs/diagrama-er.png](docs/diagrama-er.png)