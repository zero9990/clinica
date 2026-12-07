// Genera los gráficos antes/después del informe (SVG + PNG).
// Uso (dentro de la carpeta calidad):  node informe/graficos/generar.js
// Los datos salen de evidencias/local-antes y evidencias/local-despues (ver 03-antes-despues.md).
const fs = require('fs');
const path = require('path');

const DIR = __dirname;
const C = {
  antes: '#f47230',      // categórica 2 (naranja)
  despues: '#257de0',    // categórica 1 (azul)
  texto: '#191919', texto2: '#666666', grilla: '#e6e6e6', superficie: '#ffffff',
  bien: '#0aac23', aviso: '#fbb315', critico: '#dc3c3d',
};
const FUENTE = "font-family='Segoe UI, Arial, sans-serif'";
const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');

// Barra horizontal con extremo de dato redondeado (4px) y base recta
function barra(x, y, w, h, color, titulo) {
  if (w <= 0) return `<rect x="${x}" y="${y}" width="2" height="${h}" fill="${color}"><title>${esc(titulo)}</title></rect>`;
  const r = Math.min(4, w, h / 2);
  return `<path d="M${x},${y} h${w - r} a${r},${r} 0 0 1 ${r},${r} v${h - 2 * r} a${r},${r} 0 0 1 -${r},${r} h-${w - r} z" fill="${color}"><title>${esc(titulo)}</title></path>`;
}

// Barras agrupadas horizontales: antes vs después por categoría
function barrasAgrupadas({ titulo, subtitulo, unidad, max, ticks, filas, nota }) {
  const W = 760, izq = 190, der = 60, arriba = 96, alto = 18, sep = 2, grupo = 2 * alto + sep + 22;
  const H = arriba + filas.length * grupo + (nota ? 46 : 26);
  const ancho = W - izq - der;
  const xs = v => izq + (v / max) * ancho;
  let s = `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" ${FUENTE}>`;
  s += `<rect width="${W}" height="${H}" fill="${C.superficie}"/>`;
  s += `<text x="24" y="32" font-size="18" font-weight="600" fill="${C.texto}">${esc(titulo)}</text>`;
  s += `<text x="24" y="54" font-size="13" fill="${C.texto2}">${esc(subtitulo)}</text>`;
  // leyenda
  s += `<rect x="24" y="68" width="12" height="12" rx="2" fill="${C.antes}"/><text x="42" y="78" font-size="12" fill="${C.texto2}">Antes</text>`;
  s += `<rect x="96" y="68" width="12" height="12" rx="2" fill="${C.despues}"/><text x="114" y="78" font-size="12" fill="${C.texto2}">Después</text>`;
  // grilla
  const fondo = arriba + filas.length * grupo - 14;
  for (const t of ticks) {
    s += `<line x1="${xs(t)}" y1="${arriba - 6}" x2="${xs(t)}" y2="${fondo}" stroke="${C.grilla}" stroke-width="1"/>`;
    s += `<text x="${xs(t)}" y="${fondo + 16}" font-size="11" fill="${C.texto2}" text-anchor="middle">${t}</text>`;
  }
  filas.forEach((f, i) => {
    const y0 = arriba + i * grupo;
    s += `<text x="${izq - 12}" y="${y0 + alto + 4}" font-size="13" fill="${C.texto}" text-anchor="end">${esc(f.nombre)}</text>`;
    [['antes', f.antes], ['despues', f.despues]].forEach(([k, v], j) => {
      const y = y0 + j * (alto + sep);
      const w = xs(v) - izq;
      s += barra(izq, y, w, alto, C[k], `${f.nombre} · ${k === 'antes' ? 'Antes' : 'Después'}: ${v}${unidad}`);
      s += `<text x="${izq + Math.max(w, 2) + 6}" y="${y + alto - 4}" font-size="12" fill="${C.texto}">${v}${unidad}</text>`;
    });
  });
  if (nota) s += `<text x="24" y="${H - 14}" font-size="11" fill="${C.texto2}">${esc(nota)}</text>`;
  return s + '</svg>';
}

