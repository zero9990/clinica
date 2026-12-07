<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <div>
        <a href="<?= e(url('cita-calendario')) ?>" class="btn btn-outline-secondary"><i class="bi bi-calendar-week"></i> Calendario</a>
        <a href="<?= e(url('cita-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Agendar</a>
    </div>
</div>

<form method="GET" action="<?= e(url('citas')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="busqueda" class="form-control" placeholder="Buscar por paciente o documento" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-md-3">
        <input type="date" name="fecha" class="form-control" value="<?= e($fecha) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('citas')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Fecha</th><th>Hora</th><th>Paciente</th><th>Doctor</th><th>Especialidad</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($citas as $c): ?>
            <tr>
                <td><?= e($c['fecha_cita']) ?></td>
                <td><?= e(substr($c['hora_inicio'], 0, 5) . ' - ' . substr($c['hora_fin'], 0, 5)) ?></td>
                <td><?= e($c['paciente']) ?><br><small class="text-muted"><?= e($c['seguro'] ?? 'Particular') ?></small></td>
                <td><?= e($c['medico']) ?></td>
                <td><?= e($c['especialidad']) ?></td>
                <td><span class="badge" style="background:<?= e($c['color'] ?? '#6c757d') ?>;color:<?= colorTexto($c['color'] ?? '#6c757d') ?>"><?= e($c['estado']) ?></span></td>
                <td class="text-end">
                    <?php if ($c['puede_llegada']): ?>
                        <?= botonPost('cita-llegada', ['id' => (int) $c['id_cita']], '<i class="bi bi-person-check"></i> Registrar llegada',
                            ['clase' => 'btn btn-sm btn-success', 'confirmar' => '¿Registrar la llegada del paciente?']) ?>
                    <?php endif; ?>
                    <a href="<?= e(url('cita-editar&id=' . ((int) $c['id_cita']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?php // Solo los cambios manuales permitidos (los calcula CitaController::index) ?>
                    <?php if ($c['opciones']): ?>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                data-bs-toggle="dropdown" data-bs-boundary="viewport"
                                data-bs-popper-config='{"strategy":"fixed"}'>Estado</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php foreach ($c['opciones'] as $es): ?>
                                <li><?= botonPost('cita-estado', ['id' => (int) $c['id_cita'], 'estado' => (int) $es['id_estado_cita']],
                                    '<span class="badge" style="background:' . e($es['color'] ?? '#6c757d') . '">&nbsp;</span> ' . e($es['nombre']),
                                    ['clase' => 'dropdown-item', 'enLinea' => false, 'confirmar' => $es['confirmar']]) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$citas): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay citas.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>