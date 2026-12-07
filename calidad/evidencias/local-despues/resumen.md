# Mediciones "después" en local

Mismo entorno que la línea base (`evidencias/local-antes/resumen.md`): XAMPP, `http://localhost/clinica-calidad/public/`, color `#349cfe`, usuario `qa_tester` (Recepción).

## A1 – Cabeceras de seguridad (06/12/2026)

**Cambio:** bloque `mod_headers` al final de `public/.htaccess`.

| Cabecera | Antes | Después |
|---|---|---|
| Content-Security-Policy | ❌ ausente | ✅ `default-src 'self'` · scripts, estilos y fuentes solo del sitio y de `cdn.jsdelivr.net` · `object-src 'none'` · `frame-ancestors 'none'` |
| Strict-Transport-Security | ❌ ausente | ✅ `max-age=31536000; includeSubDomains` |
| X-Frame-Options | ❌ ausente | ✅ `DENY` |
| X-Content-Type-Options | ❌ ausente | ✅ `nosniff` |
| Referrer-Policy | ❌ ausente | ✅ `strict-origin-when-cross-origin` |
| X-Powered-By | ⚠️ `PHP/8.2.12` | ✅ eliminada |
| **Cabeceras de seguridad presentes** | **0 / 5** | **5 / 5** |

**Regresión:** `npx playwright test` → **8 passed (17.5 s)**. Los conteos de axe no cambian (42), como se esperaba: A1 no toca el HTML.

**Limitación:** la CSP permite `'unsafe-inline'` en scripts y estilos porque 21 vistas usan `<script>`, `onclick` o `style=` dentro del HTML. Eliminarlo (pasar a archivos `.js` o usar *nonces*) queda como mejora futura. Observatory penaliza esta concesión con −20 en lugar de −25. Con las demás cabeceras, la puntuación estimada al desplegar es de **~80 (B+)**, frente a **30 (D)**. Se confirmará con Observatory en producción (Fase 2), porque Observatory no puede analizar `localhost`.

Evidencia: `evidencias/local-despues/cabeceras.txt`, `evidencias/regresion-a1/`.

## A2 – Contraste (06/12/2026)

**Cambios (7 archivos, +38 / −6 líneas):**
- `config/helpers.php`: funciones `luminancia()`, `contrasteConBlanco()` y `colorTexto()` (fórmula WCAG 2.1).
- `ConfiguracionController.php`: rechaza un color principal con contraste < 4,5:1 frente al blanco. **Corrige la causa raíz C1.**
- `public/css/style.css`: pie `#777` → `#6c757d`; `btn-outline-secondary` → `#495057`; `btn-link` → `#0a58ca`.
- 4 vistas (Dashboard, Citas, Historia, Triaje): el texto de la insignia de estado usa `colorTexto()`. "Confirmada" pasa a texto negro.
- Dato: el color principal se cambió en *Configuración* de `#349cfe` a `#0a58ca`.

**Prueba de la validación:** al intentar guardar `#349cfe`, el sistema muestra *"El color principal tiene poco contraste con el texto blanco (2,86:1). Elige un tono más oscuro…"* (captura).

| Página | color-contrast antes | después |
|---|---|---|
| Login | 1 | 0 |
| Dashboard | 6 | 0 |
| Pacientes | 8 | 0 |
| Pacientes / crear | 6 | 0 |
| **Total** | **21** | **0** |

Total de elementos con violaciones axe: **42 → 21**. Regresión: **8 passed (20.2 s)**.

Evidencia: `evidencias/regresion-a2/axe/*.json`, captura del mensaje de validación.

## A3 – Etiquetas asociadas (06/12/2026)

**Cambios:** `app/views/auth/login.php` (campo Usuario) y `app/views/pacientes/formulario.php` (10 campos). Cada `<label>` tiene `for="X"` y su campo `id="X"`. Comprobación manual: al hacer clic en el texto de la etiqueta, el cursor pasa al campo.

| Página | Regla | Antes | Después |
|---|---|---|---|
| Login | label | 1 | 0 |
| Pacientes / crear | label | 8 | 0 |
| Pacientes / crear | select-name | 2 | 0 |
| **Total** | | **11** | **0** |

Total de elementos con violaciones axe: **42 → 10**. Login, Dashboard y Pacientes/crear quedan **sin violaciones**. Regresión: **8 passed (19.1 s)**.

Evidencia: `evidencias/regresion-a3/axe/*.json`.

## A4 – Nombre accesible en botones de ícono (06/12/2026)

**Cambios:**
- `config/helpers.php`: `botonPost()` agrega `aria-label` cuando recibe `titulo`. Así se corrigen **todos** los botones de estado del sistema que ya usaban `titulo`.
- `app/views/pacientes/index.php`: ver ficha, editar y desactivar/activar tienen `title` (ayuda visible al pasar el mouse) y `aria-label` con el nombre del paciente (por ejemplo, "Editar paciente Rojas Carmen"). Los íconos llevan `aria-hidden="true"`.

| Página | Regla | Antes | Después |
|---|---|---|---|
| Pacientes | button-name | 5 | 0 |
| Pacientes | link-name | 5 | 0 |

**Resultado de accesibilidad automatizada (A2 + A3 + A4):** violaciones axe WCAG 2 A/AA **42 → 0** en las 4 páginas (16 critical y 26 serious → 0). Regresión: **8 passed (15.8 s)**.

Evidencia: `evidencias/regresion-a4/axe/*.json`.

## A5 – Validación de formato de documento y teléfono (07/12/2026)

