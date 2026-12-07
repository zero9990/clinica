try { process.loadEnvFile('.env.test'); } catch {}
const { defineConfig } = require('@playwright/test');

// SALIDA: carpeta de evidencias (producción = "evidencias"; local = "evidencias/local-antes", etc.)
const SALIDA = process.env.SALIDA || 'evidencias';

module.exports = defineConfig({
  testDir: './tests',
  timeout: 30000,
  workers: 1,
  reporter: [
    ['html', { outputFolder: `${SALIDA}/e2e-html`, open: 'never' }],
    ['json', { outputFile: `${SALIDA}/e2e-resultados.json` }],
    ['list'],
  ],
  use: {
    baseURL: process.env.BASE_URL || 'https://mi-clinica.duckdns.org/',
    trace: 'on',
    screenshot: 'on',
    locale: 'es-PE',
  },
});