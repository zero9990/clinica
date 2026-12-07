# Plan de mejora

**Base:** diagnóstico del 06/12/2026 (`01-diagnostico.md`).
**Estrategia:** las mejoras se implementan en la rama `calidad` del repositorio (carpeta `clinica-calidad`), sin alterar la rama `main`, que es la versión entregada en el curso Servicios Cloud. La medición "después" se hace sobre esa rama, en un entorno local que replica el servidor (Apache + PHP + MariaDB), con las mismas herramientas y configuración que la línea base.

**Fases:**
- **Fase 1 (aplicada y medida en este proyecto):** acciones A1–A9, del 07/12 al 08/12/2026.
- **Fase 2 (planificada):** acciones A10–A11 y el despliegue a producción, del 14/12 al 18/12/2026.

**Responsables (roles):** Desarrollador frontend · Desarrollador backend · Administrador del servidor (aaPanel/AWS) · QA. *En este proyecto individual, los cuatro roles los asume el autor; se mantienen separados para indicar qué competencia requiere cada acción.*

## 1. Acciones

| ID | Prioridad | Hallazgo y evidencia | Acción de mejora | Responsable | Plazo | Recursos | Indicador de éxito (antes → meta) |
|---|---|---|---|---|---|---|---|
| **A1** | Alta | **H1** Faltan CSP, HSTS, X-Frame-Options y X-Content-Type-Options (Observatory D, 30/100) | Agregar las cabeceras `Content-Security-Policy` (permitiendo `cdn.jsdelivr.net`), `Strict-Transport-Security`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` y `Referrer-Policy` en la configuración del servidor web | Administrador del servidor | 07/12/2026 (2 h) | aaPanel / `.htaccess`, Observatory, `curl -I` | Observatory **D 30 → ≥ B 70**; las 5 cabeceras presentes en `curl -I` |
| **A2** | Alta | **H2** Texto blanco sobre `#349cfe` = 2,86:1 en encabezado, menú y botones; pie `#777` = 4,48:1 (Lighthouse, axe, M17) | Cambiar el color institucional a `#0a58ca` (6,44:1) y el pie a `#6c757d` (4,69:1). Oscurecer los elementos sobre el fondo gris `#f4f6f9` (botón "Buscar" y enlace "Limpiar") y usar texto oscuro en la insignia `bg-info` ("Confirmada", 1,95:1). Agregar en *Configuración* una validación que rechace colores con contraste < 4,5:1 frente al blanco | Frontend + Backend | 07/12/2026 (3 h) | CSS, `ConfiguracionController`, WebAIM Contrast Checker | axe `color-contrast`: **15 → 0** elementos; Lighthouse Accesibilidad Dashboard **92 → ≥ 98** |
| **A3** | Alta | **H3** 10 campos sin etiqueta asociada (axe `label` ×9, `select-name` ×2, M14) | Agregar `for` en cada `<label>` e `id` en su campo (login y formulario de pacientes) | Frontend | 07/12/2026 (1 h) | Editor, axe | axe `label` + `select-name`: **11 → 0**; Lighthouse Accesibilidad Login **85 → ≥ 95** |
| **A4** | Alta | **H4** 30 botones/enlaces solo con ícono (axe `button-name` ×15, `link-name` ×15, M13) | Agregar `aria-label` y `title` descriptivos ("Editar paciente", "Desactivar paciente") a los botones de acción | Frontend | 07/12/2026 (1 h) | Editor, axe | axe `button-name` + `link-name`: **30 → 0**; M13 ⚠️ → ✅ |
| **A5** | Alta | **H5** DNI, teléfono y CMP aceptan cualquier texto (M11, `PacienteController.php`) | **Servidor:** validar DNI = 8 dígitos, CE = 9–12 alfanumérico, teléfono = 9 dígitos. **Cliente:** `pattern`, `maxlength`, `inputmode="numeric"`, `type="tel"` y texto de ayuda bajo cada campo (cubre M20) | Backend + Frontend | 08/12/2026 (4 h) | PHP, HTML5, Playwright | Nueva prueba E2E-07 "DNI con letras es rechazado por el servidor": **0 % → 100 %** de casos inválidos rechazados; M11 ❌ → ✅, M20 ❌ → ✅ |
| **A6** | Media | **H7** CSS bloqueante: FCP móvil 2,6 s, ahorro estimado 1 600 ms (Lighthouse) | Agregar `preconnect` a `cdn.jsdelivr.net`, cargar Bootstrap Icons sin bloquear el renderizado, `fetchpriority="high"` y `width`/`height` en el logo | Frontend | 08/12/2026 (2 h) | Lighthouse | FCP móvil Dashboard **2,6 s → ≤ 1,8 s**; Rendimiento móvil **92 → ≥ 95** |
| **A7** | Media | **H6** En móvil, el menú ocupa toda la primera pantalla (M22) | Convertir la barra lateral en **Offcanvas** de Bootstrap 5 con botón ☰ por debajo de 768 px | Frontend | 08/12/2026 (3 h) | Bootstrap 5.3 | A 400 px, el título de la página es visible **sin scroll**; M22 ⚠️ → ✅ |
| **A8** | Baja | **H8** `/robots.txt` devuelve HTML (51 errores); sistema privado indexable | Crear `public/robots.txt` (`Disallow: /`) y agregar `<meta name="robots" content="noindex, nofollow">` y `meta description` | Frontend | 08/12/2026 (30 min) | Editor | `/robots.txt` responde **200 text/plain**; auditoría `robots-txt` de Lighthouse aprobada |
| **A9** | Baja | **H9** `/favicon.ico` responde 404 (consola de Lighthouse, M26) | Agregar `favicon.ico` y `<link rel="icon">` en las plantillas | Frontend | 08/12/2026 (30 min) | Logo existente | 0 errores en consola; Prácticas recomendadas **96 → 100** |
| **A10** | Baja | **H10** Confirmación genérica (M07) y tabla de acciones fuera de pantalla en móvil (M23) | Modal de confirmación de Bootstrap con el nombre del paciente y el foco en "Cancelar"; en móvil, ocultar Email/Teléfono para mostrar las acciones | Frontend | 14/12–18/12/2026 | Bootstrap 5.3 | M07 y M23 ⚠️ → ✅ |
| **A11** | Alta | **H11** Credenciales de prueba (incluido `admin`) publicadas en el README del repositorio público | Verificar que las contraseñas de producción no sean las del README; si coinciden, cambiarlas de inmediato. Separar en el README las credenciales *de instalación local* de las de producción | Administrador del servidor | **Inmediato** (verificar) · 14/12/2026 (README) | aaPanel, GitHub | 0 cuentas de producción con contraseñas públicas |

