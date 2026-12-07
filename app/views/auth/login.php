<?php
global $clinica;
$error = $_SESSION['error_login'] ?? '';
unset($_SESSION['error_login']);
$colorPrimario = $clinica['color_primario'] ?? '#0d6efd';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Sistema de gestión clínica (acceso restringido al personal).">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title>Iniciar sesión | <?= e($clinica['nombre_clinica'] ?? 'Clínica') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"></noscript>
    <link href="<?= e(asset('css/login.css')) ?>" rel="stylesheet">
    <style>:root { --color-primario: <?= e($colorPrimario) ?>; }</style>
</head>
<body class="login-body">
    <div class="login-card">
        <?php if (!empty($clinica['logo'])): ?>
            <img src="<?= e(asset('images/logos/' . $clinica['logo'])) ?>" alt="Logo" class="login-logo">
        <?php endif; ?>
        <h4 class="text-center mb-4"><?= e($clinica['nombre_clinica'] ?? 'Clínica') ?></h4>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('login-procesar')) ?>">
            <?= campoCsrf() ?>
            <div class="mb-3">
                <label class="form-label" for="usuario">Usuario</label>
                <input type="text" name="usuario" id="usuario" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Contraseña</label>
                <div class="input-group">
                    <input type="password" name="password" id="password" class="form-control" required autocomplete="current-password">
                    <!-- Muestra u oculta la contraseña (no envía el formulario) -->
                    <button type="button" class="btn btn-outline-secondary" id="ver_password"
                            aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100">Ingresar</button>
        </form>
    </div>

    <script>
    // Ojo para revelar la contraseña
    const campoPassword = document.getElementById('password');
    const botonVer = document.getElementById('ver_password');
    botonVer.addEventListener('click', () => {
        const mostrar = campoPassword.type === 'password';
        campoPassword.type = mostrar ? 'text' : 'password';
        botonVer.querySelector('i').className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
        const texto = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
        botonVer.setAttribute('aria-label', texto);
        botonVer.setAttribute('title', texto);
        botonVer.setAttribute('aria-pressed', String(mostrar));
        campoPassword.focus();
    });
    </script>
</body>
</html>