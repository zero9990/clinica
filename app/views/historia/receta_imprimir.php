<?php
// Receta imprimible con el membrete de Configuración
$anulada = $receta['estado'] === 'ANULADA';
$edad = (new DateTime($receta['fecha_nacimiento']))->diff(new DateTime($receta['fecha_emision']))->y;
$botones = $receta['id_cita']
    ? '<a href="' . e(url('historia-consulta', ['cita' => (int) $receta['id_cita']])) . '" class="btn btn-secondary ms-1">Volver a la consulta</a>'
    : '';
$membreteCaja = '<div class="fw-bold">RECETA MÉDICA</div><div class="fw-bold">' . e($receta['numero_receta']) . '</div>';

require __DIR__ . '/../layouts/impresion_inicio.php';
?>
    <?php if ($anulada): ?><div class="sello">ANULADA</div><?php endif; ?>

    <?php require __DIR__ . '/../layouts/membrete.php'; ?>

    <table class="table table-sm table-borderless mb-3">
        <tr>
            <td style="width:22%"><strong>Paciente:</strong></td><td><?= e($receta['paciente']) ?></td>
            <td style="width:18%"><strong><?= e($receta['tipo_documento']) ?>:</strong></td><td><?= e($receta['numero_documento']) ?></td>
        </tr>
        <tr>
            <td><strong>Edad / sexo:</strong></td><td><?= (int) $edad ?> años · <?= e($receta['sexo']) ?></td>
            <td><strong>Historia:</strong></td><td><?= e($receta['numero_historia']) ?></td>
        </tr>
        <tr>
            <td><strong>Fecha:</strong></td><td><?= e(date('d/m/Y', strtotime($receta['fecha_emision']))) ?></td>
            <td><strong>Válida hasta:</strong></td><td><?= e(date('d/m/Y', strtotime($receta['vence']))) ?></td>
        </tr>
        <?php if ($receta['diagnostico']): ?>
            <tr><td><strong>Diagnóstico:</strong></td><td colspan="3"><?= e($receta['diagnostico']) ?></td></tr>
        <?php endif; ?>
        <?php if ($receta['alergias']): ?>
            <tr><td><strong>Alergias:</strong></td><td colspan="3" class="text-danger"><?= e($receta['alergias']) ?></td></tr>
        <?php endif; ?>
    </table>

    <h5 class="mb-2">Rp/</h5>
    <table class="table table-sm table-bordered">
        <thead class="table-light"><tr>
            <th style="width:4%">#</th><th>Medicamento</th><th>Dosis / vía</th><th>Frecuencia</th>
            <th class="text-end" style="width:8%">Días</th><th class="text-end" style="width:8%">Cant.</th>
        </tr></thead>
        <tbody>
        <?php foreach ($items as $n => $i): ?>
            <tr>
                <td><?= $n + 1 ?></td>
                <td>
                    <strong><?= e($i['principio_activo']) ?></strong> <?= e($i['concentracion']) ?>
                    <br><small class="text-muted"><?= e($i['nombre_comercial'] . ($i['forma_farmaceutica'] ? ' · ' . $i['forma_farmaceutica'] : '')) ?></small>
                    <?= $i['indicaciones'] ? '<br><small>' . e($i['indicaciones']) . '</small>' : '' ?>
                </td>
                <td><?= e($i['dosis'] . ($i['via_administracion'] ? ' · ' . $i['via_administracion'] : '')) ?></td>
                <td><?= e($i['frecuencia']) ?></td>
                <td class="text-end"><?= (int) $i['duracion_dias'] ?></td>
                <td class="text-end"><?= (int) $i['cantidad_total'] ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?>
            <tr><td colspan="6" class="text-muted">Sin medicamentos.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <?php if ($receta['indicaciones_generales']): ?>
        <p><strong>Indicaciones:</strong> <?= nl2br(e($receta['indicaciones_generales'])) ?></p>
    <?php endif; ?>

    <div class="row mt-5">
        <div class="col-6 offset-6 text-center">
            <div style="border-top:1px solid #333; padding-top:4px">
                <?= e($receta['medico']) ?><br>
                <small>CMP <?= e($receta['cmp']) ?><?= $receta['rne'] ? ' · RNE ' . e($receta['rne']) : '' ?></small>
            </div>
        </div>
    </div>
<?php require __DIR__ . '/../layouts/impresion_fin.php'; ?>