## 2. Riesgos y mitigación

| Acción | Riesgo | Mitigación |
|---|---|---|
| A1 | Una CSP muy estricta puede bloquear Bootstrap (CDN) o los scripts propios, y el sitio se vería sin estilos | Probar primero en local; incluir `cdn.jsdelivr.net` en `style-src`/`font-src`; revisar la consola sin errores de CSP; aplicar HSTS con `max-age` corto al inicio |
| A1 | Duplicar cabeceras entre Nginx (proxy) y Apache | Configurarlas en una sola capa y verificar con `curl -I` |
| A2 | El cambio de color altera la identidad visual acordada con el cliente | Usar un tono más oscuro del mismo azul; la validación sugiere el color accesible más cercano |
| A5 | Validar el DNI con más rigor podría rechazar documentos de extranjeros | Reglas por tipo de documento (DNI, CE, pasaporte) y no una regla única |
| A5 | Registros existentes con formato inválido | Consulta de auditoría para listarlos antes de aplicar la regla; la validación solo aplica a altas y ediciones nuevas |
| A6 | Cargar los íconos de forma diferida podría hacer que aparezcan con retraso | `font-display: swap`; los íconos son decorativos y no bloquean ninguna tarea |
| A7 | Cambiar el menú puede romper la navegación de algún rol | Ejecutar de nuevo las 6 pruebas E2E y la lista de cotejo M01–M03 |
| Todas | Introducir errores en lo que ya funcionaba (regresión) | Suite E2E y axe antes de cada commit; cada acción en un commit separado, para poder revertirlo |

## 3. Seguimiento

| Momento | Qué se mide | Herramienta | Criterio |
|---|---|---|---|
| Después de cada acción | La acción no rompe nada | `npx playwright test` (E2E + axe) | 100 % de pruebas en verde |
| Al cerrar la Fase 1 (08/12/2026) | Todos los indicadores A1–A9 | Lighthouse (mismas páginas y dispositivos), axe, Observatory/`curl -I`, lista de cotejo | Tabla antes/después con cada indicador |
| Despliegue a producción (Fase 2) | Repetir la línea base en el sitio público | Las mismas 6 evaluaciones | Ningún indicador peor que el "después" local |
| Mensual | Evitar regresiones | Lighthouse CI + Playwright programados | Alertas si Accesibilidad < 95, Observatory < B o E2E < 100 % |

## 4. Trazabilidad hallazgo → causa → acción

| Causa raíz | Hallazgos | Acción |
|---|---|---|
| C1 Color configurable sin validar contraste | H2 | A2 |
| C2 `<label>` sin `for`/`id` | H3 | A3 |
| C3 Botones solo con ícono | H4 | A4 |
| C4 Validación solo de "no vacío" | H5 | A5 |
| C5 Cabeceras no configuradas | H1 | A1 |
| C6 CSS de CDN bloqueante | H7 | A6 |
| C7 *Front controller* captura `/robots.txt` y `/favicon.ico` | H8, H9 | A8, A9 |
| C8 Sin navegación colapsable | H6, H10 | A7, A10 |
| C9 README local usado como documentación pública | H11 | A11 |
