// Genera el informe final en Word (.docx) sin dependencias externas.
// Uso (dentro de la carpeta calidad):  node informe/generar-informe.js
// Salida: informe/Informe-Calidad-Web.docx
// Al abrirlo, Word pregunta si actualizar los campos: responder "Sí" para llenar el índice.
const fs = require('fs');
const path = require('path');

const DIR = __dirname;
const SALIDA = path.join(DIR, 'Informe-Calidad-Web.docx');
const AZUL = '0A58CA', AZUL_OSC = '0E3D7E', GRIS = '595959', BORDE = 'BFBFBF', CEBRA = 'F2F6FC';
const ANCHO = 9638; // A4 con márgenes de 2 cm, en DXA

// ---------- utilidades XML ----------
const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

// Texto con marcas simples: **negrita** y `código`
function runs(texto, base = {}) {
  const partes = String(texto).split(/(\*\*[^*]+\*\*|`[^`]+`)/g).filter(Boolean);
  return partes.map(p => {
    if (p.startsWith('**')) return run(p.slice(2, -2), { ...base, b: true });
    if (p.startsWith('`')) return run(p.slice(1, -1), { ...base, code: true });
    return run(p, base);
  }).join('');
}
function run(t, o = {}) {
  let pr = '';
  if (o.code) pr += '<w:rFonts w:ascii="Consolas" w:hAnsi="Consolas" w:cs="Consolas"/>';
  if (o.b) pr += '<w:b/>';
  if (o.i) pr += '<w:i/>';
  if (o.color) pr += `<w:color w:val="${o.color}"/>`;
  if (o.size) pr += `<w:sz w:val="${o.size}"/><w:szCs w:val="${o.size}"/>`;
  else if (o.code) pr += '<w:sz w:val="19"/><w:szCs w:val="19"/>';
  return `<w:r>${pr ? `<w:rPr>${pr}</w:rPr>` : ''}<w:t xml:space="preserve">${esc(t)}</w:t></w:r>`;
}
function p(texto, o = {}) {
  let pr = '';
  if (o.style) pr += `<w:pStyle w:val="${o.style}"/>`;
  if (o.keepNext) pr += '<w:keepNext/>';
  if (o.pageBreak) pr += '<w:pageBreakBefore/>';
  if (o.num) pr += `<w:numPr><w:ilvl w:val="${o.lvl || 0}"/><w:numId w:val="${o.num}"/></w:numPr>`;
  if (o.borde) pr += `<w:pBdr><w:top w:val="dashed" w:sz="6" w:space="6" w:color="${GRIS}"/><w:left w:val="dashed" w:sz="6" w:space="6" w:color="${GRIS}"/><w:bottom w:val="dashed" w:sz="6" w:space="6" w:color="${GRIS}"/><w:right w:val="dashed" w:sz="6" w:space="6" w:color="${GRIS}"/></w:pBdr><w:shd w:val="clear" w:color="auto" w:fill="F2F2F2"/>`;
  if (o.spacing) pr += `<w:spacing ${o.spacing}/>`;
  if (o.align) pr += `<w:jc w:val="${o.align}"/>`;
  const contenido = o.raw ? texto : runs(texto, o.run || {});
  return `<w:p>${pr ? `<w:pPr>${pr}</w:pPr>` : ''}${contenido}</w:p>`;
}
const h1 = (t, salto = true) => p(t, { style: 'Ttulo1', pageBreak: salto });
const h2 = t => p(t, { style: 'Ttulo2' });
const h3 = t => p(t, { style: 'Ttulo3' });
const vineta = (t, lvl = 0) => p(t, { num: 1, lvl });
const nota = t => p(t, { style: 'Nota' });
const leyenda = t => p(t, { style: 'Leyenda' });
const captura = t => p(`[Pegar aquí la captura] ${t}`, { borde: true, align: 'center', run: { i: true, color: GRIS }, spacing: 'w:before="120" w:after="240"' });
const saltoPagina = () => '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';

// Tabla: anchos en proporción (se escalan al ancho de la página)
function tabla(encabezados, filas, proporciones, o = {}) {
  const total = proporciones.reduce((a, b) => a + b, 0);
  const anchos = proporciones.map(x => Math.floor((x / total) * ANCHO));
  anchos[anchos.length - 1] += ANCHO - anchos.reduce((a, b) => a + b, 0);
  const celda = (txt, w, cab, impar, ultimaFila) => {
    const fill = cab ? AZUL_OSC : (o.resaltarUltima && ultimaFila ? 'DCE6F5' : (impar ? CEBRA : 'FFFFFF'));
    const base = cab ? { b: true, color: 'FFFFFF' } : (o.resaltarUltima && ultimaFila ? { b: true } : {});
    const parrafos = String(txt).split('\n').map(l => p(l, { style: 'Tabla', run: base })).join('');
    return `<w:tc><w:tcPr><w:tcW w:w="${w}" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="${fill}"/></w:tcPr>${parrafos}</w:tc>`;
  };
  const b = `w:val="single" w:sz="4" w:space="0" w:color="${BORDE}"`;
  let x = `<w:tbl><w:tblPr><w:tblW w:w="${ANCHO}" w:type="dxa"/><w:tblBorders><w:top ${b}/><w:left ${b}/><w:bottom ${b}/><w:right ${b}/><w:insideH ${b}/><w:insideV ${b}/></w:tblBorders><w:tblLayout w:type="fixed"/><w:tblCellMar><w:top w:w="40" w:type="dxa"/><w:left w:w="80" w:type="dxa"/><w:bottom w:w="40" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tblCellMar></w:tblPr>`;
  x += `<w:tblGrid>${anchos.map(w => `<w:gridCol w:w="${w}"/>`).join('')}</w:tblGrid>`;
  x += `<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>${encabezados.map((t, i) => celda(t, anchos[i], true)).join('')}</w:tr>`;
  filas.forEach((f, r) => {
    x += `<w:tr><w:trPr><w:cantSplit/></w:trPr>${f.map((t, i) => celda(t, anchos[i], false, r % 2 === 1, r === filas.length - 1)).join('')}</w:tr>`;
  });
  return x + '</w:tbl>' + p('', { spacing: 'w:after="60"' });
}

// Imágenes PNG
const imagenes = [];
function imagen(archivo, anchoCm, alt) {
  const buf = fs.readFileSync(archivo);
  const w = buf.readUInt32BE(16), h = buf.readUInt32BE(20);
  const id = imagenes.length + 1;
  imagenes.push({ id, nombre: `imagen${id}.png`, buf });
  const cx = Math.round(anchoCm * 360000), cy = Math.round(cx * h / w);
  return `<w:p><w:pPr><w:keepNext/><w:jc w:val="center"/><w:spacing w:before="120" w:after="60"/></w:pPr><w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="${cx}" cy="${cy}"/><wp:docPr id="${id}" name="Imagen ${id}" descr="${esc(alt)}"/><wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr id="${id}" name="imagen${id}.png" descr="${esc(alt)}"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="rIdImg${id}"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="${cx}" cy="${cy}"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>`;
}

function indice() {
  return `<w:p><w:pPr><w:pStyle w:val="TtuloIndice"/></w:pPr>${run('Índice')}</w:p>` +
    `<w:p><w:r><w:fldChar w:fldCharType="begin" w:dirty="true"/></w:r><w:r><w:instrText xml:space="preserve"> TOC \\o "1-2" \\h \\z \\u </w:instrText></w:r><w:r><w:fldChar w:fldCharType="separate"/></w:r>` +
    `<w:r><w:rPr><w:i/><w:color w:val="${GRIS}"/></w:rPr><w:t>Abra el documento en Word y acepte "Actualizar campos" (o clic derecho aquí → Actualizar campo) para generar el índice.</w:t></w:r>` +
    `<w:r><w:fldChar w:fldCharType="end"/></w:r></w:p>`;
}

// ---------- CONTENIDO ----------
const G = path.join(DIR, 'graficos');
let c = '';

