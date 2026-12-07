# Diagnóstico y análisis de resultados (línea base "antes")

- **Sitio evaluado:** https://mi-clinica.duckdns.org — Sistema de gestión del Hospital Mollendo
- **Fecha de la línea base:** 06/12/2026
- **Infraestructura:** AWS EC2 (Ubuntu 24.04) · aaPanel · Nginx 1.30.8 (proxy inverso + WAF) → Apache (motor del sitio) · PHP · MariaDB · HTTPS Let's Encrypt
- **Usuario de prueba:** `qa_tester`, rol Recepción (mínimo privilegio)

## 1. Evaluaciones aplicadas

| # | Tipo | Herramienta | Alcance | Evidencia | Fecha |
|---|---|---|---|---|---|
| 1 | Rendimiento | Lighthouse 13.5 (DevTools) | Login y Dashboard · escritorio y móvil | PDF (login), JSON + HTML (dashboard) | 06/12/2026 |
| 2 | Accesibilidad | Lighthouse + axe-core (Playwright) | Login, Dashboard, Pacientes, Crear paciente · WCAG 2 A/AA | JSON por página en `evidencias/axe/` | 06/12/2026 |
| 3 | SEO | Lighthouse | Login y Dashboard | Igual que (1) | 06/12/2026 |
| 4 | Seguridad (cabeceras) | Mozilla HTTP Observatory | Dominio completo | Capturas: nota, *Scoring*, *Raw headers* | 06/12/2026 |
| 5 | E2E (automatizada) | Playwright 1.x · Chromium | 6 flujos: login, error, protección de rutas, búsqueda, cierre de sesión | `e2e-resultados.json`, reporte HTML, trazas | 06/12/2026 |
| 6 | Manual heurística | Lista de cotejo (Nielsen + responsive + contenido) | 26 puntos en escritorio y móvil (400 × 673) | `evidencias/manual/lista-cotejo.md` + 15 capturas | 06/12/2026 |

**Limitaciones:**
- Lighthouse en DevTools usa una red móvil **simulada** (4G lenta, CPU ×4): los tiempos móviles no son mediciones de campo. Cada página se midió una vez; puede variar ±5 puntos entre ejecuciones.
- Las páginas internas se evaluaron con el rol Recepción; los módulos exclusivos de Administrador no se incluyeron.
- Las pruebas E2E son **de solo lectura** porque el sitio es de producción: no se crean, editan ni borran registros.
- Observatory solo analiza cabeceras HTTP; no es una prueba de penetración.
- El sitio está detrás de un WAF: no se hizo prueba de carga para no disparar bloqueos ni afectar a usuarios reales.

## 2. Resultados por tipo

### 2.1 Lighthouse (puntaje 0–100)

| Página | Dispositivo | Rendimiento | Accesibilidad | Prácticas | SEO | FCP | LCP | TBT | CLS |
|---|---|---|---|---|---|---|---|---|---|
| Login | Escritorio | 99 | 85 | 100 | 83 | 0,6 s | 0,6 s | 0 ms | 0 |
| Login | Móvil | 97 | 85 | 100 | 83 | 2,0 s | 2,0 s | 0 ms | 0 |
| Dashboard | Escritorio | 99 | 92 | 96 | 91 | 0,5 s | 0,5 s | 0 ms | 0,001 |
| Dashboard | Móvil | 92 | 92 | 96 | 91 | 2,6 s | 2,6 s | 0 ms | 0 |

**Interpretación:** el rendimiento en escritorio es excelente (LCP 0,5 s, umbral "bueno" ≤ 2,5 s). En móvil el FCP sube a 2,6 s (umbral "bueno" ≤ 1,8 s) por **CSS que bloquea el renderizado**: Bootstrap y Bootstrap Icons se cargan desde un CDN externo antes de pintar la página (ahorro estimado de 1 600 ms). TBT = 0 y CLS ≈ 0 indican que el JavaScript no bloquea y la página no "salta".

### 2.2 Accesibilidad — axe-core (WCAG 2 A/AA)

| Página | Reglas violadas | Elementos afectados | Críticas | Graves |
|---|---|---|---|---|
| Login | 2 | 2 | 1 (`label`) | 1 (`color-contrast`) |
| Dashboard | 0 | 0 | 0 | 0 |
| Pacientes | 3 | 38 | 15 (`button-name`) | 23 (`link-name` 15, `color-contrast` 8) |
| Crear paciente | 3 | 16 | 10 (`label` 8, `select-name` 2) | 6 (`color-contrast`) |
| **Total** | — | **56** | **26** | **30** |

**Interpretación:** Lighthouse daba 92 en el Dashboard, pero las páginas de trabajo diario (Pacientes y el formulario) concentran **54 de los 56 elementos**. Un lector de pantalla anuncia "botón, botón, botón" en cada fila de pacientes y no sabe qué dato pide cada campo del formulario.

