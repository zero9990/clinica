# Gestión de Calidad Web — Proyecto final

Evaluación de calidad del **Sistema de Gestión para una Clínica** y mejoras aplicadas con mediciones *antes / después*.

| | |
|---|---|
| **Sitio evaluado (producción)** | https://mi-clinica.duckdns.org |
| **Curso** | Gestión de Calidad Web · APSW 2026-II |
| **Rama** | `calidad`. La rama `main` no se modificó: es la entrega de otro curso y es lo que está desplegado |
| **Período** | Diagnóstico 06/12/2026 · mejoras A1–A9 del 06 al 07/12/2026 |

---

## Contenido

1. [Qué hay en esta rama](#1-qué-hay-en-esta-rama)
2. [Estructura de la carpeta `calidad`](#2-estructura-de-la-carpeta-calidad)
3. [Evaluaciones aplicadas](#3-evaluaciones-aplicadas)
4. [Resultados en una tabla](#4-resultados-en-una-tabla)
5. [Cómo reproducir las pruebas](#5-cómo-reproducir-las-pruebas)
6. [Credenciales de prueba](#6-credenciales-de-prueba)
7. [Uso responsable de datos y herramientas](#7-uso-responsable-de-datos-y-herramientas)
8. [Créditos y licencias](#8-créditos-y-licencias)

---

## 1. Qué hay en esta rama

- **Carpeta `calidad/`**: pruebas automatizadas, evidencias, diagnóstico, plan de mejora, resultados, gráficos e informe.
- **Mejoras al código de la aplicación**: un commit por acción del plan.

| Commit | Acción | Cambio |
|---|---|---|
| `56e4ce3` | A1 | Cabeceras de seguridad (CSP, HSTS, X-Frame-Options, nosniff, Referrer-Policy) y se oculta `X-Powered-By` · `public/.htaccess` |
| `c8c2ebb` | A2 | Validación de contraste WCAG del color principal y color de texto automático en badges · `config/helpers.php`, `ConfiguracionController.php` |
| `74a181f` | A3 | Etiquetas asociadas (`for`/`id`) en el login |
| `ec1ce36` | A4 | Nombre accesible (`aria-label`/`title`) en botones de ícono |
| `e242045` | A5 + A3 | Validación de DNI/CE/pasaporte y teléfono en cliente y servidor; etiquetas del formulario de pacientes |
| `9e7db51` | A6, A8, A9 | Íconos sin bloquear el renderizado (`font-display: swap`), `noindex` + `robots.txt`, favicon |
| `4d684b8` | A7 | Menú lateral plegable (☰) en móvil |
| `70476a5` | A6 | Corrección de la regresión de CLS que causaron los íconos diferidos |

Para ver todos los cambios frente a `main`: `git diff main...calidad`, o en GitHub: `compare/main...calidad`.

## 2. Estructura de la carpeta `calidad`

```
calidad/
├── README.md                  ← este archivo
├── package.json               ← dependencias (Playwright + axe-core)
├── playwright.config.js       ← URL base y carpeta de salida por variables de entorno
├── .env.test.example          ← plantilla del usuario de prueba (copiar a .env.test)
├── tests/
│   ├── e2e.spec.js            ← E2E-01 … E2E-09 (flujos funcionales)
│   └── accesibilidad.spec.js  ← AXE-01, AXE-02 (axe-core, WCAG 2 A/AA)
├── evidencias/
│   ├── axe/, e2e-resultados.json   ← corrida inicial contra producción
│   ├── manual/lista-cotejo.md      ← evaluación heurística (26 puntos)
│   ├── local-antes/                ← línea base local: axe, Lighthouse, cabeceras, resumen.md
│   ├── regresion-a1 … a7/          ← pruebas repetidas tras cada mejora
│   └── local-despues/              ← medición final: Lighthouse, cabeceras, robots, favicon, resumen.md
└── informe/
    ├── 01-diagnostico.md
    ├── 02-plan-mejora.md
    ├── 03-antes-despues.md
    ├── graficos/              ← generar.js + 3 gráficos (SVG y PNG)
    ├── generar-informe.js     ← genera el .docx sin dependencias externas
    └── Informe-Calidad-Web.docx
```

## 3. Evaluaciones aplicadas

| # | Tipo | Herramienta | ¿Automatizada? | Evidencia |
|---|---|---|---|---|
| 1 | Rendimiento | Lighthouse 13 (Chrome DevTools) | Sí | `evidencias/local-*/lighthouse/*.json` |
| 2 | Accesibilidad | axe-core 4 vía Playwright + Lighthouse | Sí | `evidencias/**/axe/*.json` |
| 3 | SEO | Lighthouse | Sí | igual que (1) |
| 4 | Seguridad (cabeceras HTTP) | Mozilla HTTP Observatory (producción) · `curl -I` (local) | Sí | capturas en el informe · `evidencias/local-*/cabeceras.txt` |
| 5 | Funcional E2E | Playwright · Chromium | Sí | `evidencias/**/e2e-resultados.json` |
| 6 | Manual heurística | Lista de cotejo (Nielsen + responsive + contenido) | No | `evidencias/manual/lista-cotejo.md` |

## 4. Resultados en una tabla

| Indicador | Antes | Después |
|---|---|---|
| Violaciones axe WCAG 2 A/AA (4 páginas) | 42 (16 críticas, 26 graves) | **0** |
| Lighthouse Accesibilidad, Login / Dashboard | 84 / 91 | **98 / 100** |
| Cabeceras de seguridad (de 5) | 0 | **5** |
| Pruebas Playwright en verde | 8 / 8 | **11 / 11** |
| Índice de la lista de cotejo | 75,0 % | **94,2 %** |

Se cumplieron 18 de 20 indicadores. El detalle, junto con lo que no se logró, está en `informe/03-antes-despues.md`.

## 5. Cómo reproducir las pruebas

### 5.1 Requisitos

- **Node.js 18 o superior** (se usó Node 24).
- La aplicación funcionando en local, con XAMPP. Sigue las instrucciones del `README.md` de la raíz e importa `database/clinica_db.sql`.

### 5.2 Instalación (una sola vez)

```bash
cd calidad
npm install
npx playwright install chromium
```

Copia la plantilla y completa la contraseña del usuario de prueba (ver [sección 6](#6-credenciales-de-prueba)):

```bash
copy .env.test.example .env.test      # Windows (CMD)
cp .env.test.example .env.test        # Linux / macOS
```

### 5.3 Ejecutar las pruebas

Las variables `BASE_URL` y `SALIDA` eligen el sitio y la carpeta de evidencias. Si no se definen, se usa producción y la carpeta `evidencias/`.

**Windows (CMD / Cmder):**
```bat
set "BASE_URL=http://localhost/clinica-calidad/public/"
set "SALIDA=evidencias/mi-corrida"
npx playwright test
```

**PowerShell:**
```powershell
$env:BASE_URL = "http://localhost/clinica-calidad/public/"
$env:SALIDA = "evidencias/mi-corrida"
npx playwright test
```

Ver el reporte HTML de esa corrida:
```bash
npx playwright show-report evidencias/mi-corrida/e2e-html
```

Cada corrida genera en `SALIDA`:
- `e2e-resultados.json`: resultado de los 11 tests.
- `axe/*.json`: violaciones por página.
- `e2e-html/`: reporte HTML con capturas y trazas. **No se sube al repositorio** (ver sección 7).

### 5.4 Condiciones de la línea base

Para repetir la medición "antes" en las mismas condiciones del informe:

1. Haz checkout del commit anterior a A1: `git checkout 56e4ce3~1` (vuelve después con `git checkout calidad`).
2. En **Configuración**, usa el color principal `#349cfe`, igual que producción. En el código "después", ese color se rechaza: es la mejora A2.
3. Deja la clínica sin logo, como en la medición: `UPDATE configuracion SET logo = NULL WHERE id_config = 1;`
4. Inicia sesión con un usuario de rol **Recepción**.

**Lighthouse** se ejecuta a mano en Chrome DevTools (pestaña *Lighthouse*, modo *Navigation*, móvil y escritorio). Para el Dashboard, desmarca *Clear storage* para conservar la sesión. Exporta el resultado como JSON.

**Cabeceras:**
```bash
curl -sI http://localhost/clinica-calidad/public/login
```

### 5.5 Regenerar gráficos e informe

```bash
node informe/graficos/generar.js     # SVG + PNG (los PNG usan el Chromium de Playwright)
node informe/generar-informe.js      # informe/Informe-Calidad-Web.docx
```

Al abrir el `.docx` en Word, acepta actualizar los campos para que se genere el índice. Luego usa **Archivo → Exportar → PDF**.

## 6. Credenciales de prueba

| Entorno | Usuario | Rol | Contraseña |
|---|---|---|---|
| Local (XAMPP) | `recepcion` | Recepción | La del `README.md` raíz, sección 1. Se crea al importar `database/clinica_db.sql` |
| Producción | `qa_tester` | Recepción | **Se entrega al docente por Moodle**, no en este repositorio |

- Las pruebas leen el usuario y la contraseña desde `calidad/.env.test` (`TEST_USER`, `TEST_PASS`). Ese archivo está en `.gitignore` y **nunca se sube**.
- `qa_tester` es una cuenta creada solo para esta evaluación, con el rol de menor privilegio que permite recorrer los flujos. Se desactivará al cerrar el curso.

## 7. Uso responsable de datos y herramientas

- **Pruebas en producción de solo lectura.** Contra `mi-clinica.duckdns.org` no se crearon, editaron ni borraron registros. Las pruebas que escriben datos (E2E-07, en la que el servidor rechaza el DNI) solo se corrieron en local.
- **Sin pruebas agresivas.** No se hicieron pruebas de carga, escaneo de vulnerabilidades ni fuerza bruta. El sitio tiene WAF y usuarios reales. Observatory solo lee cabeceras públicas.
- **Credenciales publicadas (hallazgo H11).** El README raíz publica credenciales de demostración. Por ética, **no se probaron contra producción**. Se reportan como riesgo para que el administrador las verifique y las rote.
- **Datos personales.** En las capturas se difuminó cualquier registro que pudiera pertenecer a una persona real, y la lista de cotejo no incluye nombres.
- **Trazas de Playwright excluidas.** Las trazas (*View trace*) graban lo que se escribe en el login, incluida la contraseña. Por eso `evidencias/**/e2e-html/`, `test-results/` y `playwright-report/` están en `.gitignore`. Como evidencia se conservan los JSON y las capturas del reporte.
- **Rama separada.** Las mejoras se hicieron en `calidad` sin tocar `main` ni el servidor. Desplegarlas y volver a medir en producción es la Fase 2 del plan.

## 8. Créditos y licencias

| Herramienta / recurso | Uso | Licencia |
|---|---|---|
| [Playwright](https://playwright.dev) | Pruebas E2E y generación de PNG | Apache-2.0 |
| [axe-core](https://github.com/dequelabs/axe-core) y [@axe-core/playwright](https://github.com/dequelabs/axe-core-npm) | Auditoría WCAG 2 A/AA | MPL-2.0 |
| [Lighthouse](https://github.com/GoogleChrome/lighthouse) (Chrome DevTools) | Rendimiento, accesibilidad, buenas prácticas, SEO | Apache-2.0 |
| [Mozilla HTTP Observatory](https://developer.mozilla.org/en-US/observatory) | Calificación de cabeceras de seguridad | Servicio gratuito de Mozilla (código MPL-2.0) |
| [Bootstrap 5.3](https://getbootstrap.com) y [Bootstrap Icons 1.11](https://icons.getbootstrap.com) | Interfaz de la aplicación (CDN jsDelivr) | MIT |
| curl | Lectura de cabeceras HTTP | curl license (tipo MIT) |
| Heurísticas de usabilidad de Jakob Nielsen (Nielsen Norman Group, 1994) | Base de la lista de cotejo | Referencia académica |
| WCAG 2.1 (W3C) | Criterios de accesibilidad y fórmula de contraste | W3C Document License |

Los scripts de esta carpeta (`tests/`, `playwright.config.js`, `informe/graficos/generar.js`, `informe/generar-informe.js`) son trabajo propio para el curso. El código de la aplicación pertenece al proyecto *Sistema de Gestión para una Clínica* (rama `main`).