// Carátula
c += p('', { spacing: 'w:before="1800"' });
c += p('GESTIÓN DE CALIDAD WEB', { align: 'center', run: { b: true, size: 28, color: AZUL_OSC } });
c += p('APSW · Semestre 2026-II', { align: 'center', run: { size: 24, color: GRIS } });
c += p('', { spacing: 'w:before="900"' });
c += p('Proyecto final', { align: 'center', run: { size: 26, color: GRIS } });
c += p('Evaluación y mejora de la calidad de un sistema web de gestión clínica', { style: 'Titulo' });
c += p('Accesibilidad, seguridad, rendimiento y usabilidad: línea base, diagnóstico, plan de mejora y verificación antes/después', { align: 'center', run: { i: true, size: 24, color: GRIS } });
c += p('', { spacing: 'w:before="1200"' });
c += tabla(['Dato', 'Detalle'], [
  ['Sitio evaluado', 'https://mi-clinica.duckdns.org'],
  ['Repositorio', 'https://github.com/zero9990/clinica · rama `calidad`'],
  ['Autor', '[Nombres y apellidos del estudiante]'],
  ['Docente', '[Nombre del docente]'],
  ['Fecha', 'Diciembre de 2026 (presentación: semana 17, 07–11/12/2026)'],
], [1, 3]);
c += saltoPagina();
c += indice();

// 1. Resumen ejecutivo
c += h1('1. Resumen ejecutivo');
c += p('Se evaluó la calidad del sistema web de gestión clínica publicado en https://mi-clinica.duckdns.org (PHP 8 con arquitectura MVC propia, MariaDB y Bootstrap 5, desplegado en AWS EC2 con aaPanel, Nginx como proxy con WAF y Apache). Se aplicaron **seis tipos de evaluación**, tres de ellos automatizados: rendimiento y SEO con Lighthouse, accesibilidad WCAG 2 A/AA con Lighthouse y axe-core, seguridad de cabeceras HTTP con Mozilla Observatory, pruebas funcionales de extremo a extremo con Playwright y una evaluación heurística manual de 26 puntos.');
c += p('La línea base mostró un sistema **funcional y rápido en escritorio** (6/6 flujos E2E correctos, rendimiento 99), pero con debilidades en **seguridad** (Observatory D, 30/100), **accesibilidad** (56 elementos con violaciones WCAG, 26 críticos) y **validación de datos** (el DNI y el teléfono aceptaban letras). Se identificaron 11 hallazgos, 9 causas raíz y un plan de **11 acciones priorizadas**.');
c += p('Las acciones A1–A9 se implementaron en una rama separada (`calidad`), sin alterar la versión en producción, y se volvieron a medir en el mismo entorno local. Resultado: **18 de 20 indicadores cumplieron su meta**.');
c += tabla(['Indicador', 'Antes', 'Después'], [
  ['Violaciones de accesibilidad WCAG 2 A/AA (axe, 4 páginas)', '42', '**0**'],
  ['Lighthouse Accesibilidad (Login / Dashboard)', '84 / 91', '**98 / 100**'],
  ['Cabeceras de seguridad HTTP presentes', '0 / 5', '**5 / 5**'],
  ['Documentos y teléfonos inválidos rechazados por el servidor', '0 %', '**100 %**'],
  ['Pruebas automatizadas en verde', '8 / 8', '**11 / 11**'],
  ['Índice de la lista de cotejo manual', '75,0 %', '**94,2 %**'],
], [5, 1.4, 1.4]);
c += p('Quedan para una Fase 2 (14–18/12/2026) el despliegue a producción con su nueva medición en Observatory, la mejora del tiempo de primer pintado en móvil (no alcanzó la meta), la confirmación con nombre del paciente, la tabla en móvil y la rotación de credenciales publicadas en el repositorio.');

// 2. Introducción
c += h1('2. Introducción');
c += h2('2.1 Contexto');
c += p('El sitio es un sistema de gestión clínica con módulos de pacientes, doctores, horarios, citas, triaje, historia clínica, farmacia, facturación, hospitalización, seguros, usuarios, configuración y auditoría. Lo usa personal con distintos roles (Administrador, Recepción, Médico, etc.). Al manejar datos de salud, la calidad no es solo estética: un DNI mal registrado puede asociar una historia clínica al paciente equivocado, y una cabecera de seguridad ausente aumenta el riesgo de exposición de datos sensibles.');
c += p('El código fue entregado previamente en el curso Servicios Cloud. Para no alterar esa entrega, todo el trabajo de mejora se hizo en un *worktree* de Git con la rama `calidad` (carpeta `clinica-calidad`), mientras la rama `main` y el sitio en producción quedaron intactos.');
c += h2('2.2 Objetivos');
c += p('**Objetivo general:** evaluar la calidad del sistema web con técnicas manuales y automatizadas, diagnosticar sus problemas por causa raíz e implementar mejoras priorizadas, verificando su efecto con mediciones antes y después.', {});
c += p('**Objetivos específicos:**', { keepNext: true });
c += vineta('Establecer una línea base con al menos cuatro tipos de evaluación, uno o más automatizados, documentando su alcance, limitaciones y fecha.');
c += vineta('Clasificar los hallazgos en errores, advertencias y falsos positivos, e identificar sus causas raíz.');
c += vineta('Formular un plan de mejora con al menos cinco acciones priorizadas, con responsable, plazo e indicador medible.');
c += vineta('Implementar las acciones de mayor prioridad y comparar los indicadores antes y después en condiciones equivalentes.');
c += h2('2.3 Alcance');
c += p('Páginas evaluadas: **Login, Dashboard, Pacientes (listado y búsqueda) y Nuevo paciente**, que concentran el trabajo diario de Recepción. Se usó el usuario de prueba `qa_tester` con rol Recepción (mínimo privilegio). Quedan fuera los módulos exclusivos del Administrador y las pruebas de carga o penetración.');

// 3. Metodología
c += h1('3. Metodología');
c += h2('3.1 Enfoque');
c += p('Se siguió un ciclo de mejora continua de tipo PDCA:');
c += vineta('**Medir (línea base):** seis evaluaciones sobre producción, el 06/12/2026.');
c += vineta('**Diagnosticar:** clasificación de hallazgos, triangulación entre herramientas, causas raíz y priorización por impacto × alcance ÷ esfuerzo.');
c += vineta('**Planificar:** 11 acciones con responsable, plazo, recursos e indicador.');
c += vineta('**Implementar:** cada acción en un commit separado de la rama `calidad`, con pruebas de regresión después de cada una.');
c += vineta('**Verificar:** las mismas herramientas y la misma configuración antes y después de las mejoras.');
c += h2('3.2 Evaluaciones aplicadas');
c += tabla(['#', 'Tipo', 'Herramienta', 'Auto.', 'Alcance', 'Evidencia'], [
  ['1', 'Rendimiento', 'Lighthouse 13.5 (DevTools)', 'Sí', 'Login y Dashboard, móvil y escritorio', 'JSON + HTML'],
  ['2', 'Accesibilidad', 'Lighthouse + axe-core (Playwright)', 'Sí', '4 páginas, WCAG 2 A/AA', 'JSON por página'],
  ['3', 'SEO', 'Lighthouse', 'Sí', 'Login y Dashboard', 'JSON + HTML'],
  ['4', 'Seguridad (cabeceras)', 'Mozilla HTTP Observatory · `curl -I`', 'Sí', 'Dominio completo', 'Capturas, `cabeceras.txt`'],
  ['5', 'Funcional E2E', 'Playwright + Chromium', 'Sí', '6 flujos (11 al final)', 'Reporte HTML, JSON, trazas'],
  ['6', 'Manual heurística', 'Lista de cotejo (Nielsen + responsive + contenido)', 'No', '26 puntos, escritorio y 400 px', 'Lista + 15 capturas'],
], [0.4, 1.4, 2.2, 0.6, 2.1, 1.6]);
c += h2('3.3 Entornos de medición');
c += p('**Línea base de diagnóstico:** producción (`mi-clinica.duckdns.org`), 06/12/2026.');
c += p('**Comparación antes/después:** entorno local XAMPP (Apache 2.4.58, PHP 8.2.12, MariaDB) con la rama `calidad`. Antes de aplicar cualquier mejora, se tomó una **línea base local** con la misma configuración que producción (color `#349cfe`, usuario `qa_tester` de Recepción). Así, la única diferencia entre el "antes" y el "después" es el código, y no la red, el servidor o los datos.');
c += h2('3.4 Limitaciones');
c += vineta('Lighthouse en DevTools usa una red móvil simulada; se hizo una corrida por página y dispositivo, por lo que los tiempos varían ±10 %.');
c += vineta('Las pruebas en producción fueron de solo lectura. Las que crean datos (E2E-07) solo se ejecutaron en local.');
c += vineta('Observatory solo analiza cabeceras HTTP y no puede evaluar `localhost`. En local se verificaron las cabeceras con `curl -I`, y la nota de Observatory se medirá tras el despliegue (Fase 2).');
c += vineta('El sitio está detrás de un WAF: no se hicieron pruebas de carga ni de penetración.');
c += vineta('La base local contiene datos de ejemplo (5 pacientes, frente a 51 en producción), por lo que algunas cantidades absolutas difieren. Por ejemplo, axe cuenta un botón sin nombre por cada fila de la tabla.');
c += h2('3.5 Criterio de priorización');
c += p('Puntaje = **Impacto × Alcance ÷ Esfuerzo**. Impacto: 3 = seguridad, datos o acceso de personas con discapacidad; 2 = eficiencia; 1 = cosmético. Alcance: 3 = todas las páginas; 2 = un módulo; 1 = un elemento. Esfuerzo: 1 = horas; 2 = un día; 3 = varios días.');

