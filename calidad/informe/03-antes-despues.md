# Resultados antes / después

**Período:** línea base del 06/12/2026 · mejoras A1–A9 aplicadas del 06/12 al 07/12/2026 en la rama `calidad` (8 commits).
**Comparación válida:** el "antes" y el "después" se midieron en el **mismo entorno local**: XAMPP (Apache 2.4.58 + PHP 8.2.12 + MariaDB), `http://localhost/clinica-calidad/public/`, color `#349cfe` antes, usuario `qa_tester` (Recepción), mismos datos y mismas herramientas.
Lo único que cambió entre las dos mediciones es el código. Las mediciones de producción (`mi-clinica.duckdns.org`) quedan como diagnóstico inicial y se repetirán en la Fase 2, después del despliegue.

Evidencias: `evidencias/local-antes/` y `evidencias/local-despues/` (cada una con su `resumen.md`), y `evidencias/regresion-a1` … `regresion-a7`.

## 1. Tabla antes / después por indicador

| # | Acción | Indicador | Herramienta | Antes | Meta | Después | ¿Cumple? |
|---|---|---|---|---|---|---|---|
| 1 | A1 | Cabeceras de seguridad presentes (CSP, HSTS, XFO, XCTO, Referrer-Policy) | `curl -I` | 0 / 5 | 5 / 5 | **5 / 5** | ✅ |
| 2 | A1 | Versión de PHP expuesta (`X-Powered-By`) | `curl -I` | Sí | No | **No** | ✅ |
| 3 | A1 | Puntuación Observatory (producción) | Mozilla Observatory | D (30) | ≥ B (70) | **~B+ (80) estimado** | ⏳ Fase 2 |
| 4 | A2 | Elementos con contraste insuficiente | axe | 21 | 0 | **0** | ✅ |
| 5 | A2 | El sistema impide guardar un color ilegible | Prueba manual | No | Sí | **Sí** (rechaza `#349cfe`, 2,86:1) | ✅ |
| 6 | A3 | Campos sin etiqueta asociada (`label` + `select-name`) | axe | 11 | 0 | **0** | ✅ |
| 7 | A4 | Botones y enlaces sin nombre (`button-name` + `link-name`) | axe | 10 | 0 | **0** | ✅ |
| 8 | A2–A4 | **Total de violaciones WCAG 2 A/AA** (4 páginas) | axe | **42** (16 críticas, 26 graves) | 0 | **0** | ✅ |
| 9 | A2–A4 | Lighthouse Accesibilidad, Login | Lighthouse | 84 | ≥ 95 | **98** | ✅ |
| 10 | A2–A4 | Lighthouse Accesibilidad, Dashboard | Lighthouse | 91 | ≥ 98 | **100** | ✅ |
| 11 | A5 | Documentos y teléfonos inválidos rechazados | Playwright E2E-07/08 | 0 % | 100 % | **100 %** | ✅ |
| 12 | A6 | Ahorro estimado por bloqueo de renderizado, Login móvil | Lighthouse | 1 050 ms | — | **150 ms** | ✅ |
| 13 | A6 | `font-display` de los íconos | Lighthouse | ❌ | ✅ | **✅** | ✅ |
| 14 | A6 | FCP móvil, Dashboard | Lighthouse | 1,93 s | ≤ 1,80 s | **2,09 s** | ❌ (ver 3.2) |
| 15 | A6 | FCP móvil, Login | Lighthouse | 1,71 s | — | **1,61 s** | ✅ |
| 16 | A7 | A 400 px, el título se ve sin scroll y el menú abre con ☰ | Playwright E2E-09 + manual | No | Sí | **Sí** | ✅ |
| 17 | A8 | `/robots.txt` responde texto plano | `curl -I` | HTML (51 errores) | 200 text/plain | **200 OK** | ✅ |
| 18 | A9 | Favicon disponible | `curl -I` | 404 | 200 | **200 OK** | ✅ |
| 19 | Todas | Pruebas automatizadas en verde | Playwright | 8 / 8 | 100 % | **11 / 11** | ✅ |
| 20 | Todas | Índice de la lista de cotejo manual | Lista de cotejo | 75,0 % | ≥ 90 % | **94,2 %** | ✅ |

**Resultado:** **18 de 20 indicadores cumplidos.** Uno queda pendiente de medir en producción (Observatory, Fase 2) y uno no se cumple: el FCP del Dashboard móvil (ver 3.2).

**Limitaciones de la medición:**
- Se hizo una sola corrida de Lighthouse por página y dispositivo, así que las métricas de tiempo varían ±10 % entre corridas.
- El Lighthouse del Dashboard de escritorio *antes* se tomó con la sesión de Administrador. El *después*, con `qa_tester`. Para Accesibilidad no cambia nada (el contenido evaluado es el mismo, salvo los enlaces del menú). Para tiempos, la diferencia es despreciable.

## 2. Lighthouse completo (local)

| Página | Dispositivo | Rendimiento | Accesibilidad | Prácticas rec. | SEO | FCP | CLS |
|---|---|---|---|---|---|---|---|
| Login | Escritorio | 100 → 99 | **84 → 98** | 100 → 100 | 90 → 60 | 0,69 → 0,70 s | 0 → 0 |
| Login | Móvil | 99 → 99 | **84 → 98** | 100 → 100 | 90 → 60 | 1,71 → 1,61 s | 0 → 0 |
| Dashboard | Escritorio | 100 → 99 | **91 → 100** | 100 → 100 | 90 → 60 | 0,58 → 0,70 s | 0,001 → 0 |
| Dashboard | Móvil | 98 → 97 | **91 → 100** | 100 → 100 | 90 → 60 | 1,93 → 2,09 s | 0,003 → 0 |

