<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card"><div class="card-body">
            <h6 class="card-title">Mis datos</h6>
            <dl class="row mb-0 small">
                <dt class="col-4">Usuario</dt><dd class="col-8"><?= e($usuario['usuario'] ?? '') ?></dd>
                <dt class="col-4">Nombre</dt><dd class="col-8"><?= e(($usuario['nombres'] ?? '') . ' ' . ($usuario['apellidos'] ?? '')) ?></dd>
                <dt class="col-4">Rol</dt><dd class="col-8"><?= e($_SESSION['usuario']['rol']) ?></dd>
                <dt class="col-4">Email</dt><dd class="col-8"><?= e($usuario['email'] ?? '') ?></dd>
                <dt class="col-4">Teléfono</dt><dd class="col-8"><?= e($usuario['telefono'] ?? '-') ?></dd>
            </dl>
            <small class="text-muted">Para cambiar estos datos, contacta al administrador.</small>
        </div></div>
    </div>

    <div class="col-md-7">
        <div class="card"><div class="card-body">
            <h6 class="card-title">Cambiar contraseña</h6>
            <form method="POST" action="<?= e(url('perfil-password')) ?>" class="row g-3">
                <?= campoCsrf() ?>
                <div class="col-12">
                    <label class="form-label">Contraseña actual *</label>
                    <input type="password" name="password_actual" class="form-control" required autocomplete="current-password">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nueva contraseña *</label>
                    <input type="password" name="password_nueva" class="form-control" required minlength="<?= (int) $largoMinimo ?>" autocomplete="new-password">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Repite la nueva contraseña *</label>
                    <input type="password" name="password_confirmacion" class="form-control" required minlength="<?= (int) $largoMinimo ?>" autocomplete="new-password">
                </div>
                <div class="col-12">
                    <small class="text-muted">Mínimo <?= (int) $largoMinimo ?> caracteres, con letras y números.</small>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary">Cambiar contraseña</button>
                </div>
            </form>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
