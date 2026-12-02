<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($usuario ? 'usuario-actualizar' : 'usuario-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($usuario): ?>
        <input type="hidden" name="id_usuario" value="<?= (int) $usuario['id_usuario'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Nombres *</label>
        <input type="text" name="nombres" class="form-control" required value="<?= e(old('nombres', $usuario['nombres'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Apellidos *</label>
        <input type="text" name="apellidos" class="form-control" required value="<?= e(old('apellidos', $usuario['apellidos'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Usuario *</label>
        <input type="text" name="usuario" class="form-control" required value="<?= e(old('usuario', $usuario['usuario'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Contraseña <?= $usuario ? '(vacío = no cambiar)' : '*' ?></label>
        <input type="password" name="password" class="form-control" minlength="6" <?= $usuario ? '' : 'required' ?>>
    </div>
    <div class="col-md-6">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" required value="<?= e(old('email', $usuario['email'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" value="<?= e(old('telefono', $usuario['telefono'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Rol *</label>
        <select name="id_rol" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($roles as $r): ?>
                <option value="<?= (int) $r['id_rol'] ?>" <?= old('id_rol', $usuario['id_rol'] ?? 0) == $r['id_rol'] ? 'selected' : '' ?>>
                    <?= e($r['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6 d-flex align-items-end">
        <div class="form-check">
            <input type="checkbox" name="activo" id="activo" class="form-check-input" <?= oldCheck('activo', !$usuario || $usuario['activo']) ? 'checked' : '' ?>>
            <label for="activo" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('usuarios')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>