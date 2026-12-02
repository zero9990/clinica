<?php
// Entrega de medicamentos al paciente (descuenta stock del lote)
class Dispensacion
{
    public const TIPOS = ['VENTA', 'ENTREGA_HOSPITALIZADO', 'CORTESIA'];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Dispensaciones de un día, con filtro opcional por paciente (paginado: ['filas', 'paginacion'])
    public function listar(string $fecha, string $busqueda = ''): array
    {
        $sql = "
            SELECT d.id_dispensacion, d.fecha_hora, d.cantidad, d.precio_unitario, d.tipo, d.id_detalle_receta,
                   (d.cantidad * d.precio_unitario) AS total,
                   CONCAT(p.apellido_paterno, ' ', p.nombres) AS paciente, p.numero_documento,
                   m.nombre_comercial, m.concentracion, l.numero_lote,
                   CONCAT(u.nombres, ' ', u.apellidos) AS usuario
            FROM dispensacion_medicamentos AS d
            INNER JOIN pacientes AS p ON d.id_paciente = p.id_paciente
            INNER JOIN lotes_medicamentos AS l ON d.id_lote = l.id_lote
            INNER JOIN medicamentos AS m ON l.id_medicamento = m.id_medicamento
            INNER JOIN usuarios AS u ON d.id_usuario = u.id_usuario
            WHERE DATE(d.fecha_hora) = :fecha
        ";
        $params = [':fecha' => $fecha];

        if ($busqueda !== '') {
            $sql .= " AND (p.numero_documento LIKE :b1 OR p.nombres LIKE :b2 OR p.apellido_paterno LIKE :b3)";
            $b = '%' . $busqueda . '%';
            $params += [':b1' => $b, ':b2' => $b, ':b3' => $b];
        }

        $sql .= " ORDER BY d.fecha_hora DESC";
        return Paginador::consulta($this->conexion, $sql, $params);
    }

