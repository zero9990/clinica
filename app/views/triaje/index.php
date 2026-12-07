<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
</div>

<form method="GET" action="<?= e(url('triaje')) ?>" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="date" name="fecha" class="form-control" value="<?= e($fecha) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('triaje')) ?>" class="btn btn-link">Hoy</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Hora</th><th>Documento</th><th>Paciente</th><th>Doctor</th><th>Estado</th><th>Prioridad</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($citas as $c): ?>
            <tr>
                <td><?= e(substr($c['hora_inicio'], 0, 5)) ?></td>
                <td><?= e($c['numero_documento']) ?></td>
                <td><?= e($c['paciente']) ?></td>
                <td><?= e($c['medico']) ?></td>
                <td><span class="badge" style="background:<?= e($c['color'] ?? '#6c757d') ?>;color:<?= colorTexto($c['color'] ?? '#6c757d') ?>"><?= e($c['estado']) ?></span></td>
                <td>
                    <?php if ($c['prioridad']): ?>
                        <span class="badge bg-<?= e($c['prioridad'][1]) ?>"><?= e($c['prioridad'][0]) ?></span>
                    <?php else: ?>
                        <span class="text-muted">Pendiente</span>
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <?php if ($c['cerrado']): ?>
                        <!-- Cita atendida o cerrada: el triaje queda como registro, ya no se edita -->
                        <span class="text-muted small"><i class="bi bi-lock"></i> Cerrado</span>
                    <?php elseif ($c['id_triaje']): ?>
                        <a href="<?= e(url('triaje-registrar&id=' . ((int) $c['id_cita']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
                    <?php else: ?>
                        <a href="<?= e(url('triaje-registrar&id=' . ((int) $c['id_cita']))) ?>" class="btn btn-sm btn-primary"><i class="bi bi-heart-pulse"></i> Triaje</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$citas): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay pacientes en espera.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