// 4. Resultados línea base
c += h1('4. Resultados de la evaluación inicial (producción)');
c += h2('4.1 Rendimiento, accesibilidad, prácticas y SEO (Lighthouse)');
c += tabla(['Página', 'Disp.', 'Rend.', 'Acces.', 'Práct.', 'SEO', 'FCP', 'LCP', 'TBT', 'CLS'], [
  ['Login', 'Escritorio', '99', '85', '100', '83', '0,6 s', '0,6 s', '0 ms', '0'],
  ['Login', 'Móvil', '97', '85', '100', '83', '2,0 s', '2,0 s', '0 ms', '0'],
  ['Dashboard', 'Escritorio', '99', '92', '96', '91', '0,5 s', '0,5 s', '0 ms', '0,001'],
  ['Dashboard', 'Móvil', '92', '92', '96', '91', '2,6 s', '2,6 s', '0 ms', '0'],
], [1.3, 1.2, 0.8, 0.8, 0.8, 0.7, 0.8, 0.8, 0.8, 0.8]);
c += p('El rendimiento en escritorio es excelente. En móvil, el FCP sube a 2,6 s (el umbral "bueno" es ≤ 1,8 s) por **CSS que bloquea el renderizado**: Bootstrap y Bootstrap Icons se cargan desde un CDN externo antes de pintar la página. Otros hallazgos: contraste insuficiente (texto blanco sobre `#349cfe`, 2,86:1), favicon con error 404, `robots.txt` inválido y falta de `meta description`.');
c += captura('Lighthouse de producción: Login y Dashboard (móvil y escritorio).');
c += h2('4.2 Accesibilidad (axe-core, WCAG 2 A/AA)');
c += tabla(['Página', 'Reglas', 'Elementos', 'Críticas', 'Graves'], [
  ['Login', '2', '2', '1 (`label`)', '1 (`color-contrast`)'],
  ['Dashboard', '0', '0', '0', '0'],
  ['Pacientes', '3', '38', '15 (`button-name`)', '23 (`link-name` 15, `color-contrast` 8)'],
  ['Nuevo paciente', '3', '16', '10 (`label` 8, `select-name` 2)', '6 (`color-contrast`)'],
  ['**Total**', '—', '**56**', '**26**', '**30**'],
], [1.5, 0.8, 1, 2.2, 2.7], { resaltarUltima: true });
c += p('Aunque Lighthouse daba 92 en el Dashboard, las páginas de trabajo diario concentran 54 de los 56 elementos. Un lector de pantalla anuncia "botón, botón, botón" en cada fila de pacientes y no sabe qué dato pide cada campo del formulario.');
c += h2('4.3 Seguridad (Mozilla Observatory)');
c += p('**Nota D · 30/100 · 8 de 12 pruebas superadas.**');
c += tabla(['Prueba', 'Puntos', 'Estado'], [
  ['Content-Security-Policy', '−25', 'Falta'],
  ['Strict-Transport-Security', '−20', 'Falta'],
  ['X-Frame-Options', '−20', 'Falta'],
  ['X-Content-Type-Options', '−5', 'Falta'],
  ['Referrer-Policy', '0', 'Falta (sin penalización)'],
  ['Cookies', '0', 'Correcto: `Secure` + `HttpOnly` + `SameSite=Lax`'],
  ['Redirección HTTP → HTTPS', '0', 'Correcto'],
], [2.5, 0.8, 3.5]);
c += p('Los 70 puntos perdidos se deben a cuatro cabeceras ausentes que se configuran en el servidor web, sin tocar la lógica de la aplicación. Es la mejora con mejor relación impacto/esfuerzo.');
c += captura('Mozilla Observatory: nota D (30/100) y pestaña Scoring.');
c += h2('4.4 Pruebas funcionales E2E (Playwright)');
c += tabla(['ID', 'Flujo', 'Resultado'], [
  ['E2E-01', 'Carga de la página de login', 'Aprobado'],
  ['E2E-02', 'Usuario inexistente → mensaje de error genérico', 'Aprobado'],
  ['E2E-03', '`/pacientes` sin sesión → redirige al login', 'Aprobado'],
  ['E2E-04', 'Login correcto → dashboard', 'Aprobado'],
  ['E2E-05', 'Listado y búsqueda de pacientes', 'Aprobado'],
  ['E2E-06', 'Cerrar sesión protege las páginas internas', 'Aprobado'],
], [1, 5, 1.5]);
c += p('**Tasa de éxito: 100 % (6/6).** Los flujos críticos de autenticación y consulta funcionan. Durante la preparación, el login falló por usar un usuario creado en otro servidor. La captura automática de Playwright permitió identificar la causa, que no era un defecto del sistema.');
c += h2('4.5 Evaluación heurística manual');
c += p('**26 puntos: 16 cumplen, 7 parciales y 3 no cumplen. Índice de cumplimiento: 75,0 %** (un parcial cuenta 0,5). Hallazgos de severidad 3: **M11** (letras en DNI y teléfono), **M14** (etiquetas no asociadas) y **M22** (menú en móvil). El detalle completo está en el Anexo A.');

