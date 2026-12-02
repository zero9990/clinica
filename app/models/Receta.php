<?php
// Recetas médicas de una consulta y su detalle de medicamentos
class Receta
{
    // Prefijo del número de receta (RX-000001)
    public const PREFIJO = 'RX-';

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Recetas de la consulta, cada una con su lista de ítems en 'items'
    public function listarPorConsulta(int $idConsulta): array
    {
        $stmt = $this->conexion->prepare("
            SELECT *, DATE_ADD(fecha_emision, INTERVAL vigencia_dias DAY) AS vence
            FROM recetas_medicas WHERE id_consulta = :id ORDER BY id_receta
        ");
        $stmt->execute([':id' => $idConsulta]);
        $recetas = $stmt->fetchAll();

        foreach ($recetas as &$r) {
            $r['items'] = $this->items((int) $r['id_receta']);
        }
        unset($r);
        return $recetas;
    }

    // Medicamentos de una receta
    public function items(int $idReceta): array
    {
        $stmt = $this->conexion->prepare("
            SELECT dr.*, m.nombre_comercial, m.principio_activo, m.concentracion, m.forma_farmaceutica
            FROM detalle_receta AS dr
            INNER JOIN medicamentos AS m ON dr.id_medicamento = m.id_medicamento
            WHERE dr.id_receta = :id
            ORDER BY dr.id_detalle_receta
        ");
        $stmt->execute([':id' => $idReceta]);
        return $stmt->fetchAll();
    }

    // Receta con paciente, médico (CMP) y diagnóstico principal, para imprimir
    public function datosImpresion(int $idReceta): ?array
    {
        $sql = "
            SELECT r.*, DATE_ADD(r.fecha_emision, INTERVAL r.vigencia_dias DAY) AS vence,
                   cm.id_cita, cm.fecha_hora,
                   CONCAT(e.nombres, ' ', e.apellido_paterno, ' ', COALESCE(e.apellido_materno, '')) AS medico,
                   md.cmp, md.rne,
                   CONCAT(p.apellido_paterno, ' ', COALESCE(p.apellido_materno, ''), ', ', p.nombres) AS paciente,
                   td.abreviatura AS tipo_documento, p.numero_documento, p.fecha_nacimiento, p.sexo,
                   hc.numero_historia, hc.alergias,
                   (SELECT CONCAT(d.codigo_cie10, ' - ', d.descripcion)
                    FROM consulta_diagnostico AS cd
                    INNER JOIN diagnosticos AS d ON cd.id_diagnostico = d.id_diagnostico
                    WHERE cd.id_consulta = cm.id_consulta
                    ORDER BY cd.es_principal DESC LIMIT 1) AS diagnostico
            FROM recetas_medicas AS r
            INNER JOIN consultas_medicas AS cm ON r.id_consulta = cm.id_consulta
            INNER JOIN medicos AS md ON cm.id_medico = md.id_medico
            INNER JOIN empleados AS e ON md.id_empleado = e.id_empleado
            INNER JOIN historia_clinica AS hc ON cm.id_historia = hc.id_historia
            INNER JOIN pacientes AS p ON hc.id_paciente = p.id_paciente
            INNER JOIN tipo_documento AS td ON p.id_tipo_documento = td.id_tipo_documento
            WHERE r.id_receta = :id
            LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idReceta]);
        return $stmt->fetch() ?: null;
    }

    // Receta con el médico y la cita de su consulta (para permisos y redirección)
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("
            SELECT r.*, cm.id_medico, cm.id_cita
            FROM recetas_medicas AS r
            INNER JOIN consultas_medicas AS cm ON r.id_consulta = cm.id_consulta
            WHERE r.id_receta = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // Crea la receta con número correlativo basado en el id
    public function crear(int $idConsulta, int $vigencia, ?string $indicaciones): int
    {
        $this->conexion->beginTransaction();
        try {
            $this->conexion->prepare("
                INSERT INTO recetas_medicas (id_consulta, numero_receta, vigencia_dias, indicaciones_generales)
                VALUES (:c, :tmp, :v, :i)
            ")->execute([':c' => $idConsulta, ':tmp' => 'TMP-' . uniqid(), ':v' => $vigencia, ':i' => $indicaciones]);
            $id = (int) $this->conexion->lastInsertId();

            $this->conexion->prepare("UPDATE recetas_medicas SET numero_receta = :n WHERE id_receta = :id")
                ->execute([':n' => self::PREFIJO . str_pad((string) $id, 6, '0', STR_PAD_LEFT), ':id' => $id]);
            $this->conexion->commit();
            return $id;
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    public function agregarItem(array $d): int
    {
        $sql = "
            INSERT INTO detalle_receta
                (id_receta, id_medicamento, dosis, via_administracion, frecuencia, duracion_dias, cantidad_total, indicaciones)
            VALUES
                (:id_receta, :id_medicamento, :dosis, :via_administracion, :frecuencia, :duracion_dias, :cantidad_total, :indicaciones)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function quitarItem(int $idDetalle, int $idReceta): bool
    {
        $sql = "DELETE FROM detalle_receta WHERE id_detalle_receta = :id AND id_receta = :r";
        return $this->conexion->prepare($sql)->execute([':id' => $idDetalle, ':r' => $idReceta]);
    }

    // Solo se anula si aún no se ha dispensado nada
    public function anular(int $id): bool
    {
        $sql = "UPDATE recetas_medicas SET estado = 'ANULADA' WHERE id_receta = :id AND estado = 'EMITIDA'";
        return $this->conexion->prepare($sql)->execute([':id' => $id]);
    }
}
