<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-4">Bienvenido, <?= e($_SESSION['usuario']['nombres']) ?></h4>

<div class="row g-3 mb-4">
    <?php if (moduloActivo('pacientes')): ?>
        <div class="col-md-4"><div class="card tarjeta"><div class="card-body">
            <i class="bi bi-people"></i>
            <h2><?= e($total['pacientes']) ?></h2><p>Pacientes activos</p>
        </div></div></div>
    <?php endif; ?>
    <?php if (moduloActivo('medicos')): ?>
        <div class="col-md-4"><div class="card tarjeta"><div class="card-body">
            <i class="bi bi-person-badge"></i>
            <h2><?= e($total['medicos']) ?></h2><p>Doctores activos</p>
        </div></div></div>
    <?php endif; ?>
    <?php if (moduloActivo('citas')): ?>
        <div class="col-md-4"><div class="card tarjeta"><div class="card-body">
            <i class="bi bi-calendar-check"></i>
            <h2><?= e($total['citas_hoy']) ?></h2><p>Citas de hoy</p>
        </div></div></div>
    <?php endif; ?>
</div>

<?php if (moduloActivo('citas')): ?>
<div class="card">
    <div class="card-header">Citas de hoy</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Hora</th><th>Paciente</th><th>Doctor</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($citasHoy as $c): ?>
                <tr>
                    <td><?= e(substr($c['hora_inicio'], 0, 5)) ?></td>
                    <td><?= e($c['paciente']) ?></td>
                    <td><?= e($c['medico']) ?></td>
                    <td><span class="badge" style="background:<?= e($c['color'] ?? '#6c757d') ?>;color:<?= colorTexto($c['color'] ?? '#6c757d') ?>"><?= e($c['estado']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$citasHoy): ?>
                <tr><td colspan="4" class="text-center text-muted">No hay citas para hoy.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>