// 5. Diagnóstico
c += h1('5. Diagnóstico');
c += h2('5.1 Errores, advertencias y falsos positivos');
c += tabla(['Hallazgo reportado', 'Herramienta', 'Clasificación', 'Justificación'], [
  ['Bloqueo de caché atrás/adelante (`no-store`)', 'Lighthouse', 'Falso positivo aceptado', 'Intencional: evita que alguien pulse "Atrás" tras cerrar sesión en una PC compartida y vea datos de pacientes.'],
  ['SEO bajo / sin meta description', 'Lighthouse', 'Advertencia de baja prioridad', 'Sistema privado: lo correcto es impedir la indexación (`noindex`), no optimizarla.'],
  ['`robots.txt` inválido (51 errores)', 'Lighthouse', 'Error real, bajo impacto', 'El front controller redirige toda ruta inexistente al login, así que devuelve HTML.'],
  ['Navegación agéntica / `llms.txt`', 'Lighthouse 13', 'No aplica', 'Auditoría experimental para agentes de IA.'],
  ['CSS sin usar (31 KiB)', 'Lighthouse', 'Advertencia aceptada', 'Bootstrap completo desde un CDN; impacto menor que el CSS bloqueante.'],
  ['Contraste en el Dashboard', 'Lighthouse vs. axe', 'Discrepancia entre herramientas', 'axe lo dejó como revisión manual ahí, pero lo confirmó en otras páginas con el mismo color: error real.'],
  ['Campo "Usuario" sin etiqueta', 'Lighthouse + axe + manual', 'Error confirmado (triangulado)', 'Tres fuentes independientes coinciden.'],
  ['DNI y teléfono aceptan letras', 'Solo manual', 'Error no detectable por herramientas', 'Regla de negocio: ninguna herramienta automática la evalúa.'],
], [2.2, 1.4, 1.6, 3.6]);
c += h2('5.2 Causas raíz');
c += tabla(['Causa', 'Descripción', 'Hallazgos'], [
  ['C1', 'El color institucional es configurable sin validar el contraste (por defecto `#0d6efd`, 4,50:1; en producción `#349cfe`, 2,86:1).', 'H2'],
  ['C2', 'Las vistas usan `<label>` sin `for` ni `id` en el campo.', 'H3'],
  ['C3', 'Botones de acción solo con ícono, sin texto accesible.', 'H4'],
  ['C4', 'El servidor solo valida que el campo no esté vacío; no hay reglas de formato.', 'H5'],
  ['C5', 'Las cabeceras de seguridad no se configuraron en el servidor web.', 'H1'],
  ['C6', 'El CSS del CDN externo bloquea el primer renderizado.', 'H7'],
  ['C7', 'El front controller captura `/robots.txt` y `/favicon.ico`.', 'H8, H9'],
  ['C8', 'El diseño no contempla navegación colapsable en pantallas pequeñas.', 'H6, H10'],
  ['C9', 'La documentación de instalación local se reutilizó como pública, con credenciales de prueba.', 'H11'],
], [0.7, 6, 1.1]);
c += h2('5.3 Priorización');
c += tabla(['ID', 'Hallazgo', 'Imp.', 'Alc.', 'Esf.', 'Puntaje', 'Prioridad'], [
  ['H1', 'Faltan 4 cabeceras de seguridad (Observatory D)', '3', '3', '1', '9,0', 'Alta'],
  ['H2', 'Contraste 2,86:1 en encabezado y menú', '3', '3', '1', '9,0', 'Alta'],
  ['H11', 'Credenciales de prueba publicadas en el README de un repositorio público', '3', '3', '1', '9,0', 'Alta (verificar)'],
  ['H3', 'Formularios con etiquetas no asociadas (10 campos)', '3', '2', '1', '6,0', 'Alta'],
  ['H4', 'Botones y enlaces de ícono sin nombre (30 elementos)', '3', '2', '1', '6,0', 'Alta'],
  ['H5', 'Sin validación de formato de DNI, teléfono y CMP', '3', '2', '2', '3,0', 'Alta*'],
  ['H6', 'Menú no colapsable en móvil', '2', '3', '2', '3,0', 'Media'],
  ['H7', 'CSS bloqueante: FCP móvil 2,6 s', '2', '3', '2', '3,0', 'Media'],
  ['H8', '`robots.txt` inválido y sin `noindex`', '1', '3', '1', '3,0', 'Baja'],
  ['H9', 'Favicon 404', '1', '3', '1', '3,0', 'Baja'],
  ['H10', 'Confirmación genérica y tabla en móvil', '2', '2', '2', '2,0', 'Baja'],
], [0.6, 4, 0.6, 0.6, 0.6, 0.9, 1.4]);
c += nota('* H5 sube a prioridad Alta pese a su puntaje: un DNI mal registrado puede asociar historias clínicas, recetas o comprobantes al paciente equivocado. H11 no se comprobó contra el sitio por ética (no se intentó entrar con esas credenciales).');
c += h2('5.4 Fortalezas');
c += vineta('Mensaje genérico en el login para usuario inexistente o inactivo: evita la enumeración de usuarios (E2E-02).');
c += vineta('Bloqueo por fuerza bruta: 5 intentos fallidos → 15 minutos.');
c += vineta('Control de acceso por rol en el servidor: Recepción recibe 403 en `/usuarios` aunque escriba la URL.');
c += vineta('Cookie de sesión con `Secure`, `HttpOnly` y `SameSite=Lax`; protección CSRF en formularios.');
c += vineta('Páginas 404/403 propias, rendimiento de escritorio 99/100, TBT 0 ms y CLS ≈ 0.');

// 6. Plan de mejora
c += h1('6. Plan de mejora');
c += p('**Fase 1 (aplicada y medida):** A1–A9, del 06 al 08/12/2026. **Fase 2 (planificada):** A10, A11 y despliegue a producción, del 14 al 18/12/2026. Responsables por rol: Frontend, Backend, Administrador del servidor y QA. En este proyecto individual los cuatro roles los asume el autor; se separan para indicar la competencia que requiere cada acción.');
c += tabla(['ID', 'Prior.', 'Hallazgo', 'Acción de mejora', 'Resp.', 'Plazo', 'Indicador (antes → meta)'], [
  ['A1', 'Alta', 'H1', 'Agregar CSP, HSTS, X-Frame-Options, X-Content-Type-Options y Referrer-Policy en el servidor web; ocultar `X-Powered-By`.', 'Servidor', '07/12 (2 h)', 'Cabeceras 0/5 → 5/5; Observatory D 30 → ≥ B 70'],
  ['A2', 'Alta', 'H2', 'Color `#0a58ca` (6,44:1); pie `#6c757d`; botones e insignias legibles; **validar contraste ≥ 4,5:1 en Configuración**.', 'Front + Back', '07/12 (3 h)', 'axe color-contrast 21 → 0'],
  ['A3', 'Alta', 'H3', '`for`/`id` en cada etiqueta (login y pacientes).', 'Frontend', '07/12 (1 h)', 'axe label + select-name 11 → 0'],
  ['A4', 'Alta', 'H4', '`aria-label` y `title` en botones de ícono.', 'Frontend', '07/12 (1 h)', 'axe button-name + link-name 10 → 0'],
  ['A5', 'Alta', 'H5', 'Validar DNI (8 dígitos), CE, pasaporte y teléfono (9 dígitos) en servidor y cliente, con textos de ayuda.', 'Back + Front', '08/12 (4 h)', 'Inválidos rechazados 0 % → 100 % (E2E-07/08)'],
  ['A6', 'Media', 'H7', '`preconnect`, íconos sin bloqueo, `font-display: swap`.', 'Frontend', '08/12 (2 h)', 'FCP móvil Dashboard → ≤ 1,8 s'],
  ['A7', 'Media', 'H6', 'Menú lateral como Offcanvas con botón ☰ por debajo de 768 px.', 'Frontend', '08/12 (3 h)', 'Título visible sin scroll a 400 px (E2E-09)'],
  ['A8', 'Baja', 'H8', '`robots.txt` con `Disallow: /`, `meta robots noindex` y `meta description`.', 'Frontend', '08/12 (30 min)', '`/robots.txt` 200 text/plain'],
  ['A9', 'Baja', 'H9', 'Favicon y `<link rel="icon">`.', 'Frontend', '08/12 (30 min)', 'Favicon 404 → 200'],
  ['A10', 'Baja', 'H10', 'Modal de confirmación con el nombre del paciente; tabla compacta en móvil.', 'Frontend', '14–18/12', 'M07 y M23 → cumple'],
  ['A11', 'Alta', 'H11', 'Verificar y rotar las contraseñas publicadas; separar las credenciales locales de las de producción en el README.', 'Servidor', 'Inmediato / 14/12', '0 cuentas con contraseña pública'],
], [0.5, 0.6, 0.6, 3.2, 1, 1, 2]);
c += h2('6.1 Riesgos y mitigación');
c += tabla(['Acción', 'Riesgo', 'Mitigación'], [
  ['A1', 'Una CSP estricta podría bloquear Bootstrap del CDN y dejar el sitio sin estilos.', 'Probar en local; permitir `cdn.jsdelivr.net`; revisar la consola sin errores de CSP.'],
  ['A2', 'El cambio de color altera la identidad visual.', 'Usar un tono más oscuro del mismo azul.'],
  ['A5', 'Rechazar documentos válidos de extranjeros.', 'Reglas distintas por tipo de documento (DNI, CE, pasaporte).'],
  ['A6/A7', 'Romper la navegación o provocar desplazamientos visuales.', 'Suite E2E + axe después de cada cambio; un commit por acción para poder revertir.'],
], [1, 3.5, 3.5]);
c += h2('6.2 Seguimiento');
c += tabla(['Momento', 'Qué se mide', 'Criterio'], [
  ['Después de cada acción', 'Regresión: `npx playwright test` (E2E + axe)', '100 % de pruebas en verde'],
  ['Cierre de la Fase 1', 'Todos los indicadores A1–A9', 'Tabla antes/después'],
  ['Despliegue (Fase 2)', 'Las 6 evaluaciones sobre producción', 'Ningún indicador peor que el "después" local'],
  ['Mensual', 'Lighthouse CI + Playwright programados', 'Alerta si Accesibilidad < 95, Observatory < B o E2E < 100 %'],
], [1.6, 3.2, 3]);