    // Ítems de recetas vigentes que aún tienen cantidad por entregar
    public function recetasPendientes(): array
    {
        $sql = "
            SELECT dr.id_detalle_receta, dr.id_medicamento, hc.id_paciente, r.numero_receta,
                   m.nombre_comercial, dr.cantidad_total,
                   dr.cantidad_total - COALESCE(SUM(d.cantidad), 0) AS pendiente
            FROM detalle_receta AS dr
            INNER JOIN recetas_medicas AS r ON dr.id_receta = r.id_receta
            INNER JOIN consultas_medicas AS cm ON r.id_consulta = cm.id_consulta
            INNER JOIN historia_clinica AS hc ON cm.id_historia = hc.id_historia
            INNER JOIN medicamentos AS m ON dr.id_medicamento = m.id_medicamento
            LEFT JOIN dispensacion_medicamentos AS d ON d.id_detalle_receta = dr.id_detalle_receta
            WHERE r.estado IN ('EMITIDA', 'DISPENSADA_PARCIAL')
              AND DATE_ADD(r.fecha_emision, INTERVAL r.vigencia_dias DAY) >= CURDATE()
            GROUP BY dr.id_detalle_receta
            HAVING pendiente > 0
            ORDER BY r.numero_receta
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    /**
     * Registra la dispensación dentro de una transacción:
     * bloquea el lote, valida stock, descuenta y actualiza la receta.
     * Lanza RuntimeException con un mensaje para el usuario si algo no cuadra.
     */
    public function dispensar(array $d): int
    {
        $this->conexion->beginTransaction();
        try {
            // 1. Bloquea el lote para que nadie más lo descuente al mismo tiempo
            $stmt = $this->conexion->prepare("
                SELECT l.id_medicamento, l.stock_actual, l.estado, l.fecha_vencimiento, m.precio_venta, m.requiere_receta
                FROM lotes_medicamentos AS l
                INNER JOIN medicamentos AS m ON l.id_medicamento = m.id_medicamento
                WHERE l.id_lote = :id FOR UPDATE
            ");
            $stmt->execute([':id' => $d['id_lote']]);
            $lote = $stmt->fetch();

            if (!$lote || (int) $lote['id_medicamento'] !== $d['id_medicamento']) {
                throw new RuntimeException('El lote no corresponde al medicamento elegido.');
            }
            if ($lote['estado'] !== 'DISPONIBLE' || $lote['fecha_vencimiento'] < date('Y-m-d')) {
                throw new RuntimeException('El lote no está disponible (vencido, agotado o bloqueado).');
            }
            if ((int) $lote['stock_actual'] < $d['cantidad']) {
                throw new RuntimeException('Stock insuficiente en el lote. Disponible: ' . $lote['stock_actual'] . '.');
            }

            // 2. Medicamento con receta obligatoria: debe venir de una receta del paciente
            if ($lote['requiere_receta'] && !$d['id_detalle_receta']) {
                throw new RuntimeException('Este medicamento requiere receta: elige la receta del paciente.');
            }

            // Si viene de una receta, valida que sea del paciente, del medicamento, vigente y con saldo
            if ($d['id_detalle_receta']) {
                $this->validarDetalleReceta($d);
            }

            // 3. Descuenta stock (MySQL evalúa el SET en orden: el estado ve el stock nuevo)
            $this->conexion->prepare("
                UPDATE lotes_medicamentos
                SET stock_actual = stock_actual - :cant,
                    estado = IF(stock_actual = 0, 'AGOTADO', estado)
                WHERE id_lote = :id
            ")->execute([':cant' => $d['cantidad'], ':id' => $d['id_lote']]);

            // 4. Registra la dispensación (cortesía no se cobra)
            $precio = $d['tipo'] === 'CORTESIA' ? 0 : (float) $lote['precio_venta'];
            $this->conexion->prepare("
                INSERT INTO dispensacion_medicamentos
                    (id_paciente, id_lote, id_detalle_receta, id_usuario, cantidad, precio_unitario, tipo, observaciones)
                VALUES
                    (:id_paciente, :id_lote, :id_detalle_receta, :id_usuario, :cantidad, :precio, :tipo, :observaciones)
            ")->execute([
                ':id_paciente'       => $d['id_paciente'],
                ':id_lote'           => $d['id_lote'],
                ':id_detalle_receta' => $d['id_detalle_receta'],
                ':id_usuario'        => $d['id_usuario'],
                ':cantidad'          => $d['cantidad'],
                ':precio'            => $precio,
                ':tipo'              => $d['tipo'],
                ':observaciones'     => $d['observaciones'],
            ]);
            $id = (int) $this->conexion->lastInsertId();

            // 5. Actualiza el estado de la receta según lo entregado
            if ($d['id_detalle_receta']) {
                $this->actualizarEstadoReceta($d['id_detalle_receta']);
            }

            $this->conexion->commit();
            return $id;
        } catch (Throwable $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    private function validarDetalleReceta(array $d): void
    {
        $stmt = $this->conexion->prepare("
            SELECT dr.id_medicamento, hc.id_paciente,
                   DATE_ADD(r.fecha_emision, INTERVAL r.vigencia_dias DAY) >= CURDATE() AS vigente,
                   dr.cantidad_total - COALESCE((SELECT SUM(cantidad) FROM dispensacion_medicamentos
                                                 WHERE id_detalle_receta = dr.id_detalle_receta), 0) AS pendiente
            FROM detalle_receta AS dr
            INNER JOIN recetas_medicas AS r ON dr.id_receta = r.id_receta
            INNER JOIN consultas_medicas AS cm ON r.id_consulta = cm.id_consulta
            INNER JOIN historia_clinica AS hc ON cm.id_historia = hc.id_historia
            WHERE dr.id_detalle_receta = :id AND r.estado IN ('EMITIDA', 'DISPENSADA_PARCIAL')
            FOR UPDATE
        ");
        $stmt->execute([':id' => $d['id_detalle_receta']]);
        $det = $stmt->fetch();

        if (!$det || (int) $det['id_paciente'] !== $d['id_paciente'] || (int) $det['id_medicamento'] !== $d['id_medicamento']) {
            throw new RuntimeException('La receta no corresponde al paciente o al medicamento.');
        }
        if (!$det['vigente']) {
            throw new RuntimeException('La receta está vencida: el médico debe emitir una nueva.');
        }
        if ($d['cantidad'] > (int) $det['pendiente']) {
            throw new RuntimeException('La cantidad supera lo pendiente en la receta (' . $det['pendiente'] . ').');
        }
    }

    // DISPENSADA si todos sus ítems están completos; si no, DISPENSADA_PARCIAL
    private function actualizarEstadoReceta(int $idDetalle): void
    {
        $this->conexion->prepare("
            UPDATE recetas_medicas AS r
            SET r.estado = IF(
                (SELECT COUNT(*) FROM detalle_receta AS dr
                 WHERE dr.id_receta = r.id_receta
                   AND dr.cantidad_total > COALESCE((SELECT SUM(d.cantidad) FROM dispensacion_medicamentos AS d
                                                     WHERE d.id_detalle_receta = dr.id_detalle_receta), 0)
                ) = 0, 'DISPENSADA', 'DISPENSADA_PARCIAL')
            WHERE r.id_receta = (SELECT id_receta FROM detalle_receta WHERE id_detalle_receta = :id)
        ")->execute([':id' => $idDetalle]);
    }
}