### 2.3 Seguridad — Mozilla Observatory

**Nota D · 30/100 · 8 de 12 pruebas superadas**

| Prueba | Puntos | Estado |
|---|---|---|
| Content-Security-Policy | −25 | ❌ Falta |
| Strict-Transport-Security | −20 | ❌ Falta |
| X-Frame-Options | −20 | ❌ Falta |
| X-Content-Type-Options | −5 | ❌ Falta |
| Referrer-Policy | 0 | ⚠️ Falta (sin penalización) |
| Cookies | 0 | ✅ `Secure` + `HttpOnly` + `SameSite=Lax` |
| Redirección | 0 | ✅ HTTP → HTTPS |
| CORS | 0 | ✅ Sin exposición |

**Interpretación:** **70 de los 70 puntos perdidos** se deben a 4 cabeceras ausentes que se configuran en el servidor web, sin tocar la lógica de la aplicación. Es la mejora con mejor relación impacto/esfuerzo.

### 2.4 E2E — Playwright

| ID | Flujo | Resultado | Duración |
|---|---|---|---|
| E2E-01 | Carga del login | ✅ | 1,5 s |
| E2E-02 | Usuario inexistente → mensaje de error | ✅ | 2,8 s |
| E2E-03 | `/pacientes` sin sesión → login | ✅ | 1,4 s |
| E2E-04 | Login correcto → dashboard | ✅ | 2,1 s |
| E2E-05 | Listado y búsqueda de pacientes | ✅ | 2,8 s |
| E2E-06 | Cerrar sesión protege páginas internas | ✅ | 2,9 s |

**Tasa de éxito: 100 % (6/6)** · duración media 2,25 s por flujo.

**Interpretación:** los flujos críticos de autenticación y consulta funcionan. Durante la preparación, el login falló 6 veces por usar un usuario creado en **otro servidor** (`clinica-admin.duckdns.org`). La causa se identificó con la captura automática de Playwright y el código del login. No fue un defecto del sistema.

### 2.5 Evaluación manual

**26 puntos · 16 ✅ · 7 ⚠️ · 3 ❌ · índice de cumplimiento 75,0 %** (parcial = 0,5). Detalle en `evidencias/manual/lista-cotejo.md`.

## 3. Clasificación: errores, advertencias y falsos positivos

| Hallazgo reportado | Herramienta | Clasificación | Justificación |
|---|---|---|---|
| Página impide la caché atrás/adelante (`Cache-Control: no-store`) | Lighthouse | **Falso positivo / aceptado** | Es intencional: en un sistema clínico evita que, tras cerrar sesión, alguien presione "Atrás" en una PC compartida y vea datos de pacientes. |
| SEO 83–91 y "falta meta description" | Lighthouse | **Advertencia de baja prioridad** | Es un sistema interno detrás de login; no debe posicionarse en buscadores. Lo correcto es **impedir** la indexación (`noindex`), no optimizarla. |
| `robots.txt` inválido (51 errores) | Lighthouse | **Error real (bajo impacto)** | La causa es que el *front controller* redirige toda ruta inexistente al login, así que `/robots.txt` devuelve HTML. |
| "Navegación agéntica" / `llms.txt` | Lighthouse 13 | **No aplica** | Auditoría experimental orientada a agentes de IA; irrelevante para un sistema clínico privado. |
| CSS sin usar (31 KiB) | Lighthouse | **Advertencia aceptada** | Se usa Bootstrap completo desde un CDN; quitar CSS sin usar requiere un proceso de compilación que el proyecto no tiene. Impacto menor que el CSS bloqueante. |
| Contraste en el Dashboard: Lighthouse lo marca, axe no | Lighthouse vs. axe | **Discrepancia entre herramientas** | axe lo dejó como "revisión manual" en esa página, pero sí lo reportó en Pacientes y Crear paciente con el mismo color (2,86:1). Se considera un error real. |
| Campo "Usuario" sin etiqueta | Lighthouse + axe + manual | **Error confirmado (triangulado)** | Tres fuentes independientes coinciden. |
| DNI/teléfono aceptan letras | Solo manual | **Error real no detectable por herramientas** | Es una regla de negocio; ninguna herramienta automática la evalúa. |

## 4. Causas raíz