// 7. Implementación
c += h1('7. Implementación');
c += p('Cada acción se aplicó en la rama `calidad` y se verificó con la suite de regresión (E2E + axe) antes del commit. La rama `main` (entrega de Servicios Cloud) no se modificó.');
c += tabla(['Commit', 'Acción', 'Cambios principales'], [
  ['`56e4ce3`', 'A1', '`public/.htaccess`: bloque `mod_headers` con 5 cabeceras y eliminación de `X-Powered-By`.'],
  ['`c8c2ebb`', 'A2', 'Funciones `luminancia()`, `contrasteConBlanco()` y `colorTexto()` (WCAG 2.1); validación en `ConfiguracionController`; CSS de pie, botones y enlaces; insignias con texto legible.'],
  ['`74a181f`', 'A3', 'Etiqueta asociada al campo Usuario del login.'],
  ['`ec1ce36`', 'A4', '`aria-label` + `title` en ver ficha, editar y desactivar; `aria-label` automático en `botonPost()`.'],
  ['`e242045`', 'A5 (+A3)', 'Reglas por tipo de documento y teléfono en `PacienteController`; `pattern`, `inputmode`, ayudas con `aria-describedby`; etiquetas del formulario.'],
  ['`9e7db51`', 'A6, A8, A9', '`preconnect`, íconos con `preload`, `font-display: swap`; `robots.txt` y `noindex`; `favicon.svg`.'],
  ['`4d684b8`', 'A7', 'Menú `offcanvas-md` con botón ☰ accesible; encabezado móvil en dos filas.'],
  ['`70476a5`', 'A6 (corrección)', 'Espacio reservado para los íconos: corrige el CLS de 0,170 que introdujo la carga diferida.'],
], [1.1, 1.2, 5.5]);
c += h2('7.1 Evidencia de la corrección de causas raíz');
c += p('**A2:** el sistema ahora rechaza un color ilegible. Al intentar guardar `#349cfe`, muestra: "El color principal tiene poco contraste con el texto blanco (2,86:1)…". Esto elimina la causa raíz C1: el defecto no puede volver con un clic en Configuración.');
c += captura('Configuración rechazando el color #349cfe (contraste 2,86:1).');
c += p('**A5:** el servidor rechaza `12AB5678` como DNI aunque se desactive la validación del navegador (prueba E2E-07), y el formulario avisa del formato esperado.');
c += captura('Nuevo paciente: aviso "8 dígitos" y textos de ayuda bajo DNI y teléfono.');
c += p('**A7:** a 400 px el contenido se ve sin desplazarse y el menú se abre con el botón ☰.');
c += captura('Vista móvil a 400 px: menú cerrado y menú abierto.');

// 8. Resultados antes/después
c += h1('8. Resultados antes / después');
c += p('Ambas mediciones se hicieron en el mismo entorno local, con la misma configuración, usuario y herramientas. La única diferencia es el código.');
c += h2('8.1 Tabla de indicadores');
c += tabla(['#', 'Acción', 'Indicador', 'Antes', 'Meta', 'Después', '¿Cumple?'], [
  ['1', 'A1', 'Cabeceras de seguridad presentes (`curl -I`)', '0 / 5', '5 / 5', '**5 / 5**', 'Sí'],
  ['2', 'A1', 'Versión de PHP expuesta', 'Sí', 'No', '**No**', 'Sí'],
  ['3', 'A1', 'Observatory en producción', 'D (30)', '≥ B (70)', '~B+ (80) est.', 'Fase 2'],
  ['4', 'A2', 'Elementos con contraste insuficiente (axe)', '21', '0', '**0**', 'Sí'],
  ['5', 'A2', 'Bloquea colores ilegibles en Configuración', 'No', 'Sí', '**Sí**', 'Sí'],
  ['6', 'A3', 'Campos sin etiqueta asociada (axe)', '11', '0', '**0**', 'Sí'],
  ['7', 'A4', 'Botones y enlaces sin nombre (axe)', '10', '0', '**0**', 'Sí'],
  ['8', 'A2–A4', 'Total de violaciones WCAG (4 páginas)', '42', '0', '**0**', 'Sí'],
  ['9', 'A2–A4', 'Lighthouse Accesibilidad, Login', '84', '≥ 95', '**98**', 'Sí'],
  ['10', 'A2–A4', 'Lighthouse Accesibilidad, Dashboard', '91', '≥ 98', '**100**', 'Sí'],
  ['11', 'A5', 'Documentos y teléfonos inválidos rechazados', '0 %', '100 %', '**100 %**', 'Sí'],
  ['12', 'A6', 'Ahorro estimado por bloqueo, Login móvil', '1 050 ms', '—', '**150 ms**', 'Sí'],
  ['13', 'A6', '`font-display` de los íconos', 'Falla', 'Aprueba', '**Aprueba**', 'Sí'],
  ['14', 'A6', 'FCP móvil, Dashboard', '1,93 s', '≤ 1,80 s', '2,09 s', '**No**'],
  ['15', 'A6', 'FCP móvil, Login', '1,71 s', '—', '**1,61 s**', 'Sí'],
  ['16', 'A7', 'Título visible sin scroll y menú ☰ a 400 px', 'No', 'Sí', '**Sí**', 'Sí'],
  ['17', 'A8', '`/robots.txt` en texto plano', 'HTML', '200', '**200 OK**', 'Sí'],
  ['18', 'A9', 'Favicon disponible', '404', '200', '**200 OK**', 'Sí'],
  ['19', 'Todas', 'Pruebas automatizadas en verde', '8 / 8', '100 %', '**11 / 11**', 'Sí'],
  ['20', 'Todas', 'Índice de la lista de cotejo', '75,0 %', '≥ 90 %', '**94,2 %**', 'Sí'],
], [0.4, 0.8, 3.2, 1, 0.9, 1, 0.8]);
c += p('**Resultado: 18 de 20 indicadores cumplidos.** Uno queda pendiente de medir en producción (Observatory) y uno no se cumplió (FCP del Dashboard móvil).');
c += h2('8.2 Lighthouse completo (local)');
c += tabla(['Página', 'Dispositivo', 'Rendimiento', 'Accesibilidad', 'Prácticas', 'SEO', 'FCP', 'CLS'], [
  ['Login', 'Escritorio', '100 → 99', '**84 → 98**', '100 → 100', '90 → 60', '0,69 → 0,70 s', '0 → 0'],
  ['Login', 'Móvil', '99 → 99', '**84 → 98**', '100 → 100', '90 → 60', '1,71 → 1,61 s', '0 → 0'],
  ['Dashboard', 'Escritorio', '100 → 99', '**91 → 100**', '100 → 100', '90 → 60', '0,58 → 0,70 s', '0,001 → 0'],
  ['Dashboard', 'Móvil', '98 → 97', '**91 → 100**', '100 → 100', '90 → 60', '1,93 → 2,09 s', '0,003 → 0'],
], [1.1, 1, 1.1, 1.2, 1.1, 0.9, 1.3, 1]);
c += h2('8.3 Gráficos');
c += imagen(path.join(G, 'g1-axe-violaciones.png'), 16, 'Gráfico de barras: violaciones de axe por página antes y después. Login 2 a 0, Dashboard 6 a 0, Pacientes 18 a 0, Nuevo paciente 16 a 0.');
c += leyenda('Gráfico 1. Violaciones de accesibilidad WCAG 2 A/AA por página (axe-core): de 42 a 0.');
c += imagen(path.join(G, 'g2-lighthouse-accesibilidad.png'), 16, 'Gráfico de barras: Lighthouse Accesibilidad. Login 84 a 98, Dashboard 91 a 100.');
c += leyenda('Gráfico 2. Puntuación de Accesibilidad en Lighthouse antes y después.');
c += imagen(path.join(G, 'g3-lista-cotejo.png'), 16, 'Gráfico de barras apiladas: lista de cotejo. Antes 16 cumple, 7 parcial, 3 no cumple (75,0 %). Después 23 cumple, 3 parcial (94,2 %).');
c += leyenda('Gráfico 3. Evaluación heurística manual: índice de cumplimiento de 75,0 % a 94,2 %.');
c += h2('8.4 Interpretación');
c += p('**Accesibilidad (objetivo principal, cumplido).** Las 42 violaciones bajaron a 0 y Lighthouse llegó a 98–100. Lo más importante no es el número, sino que se corrigió la causa raíz C1: el sistema calcula el contraste con la fórmula WCAG 2.1 y ya no permite configurar un color ilegible. El Login queda en 98 porque la página no tiene un elemento `<main>` (`landmark-one-main`).');
c += p('**Rendimiento (mejora parcial).** Mejoró lo que la acción atacaba directamente: el bloqueo estimado del Login móvil bajó de 1 050 a 150 ms y `font-display` pasó a aprobado. Sin embargo, el FCP del Dashboard móvil no alcanzó la meta (2,09 s). En `localhost`, el FCP depende sobre todo de descargar `bootstrap.min.css` del CDN, que sigue siendo necesario para pintar la página; además, con una sola corrida, ±150 ms está dentro de la variación normal. La siguiente acción es servir Bootstrap desde el propio servidor y medir con tres corridas (mediana).');
c += p('**Regresión detectada y corregida.** La carga diferida de íconos (A6) introdujo un desplazamiento visual (CLS 0,170) en el encabezado móvil. La nueva medición lo detectó y se corrigió reservando el espacio de los íconos: el CLS volvió a 0. Muestra por qué cada mejora debe medirse otra vez.');
c += p('**SEO bajó de 90 a 60 de forma intencional.** La acción A8 agrega `noindex` porque un sistema clínico privado no debe aparecer en buscadores. Lighthouse lo penaliza (`is-crawlable`) porque supone que todo sitio quiere ser indexado. Se registra como falso positivo aceptado.');
c += p('**Seguridad.** Las cinco cabeceras están presentes. La CSP permite `\'unsafe-inline\'` porque 21 vistas tienen scripts y estilos dentro del HTML; por eso la nota estimada en producción es B+ y no A. Quitar esos scripts queda como mejora futura.');
c += h2('8.5 Lista de cotejo antes/después');
c += tabla(['#', 'Punto', 'Antes', 'Después', 'Evidencia'], [
  ['M11', 'Letras en campos numéricos', 'No cumple', 'Cumple', 'E2E-07, E2E-08, captura de A5'],
  ['M13', 'Ayuda en botones de ícono', 'Parcial', 'Cumple', '`title` + `aria-label`, axe 0'],
  ['M14', 'Etiquetas asociadas', 'Parcial', 'Cumple', 'axe `label` 0'],
  ['M17', 'Contraste del encabezado y menú', 'Parcial', 'Cumple', 'axe `color-contrast` 0'],
  ['M20', 'Texto de ayuda en formularios', 'No cumple', 'Cumple', 'Ayudas bajo DNI y teléfono'],
  ['M22', 'Menú en móvil', 'Parcial', 'Cumple', 'E2E-09, capturas a 400 px'],
  ['M26', 'Favicon', 'No cumple', 'Cumple', '`favicon.svg` 200 OK'],
  ['M07, M08, M23', 'Confirmación, consistencia, tabla móvil', 'Parcial', 'Parcial', 'Pendientes (Fase 2)'],
], [1.2, 2.6, 1, 1, 2.5]);

