const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const fs = require('fs');

const SALIDA = process.env.SALIDA || 'evidencias';
fs.mkdirSync(`${SALIDA}/axe`, { recursive: true });

async function analizar(page, nombre) {
  const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze();
  fs.writeFileSync(`${SALIDA}/axe/${nombre}.json`, JSON.stringify(r.violations, null, 2));
  console.log(`${nombre}: ${r.violations.length} tipos de violación`);
  r.violations.forEach(v => console.log(`  [${v.impact}] ${v.id} (${v.nodes.length} elementos)`));
}

test('AXE-01 Login', async ({ page }) => {
  await page.goto('./');
  await analizar(page, 'login');
});

test('AXE-02 Dashboard y Pacientes', async ({ page }) => {
  await page.goto('./');
  await page.locator('input[name="usuario"]').fill(process.env.TEST_USER);
  await page.locator('input[name="password"]').fill(process.env.TEST_PASS);
  await page.getByRole('button', { name: 'Ingresar' }).click();
  await expect(page).toHaveURL(/\/dashboard/);
  await analizar(page, 'dashboard');
  await page.goto('pacientes');
  await analizar(page, 'pacientes');
  await page.goto('pacientes/crear');
  await analizar(page, 'pacientes-crear');
});