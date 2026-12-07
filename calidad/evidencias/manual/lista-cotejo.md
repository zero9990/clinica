# Evaluación manual heurística — Lista de cotejo

- **Sitio:** https://mi-clinica.duckdns.org
- **Fecha:** 06/12/2026
- **Usuario:** `qa_tester` (rol Recepción)
- **Navegador:** Brave (Chromium) en Windows 11 · escritorio y vista móvil 400 × 673 px (DevTools)
- **Método:** 10 heurísticas de Nielsen + responsive + contenido. Cada punto se verificó con captura y, cuando hizo falta, contrastando con el código fuente (solo lectura).
- **Severidad:** 0 = no es problema · 1 = cosmético · 2 = menor · 3 = mayor · 4 = crítico

| # | Heurística / área | Verificación | Cumple | Observación | Sev. | Evidencia |
|---|---|---|---|---|---|---|
| M01 | Visibilidad del estado | Menú resalta la sección actual | ✅ Sí | "Pacientes"/"Doctores" resaltados. Detalle: el color de *hover* es igual al de sección activa | 1 | Captura 1, 7 |
| M02 | Visibilidad del estado | Búsqueda muestra término y cantidad | ✅ Sí | Término queda en el buscador, botón Limpiar, "Mostrando 1–15 de 51 registros" | 0 | Captura 1 |
| M03 | Visibilidad del estado | Usuario y rol visibles | ✅ Sí | "tester 1 (Recepción)" en el encabezado | 0 | Captura 1 |
| M04 | Mundo real | Lenguaje del dominio | ✅ Sí | Terminología clínica en español, sin mensajes técnicos | 0 | Capturas 1–15 |
| M05 | Mundo real | Formato de fechas | ✅ Sí | dd/mm/aaaa | 0 | Captura 4 |
| M06 | Control y libertad | Botón Cancelar/Volver | ✅ Sí | Cancelar junto a Guardar | 0 | Captura 4 |
| M07 | Control y libertad | Confirmación antes de desactivar | ⚠️ Parcial | Pide confirmación, pero mensaje genérico (no nombra al paciente ni dice "desactivar"), diálogo nativo y foco por defecto en "Aceptar" | 2 | Captura 3 |
| M08 | Consistencia | Mismo diseño entre módulos | ⚠️ Parcial | Estructura idéntica; difieren "DNI 70000050" vs "80000004", columna "Documento" vs "DNI", menú "Doctores" vs URL `/medicos` | 1 | Captura 1, 7 |
| M09 | Consistencia | Íconos con significado constante | ✅ Sí | ✏️ editar y ❌ cambiar estado en ambos módulos | 0 | Captura 1, 7 |
| M10 | Prevención de errores | Validación al guardar vacío | ✅ Sí | Validación nativa impide el envío; muestra un error a la vez | 1 | Captura 5 |
| M11 | Prevención de errores | Letras en campos numéricos | ❌ No | DNI y Teléfono aceptan letras; el servidor solo valida que el documento no esté vacío (`PacienteController.php`). CMP de 8 dígitos aceptado en Doctores | 3 | Captura 6, 7 + código |
| M12 | Prevención de errores | Obligatorios marcados | ✅ Sí | Asterisco (*) en obligatorios; falta leyenda "* campo obligatorio" | 1 | Captura 4 |
| M13 | Reconocer vs. recordar | Texto de ayuda en botones de ícono | ⚠️ Parcial | Solo 👁 tiene `title="Ficha"`; ✏️ y ❌ no tienen texto (15 filas) | 2 | Captura 2 + código |
| M14 | Reconocer vs. recordar | Etiquetas visibles en formularios | ⚠️ Parcial | Visibles, pero no asociadas (`<label>` sin `for`/`id`): lectores de pantalla no las anuncian. Coincide con axe (`label` ×8, `select-name` ×2) | 3 | Captura 4 + código + axe |
| M15 | Flexibilidad | Búsqueda por documento y nombre | ✅ Sí | "70000050" → 1 resultado; "a" → 51 resultados | 0 | Captura 1, 8 |
| M16 | Flexibilidad | Uso solo con teclado | ✅ Sí | Orden de tabulación lógico, foco visible, login con Enter | 0 | Captura 9 |
| M17 | Estética y minimalismo | Pantallas limpias y legibles | ⚠️ Parcial | Diseño limpio, pero texto blanco sobre #349cfe (2,86:1) en encabezado y menú activo | 2 | Captura 1 + Lighthouse + axe |
| M18 | Recuperación de errores | Página 404 | ✅ Sí | 404 amigable con "Ir al inicio" y "Volver" | 0 | Captura 10 |
| M19 | Recuperación de errores | Página 403 por rol | ✅ Sí | Recepción no accede a `/usuarios` aunque escriba la URL; mensaje claro | 0 | Captura 11 |
| M20 | Ayuda y documentación | Texto de ayuda en formularios | ❌ No | Sin ejemplos ni formato esperado (DNI 8 dígitos, teléfono 9 dígitos) | 2 | Captura 4 |
| M21 | Responsive | Login en móvil | ✅ Sí | Completo y usable | 0 | Captura 15 |
| M22 | Responsive | Menú en móvil | ⚠️ Parcial | Sin botón ☰: los 12 enlaces ocupan toda la primera pantalla en cada página | 3 | Captura 12 |
| M23 | Responsive | Tabla en móvil | ⚠️ Parcial | Tiene scroll horizontal (`table-responsive`), pero las acciones quedan fuera de pantalla sin indicación; filas muy altas | 2 | Captura 13 + código |
| M24 | Responsive | Formulario en móvil | ✅ Sí | Una columna, campos a ancho completo. Mejora: `inputmode="numeric"` / `type="tel"` | 0 | Captura 14 |
| M25 | Contenido | Ortografía | ✅ Sí | Textos del sistema correctos. Datos ingresados sin normalizar mayúsculas (nombres registrados todo en minúsculas en Pacientes y Doctores) | 1 | Captura 1, 7 |
| M26 | Contenido | Favicon | ❌ No | `/favicon.ico` responde 404 (consola de Lighthouse); pestaña con ícono genérico | 1 | Captura 10 + Lighthouse |

## Resumen

| Resultado | Cantidad | % |
|---|---|---|
| ✅ Cumple | 16 | 61,5 % |
| ⚠️ Parcial | 7 | 26,9 % |
| ❌ No cumple | 3 | 11,5 % |
| **Total** | **26** | 100 % |

Índice de cumplimiento (parcial = 0,5): **(16 + 3,5) / 26 = 75,0 %**

Hallazgos de severidad 3 (mayor): **M11** validación de formato, **M14** etiquetas no asociadas, **M22** menú en móvil.

## Fortalezas observadas

- Mensaje genérico en el login ("Usuario o contraseña incorrectos") para usuario inexistente o inactivo: evita la enumeración de usuarios.
- Control de acceso por rol aplicado en el servidor (403 aunque se escriba la URL).
- Páginas de error 404/403 propias y consistentes.
- Navegación completa por teclado en el login.

## Nota de privacidad

La captura 1 muestra un registro con datos que parecen de una persona real (fila 1 de Pacientes). Se debe difuminar antes de incluirla en el informe o publicarla.