// 9. Conclusiones
c += h1('9. Conclusiones y recomendaciones');
c += h2('9.1 Conclusiones');
c += vineta('La combinación de evaluaciones automatizadas y manuales fue necesaria. Las herramientas detectaron contraste, etiquetas y cabeceras, pero solo la evaluación manual encontró que el DNI aceptaba letras: un problema de integridad de datos clínicos que ninguna herramienta evalúa.');
c += vineta('Buscar la causa raíz cambió la solución. El problema de contraste no estaba en el código, sino en un color configurable sin validar. Por eso la mejora fue impedir que se repita, y no solo cambiar un color.');
c += vineta('Las mejoras de accesibilidad tuvieron el mejor resultado: 42 → 0 violaciones WCAG y Lighthouse 98–100, con cambios pequeños y localizados (8 commits, sin rediseñar el sistema).');
c += vineta('Medir antes y después en el mismo entorno fue clave. Se descartó una corrida inválida (color distinto al de producción), se detectó un logo que alteraba el rendimiento y se encontró una regresión de CLS causada por la propia mejora.');
c += vineta('No todas las metas se cumplieron. El FCP del Dashboard móvil requiere un cambio de mayor alcance: servir los estilos desde el propio servidor.');
c += h2('9.2 Recomendaciones (Fase 2)');
c += vineta('Desplegar la rama `calidad` en producción y repetir las seis evaluaciones, incluida Observatory, con tres corridas de Lighthouse por página.');
c += vineta('**Verificar de inmediato que las contraseñas publicadas en el README no funcionen en producción** y rotarlas si es necesario (A11).');
c += vineta('Implementar A10: confirmación con el nombre del paciente y tabla compacta en móvil.');
c += vineta('Servir Bootstrap localmente, reducir el CSS sin usar y dar tamaño fijo al logo (evita CLS cuando hay logo).');
c += vineta('Pasar los scripts del HTML a archivos `.js` para quitar `\'unsafe-inline\'` de la CSP.');
c += vineta('Automatizar la suite (Playwright + axe + Lighthouse CI) en cada despliegue para evitar regresiones.');

// 10. Referencias
c += h1('10. Referencias');
c += p('Google. (2026). *Lighthouse documentation*. Chrome for Developers. https://developer.chrome.com/docs/lighthouse');
c += p('Deque Systems. (2026). *axe-core: Accessibility engine for automated Web UI testing*. https://github.com/dequelabs/axe-core');
c += p('Microsoft. (2026). *Playwright documentation*. https://playwright.dev');
c += p('Mozilla. (2026). *HTTP Observatory*. MDN Web Docs. https://developer.mozilla.org/en-US/observatory');
c += p('Nielsen, J. (1994). *10 usability heuristics for user interface design*. Nielsen Norman Group. https://www.nngroup.com/articles/ten-usability-heuristics/');
c += p('W3C. (2018). *Web Content Accessibility Guidelines (WCAG) 2.1*. https://www.w3.org/TR/WCAG21/');