## 3. Interpretación

### 3.1 Accesibilidad: objetivo principal cumplido
Las 42 violaciones de axe bajaron a **0** y Lighthouse Accesibilidad llegó a **98–100**. El cambio más importante no es un número: **se corrigió la causa raíz C1**. El sistema ahora calcula el contraste (fórmula WCAG 2.1) y **no permite** volver a configurar un color ilegible. Sin esa validación, el defecto podía volver con un solo clic en *Configuración*.

El Login queda en 98 por `landmark-one-main`: la página no tiene un elemento `<main>`. Se agrega como mejora menor pendiente.

### 3.2 Rendimiento: mejora parcial y honesta
- **Sí mejoró** lo que la acción atacaba directamente: el ahorro estimado por recursos bloqueantes bajó de 1 050 ms a 150 ms en el Login móvil, y `font-display` pasó a aprobado.
- **El FCP del Dashboard móvil no alcanzó la meta** (2,09 s frente a 1,93 s). En `localhost` el servidor responde casi al instante, así que el FCP depende sobre todo de descargar `bootstrap.min.css` (≈ 30 KB) desde el CDN, que **sigue siendo bloqueante** porque sin él la página se vería sin estilos. Además, con una sola corrida por página, las diferencias de ±150 ms están dentro de la variación normal de Lighthouse. Las puntuaciones de Rendimiento (97–100) son prácticamente iguales antes y después.
- **Regresión detectada y corregida durante el proceso:** al cargar los íconos de forma diferida (A6), el encabezado móvil cambiaba de alto cuando aparecían los íconos, con un **CLS de 0,170**. Se corrigió reservando el espacio de cada ícono (commit `70476a5`), y el CLS volvió a **0**. Es un ejemplo de por qué cada mejora debe medirse otra vez.
- **Siguiente paso (Fase 2):** servir Bootstrap desde el propio servidor, con caché larga y solo el CSS que se usa (`unused-css-rules` sigue fallando), y medir en producción con 3 corridas (mediana).

### 3.3 SEO bajó de 90 a 60: es intencional
La acción A8 agrega `noindex, nofollow` porque es un **sistema clínico privado** que no debe aparecer en buscadores. Lighthouse lo penaliza (`is-crawlable`) porque supone que todo sitio quiere ser indexado. Es un **falso positivo aceptado**, con la misma lógica que la caché `no-store` del diagnóstico: la regla de la herramienta no aplica al contexto del sistema.

### 3.4 Seguridad
Las 5 cabeceras están presentes y la versión de PHP ya no se expone. La CSP permite `'unsafe-inline'` porque 21 vistas tienen scripts y estilos dentro del HTML. Por esa concesión, la puntuación estimada de Observatory en producción es **~80 (B+)** y no A. Quitar los scripts del HTML (pasarlos a archivos `.js`) queda como mejora futura.

## 4. Lista de cotejo manual: antes / después

| # | Punto | Antes | Después | Evidencia del después |
|---|---|---|---|---|
| M11 | Letras en campos numéricos | ❌ | ✅ | E2E-07, E2E-08, captura de A5 |
| M13 | Ayuda en botones de ícono | ⚠️ | ✅ | `title` + `aria-label` (A4), axe 0 |
| M14 | Etiquetas asociadas | ⚠️ | ✅ | axe `label` 0, clic en la etiqueta enfoca el campo |
| M17 | Contraste del encabezado y menú | ⚠️ | ✅ | axe `color-contrast` 0 |
| M20 | Texto de ayuda en formularios | ❌ | ✅ | Textos bajo DNI y teléfono (captura de A5) |
| M22 | Menú en móvil | ⚠️ | ✅ | E2E-09, capturas a 400 px |
| M26 | Favicon | ❌ | ✅ | `favicon.svg` 200 OK |
| M07 | Confirmación al desactivar | ⚠️ | ⚠️ | Pendiente: A10 (Fase 2) |
| M08 | Consistencia de nombres | ⚠️ | ⚠️ | Pendiente (cosmético) |
| M23 | Tabla en móvil | ⚠️ | ⚠️ | Pendiente: A10 (Fase 2) |

| Resultado | Antes | Después |
|---|---|---|
| ✅ Cumple | 16 | **23** |
| ⚠️ Parcial | 7 | **3** |
| ❌ No cumple | 3 | **0** |
| **Índice** | **75,0 %** | **94,2 %** |

Los 3 hallazgos de severidad 3 (M11, M14 y M22) quedaron resueltos.

## 5. Gráficos

Generados con `node informe/graficos/generar.js` (SVG y PNG en `informe/graficos/`):

1. `g1-axe-violaciones`: violaciones de axe por página, antes y después (42 → 0).
2. `g2-lighthouse-accesibilidad`: Lighthouse Accesibilidad (84 → 98, 91 → 100).
3. `g3-lista-cotejo`: lista de cotejo apilada por estado (75,0 % → 94,2 %).

## 6. Pendiente para la Fase 2 (14–18/12/2026)

| Pendiente | Origen |
|---|---|
| Desplegar la rama `calidad` en producción y repetir las 6 evaluaciones (incluido Observatory) | Plan, sección 3 |
| A10: modal de confirmación con el nombre del paciente; tabla compacta en móvil | M07, M23 |
| A11: verificar y rotar las credenciales publicadas en el README | H11 |
| Logo con `width`/`height` (o `aspect-ratio`) para evitar CLS cuando hay logo | Observado en la medición |
| `<main>` en el Login (`landmark-one-main`) | Lighthouse |
| Bootstrap servido localmente y reducción del CSS sin usar | A6, sección 3.2 |
| Quitar `'unsafe-inline'` de la CSP | A1, sección 3.4 |
