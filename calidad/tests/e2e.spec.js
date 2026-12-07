const { test, expect } = require('@playwright/test');

const USUARIO = process.env.TEST_USER;
const CLAVE = process.env.TEST_PASS;

async function iniciarSesion(page) {
  await page.goto('./');
  await page.locator('input[name="usuario"]').fill(USUARIO);
  await page.locator('input[name="password"]').fill(CLAVE);
  await page.getByRole('button', { name: 'Ingresar' }).click();
  await expect(page).toHaveURL(/\/dashboard/);
}

test('E2E-01 La página de login carga', async ({ page }) => {
  await page.goto('./');
  await expect(page).toHaveTitle(/Iniciar sesión/);
  await expect(page.getByRole('button', { name: 'Ingresar' })).toBeVisible();
});

test('E2E-02 Login con usuario inexistente muestra error', async ({ page }) => {
  await page.goto('./');
  await page.locator('input[name="usuario"]').fill('usuario_que_no_existe');
  await page.locator('input[name="password"]').fill('clave_incorrecta');
  await page.getByRole('button', { name: 'Ingresar' }).click();
  await expect(page.locator('.alert-danger')).toBeVisible();
});

test('E2E-03 Sin sesión, /pacientes redirige al login', async ({ page }) => {
  await page.goto('pacientes');
  await expect(page.getByRole('button', { name: 'Ingresar' })).toBeVisible();
});

test('E2E-04 Login correcto lleva al dashboard', async ({ page }) => {
  await iniciarSesion(page);
  await expect(page.getByRole('link', { name: /Salir/ })).toBeVisible();
});

test('E2E-05 Listado y búsqueda de pacientes', async ({ page }) => {
  await iniciarSesion(page);
  await page.goto('pacientes');
  await expect(page.locator('h4')).toContainText(/Pacientes/i);
  await page.locator('input[name="busqueda"]').fill('a');
  await page.locator('input[name="busqueda"]').press('Enter');
  await expect(page).toHaveURL(/busqueda=a/);
});

test('E2E-06 Cerrar sesión protege las páginas internas', async ({ page }) => {
  await iniciarSesion(page);
  await page.getByRole('link', { name: /Salir/ }).click();
  await page.goto('dashboard');
  await expect(page.getByRole('button', { name: 'Ingresar' })).toBeVisible();
});


test('E2E-07 El servidor rechaza un DNI con letras', async ({ page }) => {
  await iniciarSesion(page);
  await page.goto('pacientes/crear');
  // Desactiva la validación del navegador para comprobar que el SERVIDOR también valida
  await page.locator('form', { has: page.locator('#numero_documento') }).evaluate(f => f.noValidate = true);
  await page.locator('#id_tipo_documento').selectOption('1');   // DNI
  await page.locator('#numero_documento').evaluate(el => el.removeAttribute('maxlength'));
  await page.locator('#numero_documento').fill('12AB5678');
  await page.locator('#fecha_nacimiento').fill('1990-05-10');
  await page.locator('#nombres').fill('Prueba');
  await page.locator('#apellido_paterno').fill('Calidad');
  await page.locator('#sexo').selectOption('M');
  await page.getByRole('button', { name: 'Guardar' }).click();
  await expect(page.locator('.alert-danger')).toContainText('8 dígitos');
});

test('E2E-08 El formulario marca un teléfono con letras como inválido', async ({ page }) => {
  await iniciarSesion(page);
  await page.goto('pacientes/crear');
  await page.locator('#telefono').fill('98765abcd');
  const valido = await page.locator('#telefono').evaluate(el => el.checkValidity());
  expect(valido).toBe(false);
});


test('E2E-09 En móvil el contenido se ve sin scroll y el menú abre con ☰', async ({ page }) => {
  await page.setViewportSize({ width: 400, height: 700 });
  await iniciarSesion(page);
  await expect(page.getByText(/Bienvenido/)).toBeInViewport();          // título visible sin scroll
  const enlace = page.locator('#menuLateral').getByRole('link', { name: /Pacientes/ });
  await expect(enlace).toBeHidden();                                    // menú oculto al inicio
    await page.waitForLoadState('load');                                  // espera a que cargue Bootstrap
  await page.getByRole('button', { name: 'Abrir menú' }).click();
  await expect(enlace).toBeVisible();                                   // menú abierto
});