// Barras 100 % apiladas por estado (cumple / parcial / no cumple)
function apiladas({ titulo, subtitulo, filas, nota }) {
  const W = 760, izq = 110, der = 30, arriba = 96, alto = 34, grupo = 56;
  const H = arriba + filas.length * grupo + 34;
  const ancho = W - izq - der;
  const estados = [['cumple', 'Cumple', C.bien, '#ffffff'], ['parcial', 'Parcial', C.aviso, '#0b0b0b'], ['no', 'No cumple', C.critico, '#ffffff']];
  let s = `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" ${FUENTE}>`;
  s += `<rect width="${W}" height="${H}" fill="${C.superficie}"/>`;
  s += `<text x="24" y="32" font-size="18" font-weight="600" fill="${C.texto}">${esc(titulo)}</text>`;
  s += `<text x="24" y="54" font-size="13" fill="${C.texto2}">${esc(subtitulo)}</text>`;
  let lx = 24;
  for (const [, nombre, color] of estados) {
    s += `<rect x="${lx}" y="68" width="12" height="12" rx="2" fill="${color}"/><text x="${lx + 18}" y="78" font-size="12" fill="${C.texto2}">${nombre}</text>`;
    lx += 30 + nombre.length * 7;
  }
  filas.forEach((f, i) => {
    const y = arriba + i * grupo;
    const total = f.cumple + f.parcial + f.no;
    s += `<text x="${izq - 12}" y="${y + alto / 2 + 5}" font-size="13" fill="${C.texto}" text-anchor="end">${esc(f.nombre)}</text>`;
    let x = izq;
    for (const [k, nombre, color, tinta] of estados) {
      const v = f[k];
      if (!v) continue;
      const w = (v / total) * ancho;
      s += `<rect x="${x}" y="${y}" width="${Math.max(w - 2, 1)}" height="${alto}" fill="${color}"><title>${esc(f.nombre)} · ${nombre}: ${v} de ${total}</title></rect>`;
      if (w > 28) s += `<text x="${x + (w - 2) / 2}" y="${y + alto / 2 + 5}" font-size="13" font-weight="600" fill="${tinta}" text-anchor="middle">${v}</text>`;
      x += w;
    }
    s += `<text x="${W - der}" y="${y - 6}" font-size="12" fill="${C.texto}" text-anchor="end">Índice: ${f.indice}</text>`;
  });
  if (nota) s += `<text x="24" y="${H - 12}" font-size="11" fill="${C.texto2}">${esc(nota)}</text>`;
  return s + '</svg>';
}

const graficos = {
  'g1-axe-violaciones': barrasAgrupadas({
    titulo: 'Violaciones de accesibilidad WCAG 2 A/AA (axe-core)',
    subtitulo: 'Elementos con violación por página · entorno local, usuario Recepción',
    unidad: '', max: 20, ticks: [0, 5, 10, 15, 20],
    filas: [
      { nombre: 'Login', antes: 2, despues: 0 },
      { nombre: 'Dashboard', antes: 6, despues: 0 },
      { nombre: 'Pacientes', antes: 18, despues: 0 },
      { nombre: 'Nuevo paciente', antes: 16, despues: 0 },
    ],
    nota: 'Total: 42 → 0 (16 críticas y 26 graves). Acciones A2 (contraste), A3 (etiquetas) y A4 (botones con nombre).',
  }),
  'g2-lighthouse-accesibilidad': barrasAgrupadas({
    titulo: 'Puntuación de Accesibilidad en Lighthouse',
    subtitulo: 'De 0 a 100 · igual en móvil y escritorio · entorno local',
    unidad: '', max: 100, ticks: [0, 25, 50, 75, 100],
    filas: [
      { nombre: 'Login', antes: 84, despues: 98 },
      { nombre: 'Dashboard', antes: 91, despues: 100 },
    ],
    nota: 'Login no llega a 100 por "landmark-one-main" (la página no tiene <main>), que queda como mejora pendiente.',
  }),
  'g3-lista-cotejo': apiladas({
    titulo: 'Evaluación heurística manual (26 puntos)',
    subtitulo: 'Lista de cotejo: 10 heurísticas de Nielsen + responsive + contenido',
    filas: [
      { nombre: 'Antes', cumple: 16, parcial: 7, no: 3, indice: '75,0 %' },
      { nombre: 'Después', cumple: 23, parcial: 3, no: 0, indice: '94,2 %' },
    ],
    nota: 'Índice = (cumple + 0,5 × parcial) / 26. Pendientes (Fase 2): M07 confirmación, M08 consistencia, M23 tabla en móvil.',
  }),
};

for (const [nombre, svg] of Object.entries(graficos)) {
  fs.writeFileSync(path.join(DIR, nombre + '.svg'), svg);
}
console.log('SVG generados:', Object.keys(graficos).join(', '));

// PNG (2x) con el Chromium de Playwright, para el PDF y las diapositivas
(async () => {
  const { chromium } = require('@playwright/test');
  const navegador = await chromium.launch();
  const pagina = await navegador.newPage({ deviceScaleFactor: 2 });
  for (const [nombre, svg] of Object.entries(graficos)) {
    await pagina.setContent(`<html><body style="margin:0">${svg}</body></html>`);
    await pagina.locator('svg').screenshot({ path: path.join(DIR, nombre + '.png') });
  }
  await navegador.close();
  console.log('PNG generados.');
})();
