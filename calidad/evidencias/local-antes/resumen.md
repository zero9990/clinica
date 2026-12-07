# Línea base local ("antes" en local)

- **Fecha:** 06/12/2026
- **Entorno:** XAMPP (Apache + PHP + MariaDB) en Windows 11 · `http://localhost/clinica-calidad/public/` · rama `calidad` sin mejoras aplicadas
- **Configuración igualada a producción:** color institucional `#349cfe` (confirmado en el JSON de axe), usuario `qa_tester` con rol Recepción
- **Diferencia conocida con producción:** la base local tiene los datos de ejemplo del script: 5 pacientes en lugar de 51, y 2 citas hoy. Por eso el "antes" y el "después" se comparan **ambos en local**.

## Playwright E2E + axe

`8 passed (18.3s)`: E2E-01 a E2E-06 ✅. AXE-01 y AXE-02 ✅ (las pruebas de axe registran las violaciones, no fallan por ellas).

| Página | Regla axe | Impacto | Elementos |
|---|---|---|---|
| Login | color-contrast | serious | 1 |
| Login | label | critical | 1 |
| Dashboard | color-contrast | serious | 6 |
| Pacientes | button-name | critical | 5 |
| Pacientes | link-name | serious | 5 |
| Pacientes | color-contrast | serious | 8 |
| Pacientes / crear | label | critical | 8 |
| Pacientes / crear | select-name | critical | 2 |
| Pacientes / crear | color-contrast | serious | 6 |
| **Total** | | | **42** (16 critical, 26 serious) |

### Origen de los 21 problemas de contraste

| Elemento | Colores | Contraste | Cantidad |
|---|---|---|---|
| Encabezado, marca, usuario y menú activo | blanco sobre `#349cfe` (color institucional) | 2,86:1 | 15 |
| Pie de página | `#777777` sobre blanco | 4,47:1 | 3 |
| Insignia "Confirmada" (Dashboard) | blanco sobre `#0dcaf0` (`bg-info` de Bootstrap) | 1,95:1 | 1 |
| Botón "Buscar" (`btn-outline-secondary`) | `#6c757d` sobre fondo `#f4f6f9` | 4,33:1 | 1 |
| Enlace "Limpiar" (`btn-link`) | `#0d6efd` sobre fondo `#f4f6f9` | 4,15:1 | 1 |
| **Total** | | | **21** |

### Agrupado por acción del plan

| Acción | Reglas | Antes (local) | Meta |
|---|---|---|---|
| A2 Contraste | color-contrast | 21 | 0 |
| A3 Etiquetas | label + select-name | 11 | 0 |
| A4 Botones accesibles | button-name + link-name | 10 | 0 |

**Notas:**
- En producción, `button-name` y `link-name` sumaron 30 porque la tabla de Pacientes muestra 15 filas. En local hay 5 filas, así que suman 10. El defecto es el mismo (un botón sin texto por fila); solo cambia la cantidad de filas.
- El Dashboard local tiene 6 problemas de contraste (en producción, 0) porque los datos locales sí tienen "Citas de hoy". Además, axe solo evalúa lo que está en pantalla al cargar.
- Una corrida anterior del mismo día se descartó: el color configurado era `#ff0000` y no representaba a producción.

## Lighthouse (DevTools, modo Navegación)

| Página | Dispositivo | Rendimiento | Accesibilidad | Prácticas rec. | SEO | FCP | LCP | TBT | CLS |
|---|---|---|---|---|---|---|---|---|---|
| Login | Escritorio | 100 | 84 | 100 | 90 | 0,7 s | 0,7 s | 0 ms | 0 |
| Login | Móvil | 99 | 84 | 100 | 90 | 1,7 s | 1,7 s | 0 ms | 0 |
| Dashboard | Escritorio | 100 | 91 | 100 | 90 | 0,6 s | 0,6 s | 0 ms | 0,001 |
| Dashboard | Móvil | 98 | 91 | 100 | 90 | 1,9 s | 1,9 s | 0 ms | 0,003 |

Auditorías no aprobadas:
- **Login:** `color-contrast`, `label`, `landmark-one-main`, `meta-description`, `render-blocking-insight`, `font-display-insight`, `network-dependency-tree-insight`, `unused-css-rules`, `cache-insight`.
- **Dashboard:** las mismas, excepto `label` y `landmark-one-main`. En móvil se suma `first-contentful-paint` (0,86).

**Diferencias con producción y cómo se tratan:**
- **Rendimiento:** en local es mayor porque no hay latencia de red hasta AWS. Para A6 se compara local con local: FCP móvil del Dashboard **1,9 s** antes, y la auditoría `render-blocking-insight`.
- **Prácticas recomendadas 100 y SEO 90 (no 83):** Lighthouse busca `/favicon.ico` y `/robots.txt` en la **raíz del dominio**. En local esa raíz es `http://localhost/`, la página de XAMPP, y no la aplicación. Por eso los hallazgos H8 y H9 **no se reproducen con Lighthouse en local**. A8 y A9 se verifican pidiendo directamente `public/robots.txt` y `public/favicon.ico` con `curl`, y en producción, con Lighthouse, después del despliegue.

## Cabeceras HTTP (`curl -sI .../public/login`)

```
HTTP/1.1 200 OK
Server: Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12
X-Powered-By: PHP/8.2.12
Set-Cookie: PHPSESSID=…; path=/clinica-calidad/public/; HttpOnly; SameSite=Lax
Cache-Control: no-store, no-cache, must-revalidate
Content-Type: text/html; charset=UTF-8
```

| Cabecera | Antes (local) |
|---|---|
| Content-Security-Policy | ❌ ausente |
| Strict-Transport-Security | ❌ ausente (en HTTP local el navegador la ignora; se valida en producción con HTTPS) |
| X-Frame-Options | ❌ ausente |
| X-Content-Type-Options | ❌ ausente |
| Referrer-Policy | ❌ ausente |
| X-Powered-By | ⚠️ expone la versión de PHP |

La cookie no tiene `Secure` en local porque el sitio local va por HTTP. Es lo esperado: en producción sí la tiene (`esHttps()`).

Evidencia: `evidencias/local-antes/lighthouse/*.json`, `evidencias/local-antes/cabeceras.txt`, `evidencias/local-antes/axe/*.json`, `evidencias/local-antes/e2e-html/`, `evidencias/local-antes/e2e-resultados.json`.