| Causa raíz | Hallazgos que explica |
|---|---|
| **C1. El color institucional es configurable sin validar el contraste.** El valor por defecto del sistema es `#0d6efd` (4,50:1, aprueba AA), pero en producción se configuró `#349cfe` desde *Configuración* (2,86:1). | Contraste en encabezado, menú y botones de todas las páginas (Lighthouse, axe, M17) |
| **C2. Las vistas usan `<label>` sin `for` ni `id` en el campo.** Patrón repetido en los formularios. | `label`, `select-name` (axe), M14 |
| **C3. Botones de acción solo con ícono, sin texto accesible.** | `button-name`, `link-name` (axe), M13 |
| **C4. La validación del servidor solo comprueba que el campo no esté vacío; no hay reglas de formato.** | M11, CMP de 8 dígitos, M20 |
| **C5. Las cabeceras de seguridad no se configuraron en el servidor web.** El despliegue priorizó HTTPS y WAF. | Observatory D (30/100) |
| **C6. Las dependencias de estilo se cargan desde un CDN externo y bloquean el primer renderizado.** | FCP móvil 2,0–2,6 s, render-blocking 1 600 ms |
| **C7. El *front controller* captura todas las rutas, incluidos `/robots.txt` y `/favicon.ico`.** | robots.txt inválido, favicon 404 (Prácticas 96), M26 |
| **C8. El diseño no contempla navegación colapsable en pantallas pequeñas.** | M22, M23 |
| **C9. La documentación de instalación local se reutilizó como documentación pública sin separar los datos de producción.** | H11: credenciales de prueba en el README público |

## 5. Priorización por impacto

Criterios: **Impacto** (3 = afecta seguridad, datos o acceso de personas con discapacidad · 2 = afecta la eficiencia del trabajo · 1 = cosmético) × **Alcance** (3 = todas las páginas · 2 = un módulo · 1 = un elemento), dividido entre el **Esfuerzo** (1 = horas · 2 = un día · 3 = varios días).

| ID | Hallazgo | Impacto | Alcance | Esfuerzo | Puntaje | Prioridad |
|---|---|---|---|---|---|---|
| H1 | Faltan 4 cabeceras de seguridad (Observatory D) | 3 | 3 | 1 | **9,0** | Alta |
| H2 | Contraste 2,86:1 en encabezado y menú | 3 | 3 | 1 | **9,0** | Alta |
| H3 | Formularios con etiquetas no asociadas (10 campos) | 3 | 2 | 1 | **6,0** | Alta |
| H4 | Botones/enlaces de ícono sin nombre (30 elementos) | 3 | 2 | 1 | **6,0** | Alta |
| H5 | Sin validación de formato de DNI, teléfono y CMP | 3 | 2 | 2 | **3,0** | Alta (integridad de datos clínicos) |
| H6 | Menú no colapsable en móvil | 2 | 3 | 2 | **3,0** | Media |
| H7 | CSS bloqueante: FCP móvil 2,6 s | 2 | 3 | 2 | **3,0** | Media |
| H8 | robots.txt inválido y sin `noindex` | 1 | 3 | 1 | **3,0** | Baja |
| H9 | Favicon 404 | 1 | 3 | 1 | **3,0** | Baja |
| H10 | Confirmación genérica, tabla móvil y sin textos de ayuda | 2 | 2 | 2 | **2,0** | Baja |

| H11 | Credenciales de prueba (incluido `admin`) publicadas en el README de un repositorio **público**, apuntando al sitio en producción | 3 | 3 | 1 | **9,0** | Alta (verificar) |

H11 no se comprobó contra el sitio, por ética: no se intentó entrar con esas credenciales. Se clasifica como **riesgo de exposición** que el administrador debe verificar y, si aplica, rotar.

H5 sube a prioridad **Alta** pese a su puntaje: un DNI mal registrado puede asociar historias clínicas, recetas o comprobantes al paciente equivocado.

## 6. Fortalezas encontradas

- Login con mensaje genérico ("Usuario o contraseña incorrectos") para usuario inexistente o inactivo: **evita la enumeración de usuarios**. Lo comprueba E2E-02.
- **Bloqueo por fuerza bruta**: 5 intentos → 15 minutos (verificado en el código).
- **Control de acceso por rol en el servidor**: Recepción recibe 403 en `/usuarios` aunque escriba la URL (M19).
- Cookie de sesión con `Secure`, `HttpOnly` y `SameSite=Lax` (Observatory ✅).
- Rutas internas protegidas sin sesión (E2E-03, E2E-06).
- Páginas 404/403 propias, rendimiento en escritorio 99/100, TBT 0 ms y CLS ≈ 0.

## 7. Conclusión del diagnóstico

El sistema es **funcional y rápido en escritorio** (E2E 100 %, Lighthouse 99) y tiene **buenos controles de autenticación**. Sus debilidades se concentran en tres áreas: **cabeceras de seguridad** (Observatory D), **accesibilidad de formularios y botones** (56 elementos con violaciones WCAG, 26 críticos) y **validación de datos** (formatos de documento sin control). La mayoría tiene **causas raíz simples y localizadas** (C1–C5): corregirlas tiene bajo esfuerzo y alto impacto.
