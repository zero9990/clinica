<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
$idP = (int) $paciente['id_paciente'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('pacientes')) ?>" class="btn btn-secondary">Volver</a>
</div>

<div class="card mb-3"><div class="card-body row g-2">
    <div class="col-md-4"><strong>Paciente:</strong> <?= e($paciente['apellido_paterno'] . ' ' . $paciente['apellido_materno'] . ', ' . $paciente['nombres']) ?></div>
    <div class="col-md-4"><strong>Documento:</strong> <?= e($paciente['tipo_documento'] . ' ' . $paciente['numero_documento']) ?></div>
    <div class="col-md-4"><strong>Nacimiento:</strong> <?= e($paciente['fecha_nacimiento']) ?></div>
    <div class="col-md-4"><strong>Teléfono:</strong> <?= e($paciente['telefono'] ?: '-') ?></div>
    <div class="col-md-8"><strong>Dirección:</strong> <?= e($paciente['direccion'] ?: '-') ?></div>
</div></div>

<div class="card mb-3">
    <div class="card-header">Seguros</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Seguro</th><th>Póliza</th><th>Titular</th><th>Cobertura</th><th>Vigencia</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($segurosPaciente as $s): ?>
                <tr>
                    <td><?= e($s['nombre']) ?> <small class="text-muted">(<?= e($s['tipo']) ?>)</small></td>
                    <td><?= e($s['numero_poliza']) ?></td>
                    <td><?= e($s['titular'] ?: '-') ?></td>
                    <td><?= e($s['cobertura_porcentaje']) ?>%</td>
                    <td><?= e($s['fecha_inicio']) ?> al <?= e($s['fecha_fin'] ?: 'indefinida') ?></td>
                    <td class="text-end">
                        <?= botonPost('paciente-seguro-quitar', ['id' => $idP, 'seguro' => (int) $s['id_paciente_seguro']],
                            '<i class="bi bi-trash"></i>', ['clase' => 'btn btn-sm btn-outline-danger', 'confirmar' => '¿Quitar este seguro?']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$segurosPaciente): ?>
                <tr><td colspan="6" class="text-center text-muted">Sin seguros registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">
        <form method="POST" action="<?= e(url('paciente-seguro-agregar')) ?>" class="row g-2">
            <?= campoCsrf() ?>
            <input type="hidden" name="id_paciente" value="<?= $idP ?>">
            <div class="col-md-3">
                <select name="id_seguro" class="form-select" required>
                    <option value="">Seguro</option>
                    <?php foreach ($segurosDisponibles as $sd): ?>
                        <option value="<?= (int) $sd['id_seguro'] ?>"><?= e($sd['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><input type="text" name="numero_poliza" class="form-control" placeholder="N.º póliza" required></div>
            <div class="col-md-2"><input type="text" name="titular" class="form-control" placeholder="Titular"></div>
            <div class="col-md-2"><input type="date" name="fecha_inicio" class="form-control" required title="Inicio"></div>
            <div class="col-md-2"><input type="date" name="fecha_fin" class="form-control" title="Fin (opcional)"></div>
            <div class="col-md-1"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i></button></div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">Contactos de emergencia</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Nombre</th><th>Parentesco</th><th>Teléfono</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($contactos as $c): ?>
                <tr>
                    <td><?= e($c['nombre_completo']) ?></td>
                    <td><?= e($c['parentesco']) ?></td>
                    <td><?= e($c['telefono']) ?></td>
                    <td class="text-end">
                        <?= botonPost('paciente-contacto-quitar', ['id' => $idP, 'contacto' => (int) $c['id_contacto']],
                            '<i class="bi bi-trash"></i>', ['clase' => 'btn btn-sm btn-outline-danger', 'confirmar' => '¿Eliminar este contacto?']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$contactos): ?>
                <tr><td colspan="4" class="text-center text-muted">Sin contactos registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">
        <form method="POST" action="<?= e(url('paciente-contacto-agregar')) ?>" class="row g-2">
            <?= campoCsrf() ?>
            <input type="hidden" name="id_paciente" value="<?= $idP ?>">
            <div class="col-md-4"><input type="text" name="nombre_completo" class="form-control" placeholder="Nombre completo" required></div>
            <div class="col-md-3"><input type="text" name="parentesco" class="form-control" placeholder="Parentesco" required></div>
            <div class="col-md-3"><input type="text" name="telefono" class="form-control" placeholder="Teléfono" required></div>
            <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> Agregar</button></div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>