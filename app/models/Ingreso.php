<?php
// Ingresos de hospitalización: internar y dar de alta (ocupa / libera la cama)
class Ingreso
{
    public const TIPOS_ALTA = ['MEJORADO', 'REFERIDO', 'VOLUNTARIA', 'FALLECIDO'];

    // Estado al que pasa la cama tras el alta
    public const ESTADO_CAMA_ALTA = 'LIMPIEZA';

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Lista por estado (INTERNADO, ALTA o todos) y búsqueda de paciente (paginado)
    public function listar(string $estado = 'INTERNADO', string $busqueda = ''): array
    {
        $sql = "
            SELECT i.id_ingreso, i.fecha_ingreso, i.fecha_alta, i.motivo_ingreso, i.tipo_alta, i.estado,
                   DATEDIFF(COALESCE(i.fecha_alta, NOW()), i.fecha_ingreso) AS dias,
                   CONCAT(p.apellido_paterno, ' ', COALESCE(p.apellido_materno, ''), ', ', p.nombres) AS paciente,
                   p.numero_documento,
                   CONCAT(a.nombre, ' · Hab. ', h.numero, ' · Cama ', c.codigo) AS ubicacion,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico,
                   d.codigo_cie10, d.descripcion AS diagnostico
            FROM ingresos_hospitalizacion AS i
            INNER JOIN pacientes AS p ON i.id_paciente = p.id_paciente
            INNER JOIN camas AS c ON i.id_cama = c.id_cama
            INNER JOIN habitaciones AS h ON c.id_habitacion = h.id_habitacion
            INNER JOIN areas_hospitalizacion AS a ON h.id_area = a.id_area
            INNER JOIN medicos AS m ON i.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            LEFT JOIN diagnosticos AS d ON i.id_diagnostico_ingreso = d.id_diagnostico
            WHERE 1 = 1
        ";
        $params = [];

        if ($estado !== '') {
            $sql .= " AND i.estado = :estado";
            $params[':estado'] = $estado;
        }
        if ($busqueda !== '') {
            $sql .= " AND (p.numero_documento LIKE :b1 OR p.nombres LIKE :b2 OR p.apellido_paterno LIKE :b3)";
            $b = '%' . $busqueda . '%';
            $params += [':b1' => $b, ':b2' => $b, ':b3' => $b];
        }

        $sql .= " ORDER BY i.fecha_ingreso DESC";
        return Paginador::consulta($this->conexion, $sql, $params);
    }

    // Ingreso con datos para la pantalla de alta
    public function buscarPorId(int $id): ?array
    {
        $sql = "
            SELECT i.*,
                   CONCAT(p.apellido_paterno, ' ', COALESCE(p.apellido_materno, ''), ', ', p.nombres) AS paciente,
                   p.numero_documento,
                   CONCAT(a.nombre, ' · Hab. ', h.numero, ' · Cama ', c.codigo) AS ubicacion,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico,
                   d.codigo_cie10, d.descripcion AS diagnostico
            FROM ingresos_hospitalizacion AS i
            INNER JOIN pacientes AS p ON i.id_paciente = p.id_paciente
            INNER JOIN camas AS c ON i.id_cama = c.id_cama
            INNER JOIN habitaciones AS h ON c.id_habitacion = h.id_habitacion
            INNER JOIN areas_hospitalizacion AS a ON h.id_area = a.id_area
            INNER JOIN medicos AS m ON i.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            LEFT JOIN diagnosticos AS d ON i.id_diagnostico_ingreso = d.id_diagnostico
            WHERE i.id_ingreso = :id
            LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Interna al paciente en una transacción: bloquea la cama, valida que esté libre
     * y que el paciente no esté ya internado, registra el ingreso y ocupa la cama.
     * Lanza RuntimeException con un mensaje para el usuario si algo no cuadra.
     */
    public function ingresar(array $d): int
    {
        $this->conexion->beginTransaction();
        try {
            $stmt = $this->conexion->prepare("SELECT estado FROM camas WHERE id_cama = :id FOR UPDATE");
            $stmt->execute([':id' => $d['id_cama']]);
            $estadoCama = $stmt->fetchColumn();

            if (!in_array($estadoCama, Cama::ESTADOS_INGRESO, true)) {
                throw new RuntimeException('La cama ya no está disponible. Elige otra.');
            }

            $stmt = $this->conexion->prepare("
                SELECT COUNT(*) FROM ingresos_hospitalizacion WHERE id_paciente = :p AND estado = 'INTERNADO' FOR UPDATE
            ");
            $stmt->execute([':p' => $d['id_paciente']]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('El paciente ya está internado. Dale de alta antes de un nuevo ingreso.');
            }

            $this->conexion->prepare("
                INSERT INTO ingresos_hospitalizacion
                    (id_paciente, id_cama, id_medico, id_diagnostico_ingreso, id_usuario_registro,
                     fecha_ingreso, motivo_ingreso, observaciones)
                VALUES
                    (:id_paciente, :id_cama, :id_medico, :id_diagnostico_ingreso, :id_usuario_registro,
                     :fecha_ingreso, :motivo_ingreso, :observaciones)
            ")->execute($d);
            $id = (int) $this->conexion->lastInsertId();

            $this->conexion->prepare("UPDATE camas SET estado = 'OCUPADA' WHERE id_cama = :id")
                ->execute([':id' => $d['id_cama']]);

            $this->conexion->commit();
            return $id;
        } catch (Throwable $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    /**
     * Da de alta en una transacción: valida que siga internado y que la fecha de alta
     * no sea anterior al ingreso, cierra el ingreso y pasa la cama a limpieza.
     */
    public function darAlta(int $id, array $d): void
    {
        $this->conexion->beginTransaction();
        try {
            $stmt = $this->conexion->prepare("
                SELECT id_cama, fecha_ingreso, estado FROM ingresos_hospitalizacion WHERE id_ingreso = :id FOR UPDATE
            ");
            $stmt->execute([':id' => $id]);
            $ingreso = $stmt->fetch();

            if (!$ingreso || $ingreso['estado'] !== 'INTERNADO') {
                throw new RuntimeException('El paciente ya no está internado.');
            }
            if ($d['fecha_alta'] < $ingreso['fecha_ingreso']) {
                throw new RuntimeException('La fecha de alta no puede ser anterior al ingreso (' . $ingreso['fecha_ingreso'] . ').');
            }

            // Las observaciones del alta se agregan a las del ingreso
            $this->conexion->prepare("
                UPDATE ingresos_hospitalizacion SET
                    fecha_alta = :fecha_alta, tipo_alta = :tipo_alta, estado = 'ALTA',
                    observaciones = CONCAT_WS('\n', observaciones, :obs)
                WHERE id_ingreso = :id
            ")->execute([
                ':fecha_alta' => $d['fecha_alta'],
                ':tipo_alta'  => $d['tipo_alta'],
                ':obs'        => $d['observaciones'] !== null ? 'Alta: ' . $d['observaciones'] : null,
                ':id'         => $id,
            ]);

            $this->conexion->prepare("UPDATE camas SET estado = :estado WHERE id_cama = :id")
                ->execute([':estado' => self::ESTADO_CAMA_ALTA, ':id' => $ingreso['id_cama']]);

            $this->conexion->commit();
        } catch (Throwable $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }
}