// Anexos
c += h1('Anexo A. Lista de cotejo manual (línea base)');
c += p('Sitio: https://mi-clinica.duckdns.org · 06/12/2026 · usuario `qa_tester` (Recepción) · Brave (Chromium) en escritorio y a 400 × 673 px. Severidad: 0 = no es problema, 1 = cosmético, 2 = menor, 3 = mayor, 4 = crítico.');
c += tabla(['#', 'Heurística / área', 'Verificación', 'Cumple', 'Observación', 'Sev.'], [
  ['M01', 'Visibilidad del estado', 'Menú resalta la sección actual', 'Sí', 'El hover es igual al estado activo', '1'],
  ['M02', 'Visibilidad del estado', 'Búsqueda muestra término y cantidad', 'Sí', 'Término, botón Limpiar y "Mostrando 1–15 de 51"', '0'],
  ['M03', 'Visibilidad del estado', 'Usuario y rol visibles', 'Sí', 'Nombre y rol en el encabezado', '0'],
  ['M04', 'Mundo real', 'Lenguaje del dominio', 'Sí', 'Terminología clínica en español', '0'],
  ['M05', 'Mundo real', 'Formato de fechas', 'Sí', 'dd/mm/aaaa', '0'],
  ['M06', 'Control y libertad', 'Botón Cancelar/Volver', 'Sí', 'Cancelar junto a Guardar', '0'],
  ['M07', 'Control y libertad', 'Confirmación antes de desactivar', 'Parcial', 'Mensaje genérico, diálogo nativo, foco en "Aceptar"', '2'],
  ['M08', 'Consistencia', 'Mismo diseño entre módulos', 'Parcial', '"Documento" vs. "DNI"; "Doctores" vs. `/medicos`', '1'],
  ['M09', 'Consistencia', 'Íconos con significado constante', 'Sí', 'Editar y cambiar estado iguales en todos los módulos', '0'],
  ['M10', 'Prevención de errores', 'Validación al guardar vacío', 'Sí', 'Validación nativa del navegador', '1'],
  ['M11', 'Prevención de errores', 'Letras en campos numéricos', 'No', 'DNI y teléfono aceptan letras; servidor solo valida vacío', '3'],
  ['M12', 'Prevención de errores', 'Obligatorios marcados', 'Sí', 'Asterisco; falta leyenda', '1'],
  ['M13', 'Reconocer vs. recordar', 'Ayuda en botones de ícono', 'Parcial', 'Solo "Ficha" tiene `title`', '2'],
  ['M14', 'Reconocer vs. recordar', 'Etiquetas asociadas', 'Parcial', 'Visibles pero sin `for`/`id`', '3'],
  ['M15', 'Flexibilidad', 'Búsqueda por documento y nombre', 'Sí', 'Ambas funcionan', '0'],
  ['M16', 'Flexibilidad', 'Uso solo con teclado', 'Sí', 'Tabulación lógica, foco visible', '0'],
  ['M17', 'Estética', 'Pantallas legibles', 'Parcial', 'Blanco sobre `#349cfe` (2,86:1)', '2'],
  ['M18', 'Recuperación de errores', 'Página 404', 'Sí', 'Amigable, con "Ir al inicio"', '0'],
  ['M19', 'Recuperación de errores', 'Página 403 por rol', 'Sí', 'Recepción no accede a `/usuarios`', '0'],
  ['M20', 'Ayuda', 'Texto de ayuda en formularios', 'No', 'Sin ejemplos de formato', '2'],
  ['M21', 'Responsive', 'Login en móvil', 'Sí', 'Completo y usable', '0'],
  ['M22', 'Responsive', 'Menú en móvil', 'Parcial', '12 enlaces ocupan la primera pantalla', '3'],
  ['M23', 'Responsive', 'Tabla en móvil', 'Parcial', 'Acciones fuera de pantalla', '2'],
  ['M24', 'Responsive', 'Formulario en móvil', 'Sí', 'Una columna, ancho completo', '0'],
  ['M25', 'Contenido', 'Ortografía', 'Sí', 'Datos sin normalizar mayúsculas', '1'],
  ['M26', 'Contenido', 'Favicon', 'No', '`/favicon.ico` 404', '1'],
], [0.6, 1.6, 2, 0.8, 2.6, 0.5]);
c += p('**Resumen:** 16 cumplen (61,5 %), 7 parciales (26,9 %) y 3 no cumplen (11,5 %). Índice = (16 + 3,5) / 26 = **75,0 %**.');

c += h1('Anexo B. Evidencias');
c += p('Las evidencias completas están en el repositorio, carpeta `calidad/evidencias/`. Las capturas tomadas manualmente se insertan a continuación.');
c += nota('Privacidad: la captura 1 (listado de Pacientes en producción) muestra datos que parecen de una persona real en la primera fila. Debe difuminarse antes de insertarla.');
c += tabla(['Carpeta / archivo', 'Contenido'], [
  ['`evidencias/manual/lista-cotejo.md`', 'Lista de cotejo de 26 puntos'],
  ['`evidencias/axe/`', 'Violaciones axe en producción (JSON por página)'],
  ['`evidencias/e2e-html/`, `e2e-resultados.json`', 'Reporte Playwright en producción'],
  ['`evidencias/local-antes/`', 'Línea base local: axe, Lighthouse (4 JSON), cabeceras, `resumen.md`'],
  ['`evidencias/local-despues/`', 'Medición final: Lighthouse (4 JSON), cabeceras, robots, favicon, `resumen.md`'],
  ['`evidencias/regresion-a1` … `regresion-a7`', 'Regresión después de cada acción (E2E + axe)'],
], [3.5, 4.3]);
for (const t of [
  'Captura 1: Pacientes, búsqueda (producción, difuminada).',
  'Captura 6: DNI con letras aceptado (producción, antes de A5).',
  'Captura 12: menú en móvil ocupando la primera pantalla (antes de A7).',
  'Reporte HTML de Playwright: 11/11 pruebas aprobadas.',
]) c += captura(t);

c += h1('Anexo C. Repositorio y reproducción');
c += p('Repositorio: https://github.com/zero9990/clinica · rama `calidad`. Estructura del trabajo de calidad:');
c += vineta('`calidad/tests/e2e.spec.js`: 9 pruebas E2E (E2E-01 a E2E-09).');
c += vineta('`calidad/tests/accesibilidad.spec.js`: axe-core en Login, Dashboard, Pacientes y Nuevo paciente.');
c += vineta('`calidad/playwright.config.js`: `BASE_URL` y `SALIDA` configurables (producción por defecto).');
c += vineta('`calidad/informe/`: diagnóstico, plan, resultados, gráficos y este informe (generados con scripts).');
c += p('Ejecutar las pruebas contra el entorno local (Cmder/CMD, dentro de `calidad`):', { keepNext: true });
c += p('set "BASE_URL=http://localhost/clinica-calidad/public/"', { style: 'Codigo' });
c += p('set "SALIDA=evidencias/local-despues"', { style: 'Codigo' });
c += p('npx playwright test', { style: 'Codigo' });
c += p('Las credenciales del usuario de prueba se leen de `calidad/.env.test`, que no se sube al repositorio. Regenerar los gráficos y el informe: `node informe/graficos/generar.js` y `node informe/generar-informe.js`.');

// ---------- PARTES DEL PAQUETE ----------
const NS = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"';
const XML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>\n';

const documento = XML + `<w:document ${NS}><w:body>${c}<w:sectPr><w:footerReference w:type="default" r:id="rIdPie"/><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="567" w:footer="567" w:gutter="0"/><w:titlePg/></w:sectPr></w:body></w:document>`;

const estiloP = (id, nombre, { size, b, color, before = 0, after = 120, keepNext, outline, align, i, font, basedOn = 'Normal', line } = {}) =>
  `<w:style w:type="paragraph" w:styleId="${id}"><w:name w:val="${nombre}"/><w:basedOn w:val="${basedOn}"/><w:next w:val="Normal"/><w:qFormat/>` +
  `<w:pPr>${keepNext ? '<w:keepNext/><w:keepLines/>' : ''}<w:spacing w:before="${before}" w:after="${after}"${line ? ` w:line="${line}" w:lineRule="auto"` : ''}/>${align ? `<w:jc w:val="${align}"/>` : ''}${outline !== undefined ? `<w:outlineLvl w:val="${outline}"/>` : ''}</w:pPr>` +
  `<w:rPr>${font ? `<w:rFonts w:ascii="${font}" w:hAnsi="${font}" w:cs="${font}"/>` : ''}${b ? '<w:b/><w:bCs/>' : ''}${i ? '<w:i/>' : ''}${color ? `<w:color w:val="${color}"/>` : ''}${size ? `<w:sz w:val="${size}"/><w:szCs w:val="${size}"/>` : ''}</w:rPr></w:style>`;