**Cambios:**
- `PacienteController.php`, método `validar()`: reglas por tipo de documento (DNI = 8 dígitos; CE = 9 a 12 letras o números; pasaporte = 6 a 12 letras o números) y teléfono = 9 dígitos. Ahora es el **servidor** el que rechaza el dato, no solo el navegador.
- `pacientes/formulario.php`: DNI con `pattern`, `maxlength` e `inputmode="numeric"`; un script cambia la regla según el tipo de documento. Teléfono `type="tel"` con `pattern="[0-9]{9}"`. Textos de ayuda bajo cada campo, enlazados con `aria-describedby`.
- Pruebas nuevas en `tests/e2e.spec.js`:
  - **E2E-07**: desactiva la validación del navegador y envía el DNI `12AB5678`. El servidor debe responder con el error "8 dígitos".
  - **E2E-08**: el teléfono `98765abcd` debe quedar marcado como inválido en el formulario.

| Caso | Antes | Después |
|---|---|---|
| DNI con letras (`12AB5678`) | Aceptado (lista de cotejo M11, captura 6, producción) | Rechazado por el servidor (E2E-07 ✅) y por el navegador ("8 dígitos", captura) |
| Teléfono con letras | Aceptado (M11) | Marcado como inválido (E2E-08 ✅) y rechazado por el servidor |
| Texto de ayuda del formato | No existe (M20 ❌) | Visible bajo DNI y teléfono (M20 ✅) |
| Casos inválidos rechazados | 0 % | **100 %** |

Regresión: **10 passed (19,0 s)**, con axe en 0 en las 4 páginas.

**Limitación:** no se pudo medir E2E-07 y E2E-08 *antes* del arreglo en local, porque el código se aplicó antes de agregar las pruebas. El "antes" se sustenta en la evaluación manual M11 (producción) y en la revisión del código original (solo validaba que el documento no estuviera vacío).

Evidencia: `evidencias/regresion-a5/`, captura del aviso "Utiliza un formato que coincida… 8 dígitos".

## A6, A8 y A9 – Cabecera HTML: carga, indexación y favicon (07/12/2026)

**Cambios (7 archivos, +40 / −5 líneas):**
- **A6:** `preconnect` a `cdn.jsdelivr.net`. Bootstrap Icons se carga con `preload` + `onload`, sin bloquear el renderizado, con `<noscript>` de respaldo. `@font-face` de los íconos con `font-display: swap` en `style.css` y `login.css`.
- **A8:** `public/robots.txt` (`Disallow: /`), y `<meta name="robots" content="noindex, nofollow">` y `meta description` en el layout, el login y las páginas de error.
- **A9:** `public/favicon.svg` (cruz médica sobre `#0a58ca`) y `<link rel="icon">` en las 3 plantillas.

| Verificación | Antes | Después |
|---|---|---|
| `robots.txt` | En producción devolvía HTML de la app (51 errores de Lighthouse) | `200 OK`, texto plano con `Disallow: /` |
| Favicon | `/favicon.ico` → 404 (consola) | `favicon.svg` → `200 OK`, `image/svg+xml` |
| `meta robots` / `meta description` | Ausentes | Presentes en las 3 plantillas |

Regresión: **10 passed**. La mejora de rendimiento (FCP) se mide con Lighthouse al final, junto con A7.

Evidencia: `evidencias/local-despues/robots.txt.txt`, `evidencias/local-despues/favicon.txt`, `evidencias/regresion-a6/`.

## A7 – Menú lateral como Offcanvas en móvil (07/12/2026)

**Cambios:**
- `sidebar.php`: el menú es un `offcanvas-md offcanvas-start` (`#menuLateral`), con encabezado "Menú", botón de cierre accesible y `<nav aria-label="Menú principal">`.
- `header.php`: botón ☰ (`aria-label="Abrir menú"`, `aria-controls`), visible solo por debajo de 768 px.
- `style.css`: en escritorio se restauran el fondo y el borde del menú (se ve igual que antes). En móvil el panel mide 280 px y el encabezado pasa a dos filas en lugar de encimarse.
- Prueba nueva **E2E-09** (viewport de 400 × 700): el título es visible sin scroll, el menú empieza oculto y se abre con ☰.

| Verificación a 400 px | Antes | Después |
|---|---|---|
| Primera pantalla | Ocupada por los 12 enlaces del menú (M22 ⚠️, sev. 3) | Muestra "Bienvenido" y los indicadores |
| Acceso al menú | Siempre desplegado | Botón ☰ → panel lateral; se cierra con X o Esc |
| E2E-09 | — | ✅ |

Regresión: **11 passed**. Prueba manual: el menú abre y cierra correctamente (capturas con el menú cerrado y abierto).

**Nota:** la primera ejecución de E2E-09 falló porque la prueba hacía clic en ☰ antes de que terminara de cargar `bootstrap.bundle.min.js`. Se corrigió en la prueba con `waitForLoadState('load')`. A mano funcionaba.

## Commits en la rama `calidad`

| Commit | Acción |
|---|---|
| `56e4ce3` | A1 cabeceras de seguridad |
| `c8c2ebb` | A2 contraste (incluye `aria-label` en `botonPost`, de A4) |
| `74a181f` | A3 etiqueta del login |
| `ec1ce36` | A4 botones accesibles de pacientes |
| `e242045` | A5 validación de documento y teléfono (incluye las etiquetas del formulario, de A3) |
| `9e7db51` | A6, A8 y A9: íconos sin bloqueo, robots.txt + noindex, favicon |
| `4d684b8` | A7 menú Offcanvas en móvil |
