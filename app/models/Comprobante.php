<?php
// Comprobantes de pago (factura, boleta...) y su detalle
class Comprobante
{
    // IGV, moneda y series de factura/boleta se configuran en Configuración (ver métodos estáticos abajo)

    // Tipos distintos de factura y boleta: serie = prefijo del tipo + este número (ej. N001)
    public const SERIE_NUMERO = '001';

    // Códigos SUNAT: la factura exige RUC y razón social
    public const CODIGO_FACTURA = '01';
    public const CODIGO_BOLETA = '03';

    public const TIPOS_ITEM = ['CONSULTA', 'MEDICAMENTO', 'PROCEDIMIENTO', 'HOSPITALIZACION', 'OTRO'];

    // Ítems que se escriben a mano. Los medicamentos solo se cobran desde dispensaciones reales
    // (así no se cobra lo que no se entregó, ni se cobra dos veces lo entregado)
    public const TIPOS_ITEM_MANUAL = ['CONSULTA', 'PROCEDIMIENTO', 'HOSPITALIZACION', 'OTRO'];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Número legible: F001-00000025
    public static function numeroCompleto(string $serie, int $numero): string
    {
        return $serie . '-' . str_pad((string) $numero, 8, '0', STR_PAD_LEFT);
    }

    // ----- Ajustes (desde Configuración, con valores por defecto) -----

    // Tasa del IGV como fracción (18 % → 0.18)
    public static function tasaIgv(): float
    {
        return (float) ajuste('igv_porcentaje', 18) / 100;
    }

    // Si los precios ingresados ya incluyen el IGV
    public static function preciosIncluyenIgv(): bool
    {
        return (bool) ajuste('precios_incluyen_igv', 1);
    }

    // Serie que corresponde a un tipo de comprobante (necesita codigo_sunat y serie_prefijo)
    public static function serieDe(array $tipo): string
    {
        $porDefecto = $tipo['serie_prefijo'] . self::SERIE_NUMERO;
        return match ($tipo['codigo_sunat']) {
            self::CODIGO_FACTURA => ajuste('serie_factura', $porDefecto),
            self::CODIGO_BOLETA  => ajuste('serie_boleta', $porDefecto),
            default              => $porDefecto,
        };
    }

    /**
     * Calcula el subtotal de cada ítem y los totales del comprobante.
     * Ítem: cantidad × precio − descuento. Subtotal del comprobante = base imponible (sin IGV).
     */
    public static function calcularTotales(array $items): array
    {
        $suma = 0;
        $descuento = 0;
        foreach ($items as &$i) {
            $i['subtotal'] = round($i['cantidad'] * $i['precio_unitario'] - $i['descuento'], 2);
            $suma += $i['subtotal'];
            $descuento += $i['descuento'];
        }
        unset($i);

        $tasa = self::tasaIgv();
        if (self::preciosIncluyenIgv()) {
            $total = round($suma, 2);
            $subtotal = round($total / (1 + $tasa), 2);
            $igv = round($total - $subtotal, 2);
        } else {
            $subtotal = round($suma, 2);
            $igv = round($subtotal * $tasa, 2);
            $total = round($subtotal + $igv, 2);
        }

        return [
            'items'     => $items,
            'subtotal'  => $subtotal,
            'igv'       => $igv,
            'descuento' => round($descuento, 2),
            'total'     => $total,
        ];
    }

    // Listado con filtros por rango de fechas, paciente/número y estado (paginado)
    public function listar(string $desde, string $hasta, string $busqueda = '', string $estado = ''): array
    {
        $sql = "
            SELECT cp.id_comprobante, cp.serie, cp.numero, cp.fecha_emision, cp.total, cp.estado,
                   tc.nombre AS tipo, mp.nombre AS metodo,
                   CONCAT(p.apellido_paterno, ' ', p.nombres) AS paciente, p.numero_documento,
                   cp.razon_social_cliente
            FROM comprobantes_pago AS cp
            INNER JOIN tipos_comprobante AS tc ON cp.id_tipo_comprobante = tc.id_tipo_comprobante
            INNER JOIN metodos_pago AS mp ON cp.id_metodo_pago = mp.id_metodo_pago
            INNER JOIN pacientes AS p ON cp.id_paciente = p.id_paciente
            WHERE DATE(cp.fecha_emision) BETWEEN :desde AND :hasta
        ";
        $params = [':desde' => $desde, ':hasta' => $hasta];

        if ($busqueda !== '') {
            $sql .= " AND (p.numero_documento LIKE :b1 OR p.nombres LIKE :b2 OR p.apellido_paterno LIKE :b3
                           OR CONCAT(cp.serie, '-', cp.numero) LIKE :b4 OR cp.ruc_cliente LIKE :b5)";
            $b = '%' . $busqueda . '%';
            $params += [':b1' => $b, ':b2' => $b, ':b3' => $b, ':b4' => $b, ':b5' => $b];
        }
        if ($estado !== '') {
            $sql .= " AND cp.estado = :estado";
            $params[':estado'] = $estado;
        }