const estilos = XML + `<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">` +
  `<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:eastAsia="Calibri" w:cs="Calibri"/><w:sz w:val="22"/><w:szCs w:val="22"/><w:lang w:val="es-PE" w:eastAsia="es-PE" w:bidi="ar-SA"/></w:rPr></w:rPrDefault>` +
  `<w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>` +
  `<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/><w:pPr><w:jc w:val="both"/></w:pPr></w:style>` +
  `<w:style w:type="character" w:default="1" w:styleId="Fuentedeprrafopredeter"><w:name w:val="Default Paragraph Font"/><w:uiPriority w:val="1"/><w:semiHidden/></w:style>` +
  `<w:style w:type="table" w:default="1" w:styleId="Tablanormal"><w:name w:val="Normal Table"/><w:semiHidden/><w:tblPr><w:tblInd w:w="0" w:type="dxa"/><w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="108" w:type="dxa"/><w:bottom w:w="0" w:type="dxa"/><w:right w:w="108" w:type="dxa"/></w:tblCellMar></w:tblPr></w:style>` +
  estiloP('Titulo', 'Title', { size: 44, b: true, color: AZUL_OSC, before: 120, after: 240, align: 'center' }) +
  estiloP('Ttulo1', 'heading 1', { size: 32, b: true, color: AZUL_OSC, before: 0, after: 200, keepNext: true, outline: 0, align: 'left' }) +
  estiloP('Ttulo2', 'heading 2', { size: 26, b: true, color: AZUL, before: 240, after: 120, keepNext: true, outline: 1, align: 'left' }) +
  estiloP('Ttulo3', 'heading 3', { size: 23, b: true, color: AZUL_OSC, before: 180, after: 80, keepNext: true, outline: 2, align: 'left' }) +
  estiloP('TtuloIndice', 'TOC Heading', { size: 32, b: true, color: AZUL_OSC, after: 200, align: 'left' }) +
  estiloP('Tabla', 'Tabla texto', { size: 18, after: 0, line: 240, align: 'left' }) +
  estiloP('Leyenda', 'caption', { size: 19, i: true, color: GRIS, before: 0, after: 240, align: 'center' }) +
  estiloP('Nota', 'Nota', { size: 19, i: true, color: GRIS, after: 160 }) +
  estiloP('Codigo', 'Código', { size: 19, font: 'Consolas', after: 0, align: 'left' }) +
  `<w:style w:type="paragraph" w:styleId="Piedepgina"><w:name w:val="footer"/><w:basedOn w:val="Normal"/><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr><w:rPr><w:color w:val="${GRIS}"/><w:sz w:val="18"/></w:rPr></w:style>` +
  `<w:style w:type="character" w:styleId="Hipervnculo"><w:name w:val="Hyperlink"/><w:rPr><w:color w:val="${AZUL}"/><w:u w:val="single"/></w:rPr></w:style>` +
  `</w:styles>`;
const estilosFinal = estilos;

const numeracion = XML + `<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">` +
  `<w:abstractNum w:abstractNumId="0"><w:multiLevelType w:val="hybridMultilevel"/>` +
  `<w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="bullet"/><w:lvlText w:val="•"/><w:lvlJc w:val="left"/><w:pPr><w:ind w:left="567" w:hanging="283"/></w:pPr><w:rPr><w:color w:val="${AZUL}"/></w:rPr></w:lvl>` +
  `<w:lvl w:ilvl="1"><w:start w:val="1"/><w:numFmt w:val="bullet"/><w:lvlText w:val="–"/><w:lvlJc w:val="left"/><w:pPr><w:ind w:left="1134" w:hanging="283"/></w:pPr></w:lvl>` +
  `</w:abstractNum><w:num w:numId="1"><w:abstractNumId w:val="0"/></w:num></w:numbering>`;

const pie = XML + `<w:ftr ${NS}><w:p><w:pPr><w:pStyle w:val="Piedepgina"/></w:pPr>${run('Gestión de Calidad Web · Proyecto final · Página ')}<w:r><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:instrText xml:space="preserve"> PAGE </w:instrText></w:r><w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>1</w:t></w:r><w:r><w:fldChar w:fldCharType="end"/></w:r></w:p></w:ftr>`;

const ajustes = XML + `<w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:defaultTabStop w:val="708"/><w:characterSpacingControl w:val="doNotCompress"/><w:updateFields w:val="true"/><w:compat><w:compatSetting w:name="compatibilityMode" w:uri="http://schemas.microsoft.com/office/word" w:val="15"/></w:compat></w:settings>`;

const relsDoc = XML + `<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">` +
  `<Relationship Id="rIdEstilos" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>` +
  `<Relationship Id="rIdNum" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/numbering" Target="numbering.xml"/>` +
  `<Relationship Id="rIdAjustes" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>` +
  `<Relationship Id="rIdPie" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>` +
  imagenes.map(im => `<Relationship Id="rIdImg${im.id}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/${im.nombre}"/>`).join('') +
  `</Relationships>`;

const relsRaiz = XML + `<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">` +
  `<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>` +
  `<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>` +
  `<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>` +
  `</Relationships>`;

const tipos = XML + `<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">` +
  `<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/>` +
  `<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>` +
  `<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>` +
  `<Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/>` +
  `<Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>` +
  `<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>` +
  `<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>` +
  `<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>` +
  `</Types>`;

const ahora = new Date().toISOString().replace(/\.\d+Z$/, 'Z');
const core = XML + `<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:title>Evaluación y mejora de la calidad de un sistema web de gestión clínica</dc:title><dc:subject>Gestión de Calidad Web · Proyecto final</dc:subject><dc:language>es-PE</dc:language><dcterms:created xsi:type="dcterms:W3CDTF">${ahora}</dcterms:created><dcterms:modified xsi:type="dcterms:W3CDTF">${ahora}</dcterms:modified></cp:coreProperties>`;
const app = XML + `<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>generar-informe.js</Application></Properties>`;

// ---------- ZIP (sin compresión, sin dependencias) ----------
const tablaCrc = new Uint32Array(256).map((_, n) => { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; return c >>> 0; });
const crc32 = b => { let c = 0xFFFFFFFF; for (const x of b) c = tablaCrc[(c ^ x) & 0xFF] ^ (c >>> 8); return (c ^ 0xFFFFFFFF) >>> 0; };
function zip(archivos) {
  const locales = [], centrales = []; let offset = 0;
  for (const [nombre, contenido] of archivos) {
    const datos = Buffer.isBuffer(contenido) ? contenido : Buffer.from(contenido, 'utf8');
    const n = Buffer.from(nombre, 'utf8'), crc = crc32(datos);
    const l = Buffer.alloc(30); l.writeUInt32LE(0x04034b50, 0); l.writeUInt16LE(20, 4); l.writeUInt16LE(0x0800, 6); l.writeUInt16LE(0, 8);
    l.writeUInt16LE(0, 10); l.writeUInt16LE(0x21, 12); l.writeUInt32LE(crc, 14); l.writeUInt32LE(datos.length, 18); l.writeUInt32LE(datos.length, 22); l.writeUInt16LE(n.length, 26); l.writeUInt16LE(0, 28);
    const ce = Buffer.alloc(46); ce.writeUInt32LE(0x02014b50, 0); ce.writeUInt16LE(20, 4); ce.writeUInt16LE(20, 6); ce.writeUInt16LE(0x0800, 8); ce.writeUInt16LE(0, 10);
    ce.writeUInt16LE(0, 12); ce.writeUInt16LE(0x21, 14); ce.writeUInt32LE(crc, 16); ce.writeUInt32LE(datos.length, 20); ce.writeUInt32LE(datos.length, 24); ce.writeUInt16LE(n.length, 28);
    ce.writeUInt16LE(0, 30); ce.writeUInt16LE(0, 32); ce.writeUInt16LE(0, 34); ce.writeUInt16LE(0, 36); ce.writeUInt32LE(0, 38); ce.writeUInt32LE(offset, 42);
    locales.push(l, n, datos); centrales.push(ce, n); offset += 30 + n.length + datos.length;
  }
  const cd = Buffer.concat(centrales);
  const fin = Buffer.alloc(22); fin.writeUInt32LE(0x06054b50, 0); fin.writeUInt16LE(archivos.length, 8); fin.writeUInt16LE(archivos.length, 10); fin.writeUInt32LE(cd.length, 12); fin.writeUInt32LE(offset, 16);
  return Buffer.concat([...locales, cd, fin]);
}

const partes = [
  ['[Content_Types].xml', tipos],
  ['_rels/.rels', relsRaiz],
  ['docProps/core.xml', core],
  ['docProps/app.xml', app],
  ['word/document.xml', documento],
  ['word/styles.xml', estilosFinal],
  ['word/numbering.xml', numeracion],
  ['word/settings.xml', ajustes],
  ['word/footer1.xml', pie],
  ['word/_rels/document.xml.rels', relsDoc],
  ...imagenes.map(im => [`word/media/${im.nombre}`, im.buf]),
];
fs.writeFileSync(SALIDA, zip(partes));
if (process.argv.includes('--partes')) {
  const d = path.join(DIR, '_partes');
  for (const [n, x] of partes) { const f = path.join(d, n); fs.mkdirSync(path.dirname(f), { recursive: true }); fs.writeFileSync(f, x); }
}
console.log('Informe generado:', SALIDA, `(${imagenes.length} imágenes)`);