        $sql .= " ORDER BY cp.fecha_emision DESC, cp.id_comprobante DESC";
        return Paginador::consulta($this->conexion, $sql, $params);
    }

    // Cabecera completa para la vista imprimible
    public function buscarPorId(int $id): ?array
    {
        $sql = "
            SELECT cp.*, tc.nombre AS tipo, tc.codigo_sunat, mp.nombre AS metodo,
                   CONCAT(p.apellido_paterno, ' ', COALESCE(p.apellido_materno, ''), ', ', p.nombres) AS paciente,
                   p.numero_documento, p.direccion AS direccion_paciente, td.abreviatura AS tipo_documento,
                   CONCAT(u.nombres, ' ', u.apellidos) AS usuario
            FROM comprobantes_pago AS cp
            INNER JOIN tipos_comprobante AS tc ON cp.id_tipo_comprobante = tc.id_tipo_comprobante
            INNER JOIN metodos_pago AS mp ON cp.id_metodo_pago = mp.id_metodo_pago
            INNER JOIN pacientes AS p ON cp.id_paciente = p.id_paciente
            INNER JOIN tipo_documento AS td ON p.id_tipo_documento = td.id_tipo_documento
            INNER JOIN usuarios AS u ON cp.id_usuario = u.id_usuario
            WHERE cp.id_comprobante = :id
            LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function detalle(int $idComprobante): array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM detalle_comprobante WHERE id_comprobante = :id ORDER BY id_detalle");
        $stmt->execute([':id' => $idComprobante]);
        return $stmt->fetchAll();
    }

    /**
     * Emite el comprobante y su detalle en una transacción.
     * El número correlativo se toma bloqueando la fila del tipo de comprobante,
     * así dos emisiones simultáneas no obtienen el mismo número.
     */
    public function emitir(array $cab, array $items): int
    {
        $this->conexion->beginTransaction();
        try {
            // Ciclo de vida: la cita y las dispensaciones se vuelven a revisar con bloqueo,
            // por si otro cajero las cobró o la cita se canceló mientras se llenaba el formulario
            if ($cab['id_cita']) {
                $error = $this->errorCita((int) $cab['id_cita'], (int) $cab['id_paciente'], true);
                if ($error !== '') {
                    throw new RuntimeException($error);
                }
            }
            foreach ($items as $i) {
                if (!empty($i['id_dispensacion'])) {
                    $error = $this->errorDispensacion((int) $i['id_dispensacion'], (int) $cab['id_paciente'], true);
                    if ($error !== '') {
                        throw new RuntimeException($error);
                    }
                }
            }

            $stmt = $this->conexion->prepare("SELECT serie_prefijo, codigo_sunat FROM tipos_comprobante WHERE id_tipo_comprobante = :id FOR UPDATE");
            $stmt->execute([':id' => $cab['id_tipo_comprobante']]);
            $serie = self::serieDe($stmt->fetch());

            $stmt = $this->conexion->prepare("
                SELECT COALESCE(MAX(numero), 0) + 1 FROM comprobantes_pago
                WHERE id_tipo_comprobante = :t AND serie = :s
            ");
            $stmt->execute([':t' => $cab['id_tipo_comprobante'], ':s' => $serie]);
            $numero = (int) $stmt->fetchColumn();

            $this->conexion->prepare("
                INSERT INTO comprobantes_pago
                    (id_tipo_comprobante, id_paciente, id_metodo_pago, id_usuario, id_cita, serie, numero,
                     ruc_cliente, razon_social_cliente, referencia_pago, subtotal, igv, descuento, total)
                VALUES
                    (:id_tipo_comprobante, :id_paciente, :id_metodo_pago, :id_usuario, :id_cita, :serie, :numero,
                     :ruc_cliente, :razon_social_cliente, :referencia_pago, :subtotal, :igv, :descuento, :total)
            ")->execute($cab + ['serie' => $serie, 'numero' => $numero]);
            $id = (int) $this->conexion->lastInsertId();

            $det = $this->conexion->prepare("
                INSERT INTO detalle_comprobante
                    (id_comprobante, tipo_item, id_dispensacion, descripcion, cantidad, precio_unitario, descuento, subtotal)
                VALUES (:id, :tipo_item, :id_dispensacion, :descripcion, :cantidad, :precio_unitario, :descuento, :subtotal)
            ");
            foreach ($items as $i) {
                $det->execute([
                    ':id'              => $id,
                    ':tipo_item'       => $i['tipo_item'],
                    ':id_dispensacion' => $i['id_dispensacion'] ?? null,
                    ':descripcion'     => $i['descripcion'],
                    ':cantidad'        => $i['cantidad'],
                    ':precio_unitario' => $i['precio_unitario'],
                    ':descuento'       => $i['descuento'],
                    ':subtotal'        => $i['subtotal'],
                ]);
            }

            $this->conexion->commit();
            return $id;
        } catch (Throwable $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    // Anula sin borrar; devuelve false si ya estaba anulado
    public function anular(int $id): bool
    {
        $stmt = $this->conexion->prepare("UPDATE comprobantes_pago SET estado = 'ANULADO' WHERE id_comprobante = :id AND estado = 'EMITIDO'");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Revisa si la cita se puede cobrar: es del paciente, no está cancelada / no asistió
     * y no tiene otro comprobante emitido. Devuelve el error o ''.
     * $bloquear: dentro de una transacción, bloquea la fila de la cita (FOR UPDATE).
     */
    public function errorCita(int $idCita, int $idPaciente, bool $bloquear = false): string
    {
        $stmt = $this->conexion->prepare("
            SELECT c.id_paciente, ec.nombre AS estado
            FROM citas AS c
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            WHERE c.id_cita = :id" . ($bloquear ? " FOR UPDATE" : ""));
        $stmt->execute([':id' => $idCita]);
        $cita = $stmt->fetch();

        if (!$cita || (int) $cita['id_paciente'] !== $idPaciente) {
            return 'La cita no corresponde al paciente.';
        }
        if (in_array($cita['estado'], Cita::ESTADOS_CERRADOS, true)) {
            return 'No se puede cobrar una cita "' . $cita['estado'] . '".';
        }

        $stmt = $this->conexion->prepare("
            SELECT serie, numero FROM comprobantes_pago
            WHERE id_cita = :id AND estado = 'EMITIDO' LIMIT 1" . ($bloquear ? " FOR UPDATE" : ""));
        $stmt->execute([':id' => $idCita]);
        $previo = $stmt->fetch();
        if ($previo) {
            return 'Esta cita ya fue cobrada con el comprobante ' . self::numeroCompleto($previo['serie'], (int) $previo['numero'])
                . '. Para volver a cobrarla, anúlalo primero.';
        }
        return '';
    }

    /**
     * Revisa si una dispensación se puede cobrar: es VENTA, del paciente y no está en otro comprobante emitido.
     * Devuelve el error o ''. $bloquear: bloquea la fila (FOR UPDATE) dentro de una transacción.
     */
    public function errorDispensacion(int $idDispensacion, int $idPaciente, bool $bloquear = false): string
    {
        $stmt = $this->conexion->prepare("
            SELECT id_paciente, tipo FROM dispensacion_medicamentos
            WHERE id_dispensacion = :id" . ($bloquear ? " FOR UPDATE" : ""));
        $stmt->execute([':id' => $idDispensacion]);
        $d = $stmt->fetch();

        if (!$d || (int) $d['id_paciente'] !== $idPaciente) {
            return "La dispensación #$idDispensacion no corresponde al paciente.";
        }
        if ($d['tipo'] !== 'VENTA') {
            return "La dispensación #$idDispensacion no es una venta (es " . str_replace('_', ' ', strtolower($d['tipo'])) . ').';
        }
        if ($this->dispensacionCobrada($idDispensacion)) {
            return "La dispensación #$idDispensacion ya fue cobrada en otro comprobante.";
        }
        return '';
    }

    private function dispensacionCobrada(int $idDispensacion): bool
    {
        $stmt = $this->conexion->prepare("
            SELECT COUNT(*) FROM detalle_comprobante AS dc
            INNER JOIN comprobantes_pago AS cp ON dc.id_comprobante = cp.id_comprobante
            WHERE dc.id_dispensacion = :id AND cp.estado = 'EMITIDO'
        ");
        $stmt->execute([':id' => $idDispensacion]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Dispensaciones de venta aún no cobradas (las de un comprobante anulado vuelven a estar pendientes).
     * $ids: si se indica, solo esas (para armar los ítems del comprobante).
     */
    public function dispensacionesPorCobrar(array $ids = []): array
    {
        $sql = "
            SELECT d.id_dispensacion, d.id_paciente, d.fecha_hora, d.cantidad, d.precio_unitario,
                   (d.cantidad * d.precio_unitario) AS importe,
                   m.nombre_comercial, m.concentracion, l.numero_lote
            FROM dispensacion_medicamentos AS d
            INNER JOIN lotes_medicamentos AS l ON d.id_lote = l.id_lote
            INNER JOIN medicamentos AS m ON l.id_medicamento = m.id_medicamento
            WHERE d.tipo = 'VENTA'
              AND NOT EXISTS (
                  SELECT 1 FROM detalle_comprobante AS dc
                  INNER JOIN comprobantes_pago AS cp ON dc.id_comprobante = cp.id_comprobante
                  WHERE dc.id_dispensacion = d.id_dispensacion AND cp.estado = 'EMITIDO'
              )
        ";
        $params = [];
        if ($ids) {
            $marcas = [];
            foreach (array_values($ids) as $n => $id) {
                $marcas[] = ":d$n";
                $params[":d$n"] = (int) $id;
            }
            $sql .= " AND d.id_dispensacion IN (" . implode(', ', $marcas) . ")";
        }
        $sql .= " ORDER BY d.fecha_hora DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Citas de los últimos días que se pueden cobrar (no cerradas y sin comprobante emitido)
    public function citasRecientes(int $dias = 30): array
    {
        $sql = "
            SELECT c.id_cita, c.id_paciente, c.fecha_cita, c.hora_inicio, ec.nombre AS estado, es.nombre AS especialidad
            FROM citas AS c
            INNER JOIN especialidades AS es ON c.id_especialidad = es.id_especialidad
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            WHERE c.fecha_cita BETWEEN DATE_SUB(CURDATE(), INTERVAL :dias DAY) AND CURDATE()
              AND ec.nombre NOT IN ('Cancelada', 'No asistió')
              AND NOT EXISTS (SELECT 1 FROM comprobantes_pago AS cp WHERE cp.id_cita = c.id_cita AND cp.estado = 'EMITIDO')
            ORDER BY c.fecha_cita DESC, c.hora_inicio DESC
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':dias' => $dias]);
        return $stmt->fetchAll();
    }

    // ----- Caja -----

    // Totales del día por método de pago (solo emitidos)
    public function resumenPorMetodo(string $fecha): array
    {
        $sql = "
            SELECT mp.nombre AS metodo, COUNT(*) AS cantidad, SUM(cp.total) AS total
            FROM comprobantes_pago AS cp
            INNER JOIN metodos_pago AS mp ON cp.id_metodo_pago = mp.id_metodo_pago
            WHERE DATE(cp.fecha_emision) = :f AND cp.estado = 'EMITIDO'
            GROUP BY mp.id_metodo_pago, mp.nombre
            ORDER BY total DESC
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':f' => $fecha]);
        return $stmt->fetchAll();
    }

    // Totales del día por tipo de comprobante (solo emitidos)
    public function resumenPorTipo(string $fecha): array
    {
        $sql = "
            SELECT tc.nombre AS tipo, COUNT(*) AS cantidad,
                   SUM(cp.subtotal) AS subtotal, SUM(cp.igv) AS igv, SUM(cp.total) AS total
            FROM comprobantes_pago AS cp
            INNER JOIN tipos_comprobante AS tc ON cp.id_tipo_comprobante = tc.id_tipo_comprobante
            WHERE DATE(cp.fecha_emision) = :f AND cp.estado = 'EMITIDO'
            GROUP BY tc.id_tipo_comprobante, tc.nombre
            ORDER BY tc.nombre
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':f' => $fecha]);
        return $stmt->fetchAll();
    }

    // Cantidad y monto anulado del día
    public function resumenAnulados(string $fecha): array
    {
        $stmt = $this->conexion->prepare("
            SELECT COUNT(*) AS cantidad, COALESCE(SUM(total), 0) AS total
            FROM comprobantes_pago WHERE DATE(fecha_emision) = :f AND estado = 'ANULADO'
        ");
        $stmt->execute([':f' => $fecha]);
        return $stmt->fetch();
    }
}
