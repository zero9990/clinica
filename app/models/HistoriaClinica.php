<?php
// Historia clínica: una por paciente, con número correlativo
class HistoriaClinica
{
    // Prefijo del número de historia (HC-000001)
    public const PREFIJO = 'HC-';

    // Campos de antecedentes editables
    public const CAMPOS = [
        'antecedentes_personales'  => 'Antecedentes personales',
        'antecedentes_familiares'  => 'Antecedentes familiares',
        'antecedentes_quirurgicos' => 'Antecedentes quirúrgicos',
        'alergias'                 => 'Alergias',
        'medicacion_habitual'      => 'Medicación habitual',
        'habitos_nocivos'          => 'Hábitos nocivos',
        'observaciones'            => 'Observaciones',
    ];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    public function buscarPorPaciente(int $idPaciente): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM historia_clinica WHERE id_paciente = :id LIMIT 1");
        $stmt->execute([':id' => $idPaciente]);
        return $stmt->fetch() ?: null;
    }

    // Devuelve la historia del paciente; si no tiene, la crea
    public function obtenerOCrear(int $idPaciente): array
    {
        $historia = $this->buscarPorPaciente($idPaciente);
        if ($historia) {
            return $historia;
        }

        try {
            // Número temporal único; luego se reemplaza por el correlativo basado en el id
            $this->conexion->beginTransaction();
            $this->conexion->prepare("INSERT INTO historia_clinica (id_paciente, numero_historia) VALUES (:p, :tmp)")
                ->execute([':p' => $idPaciente, ':tmp' => 'TMP-' . uniqid()]);
            $id = (int) $this->conexion->lastInsertId();
            $numero = self::PREFIJO . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
            $this->conexion->prepare("UPDATE historia_clinica SET numero_historia = :n WHERE id_historia = :id")
                ->execute([':n' => $numero, ':id' => $id]);
            $this->conexion->commit();
            // Se crea de forma automática al primer uso, por eso se audita aquí
            auditar('crear', 'historia/historias', $id, ['numero_historia' => $numero, 'id_paciente' => $idPaciente]);
        } catch (PDOException $e) {
            // Si otro usuario la creó al mismo tiempo, se usa la suya
            $this->conexion->rollBack();
        }
        return $this->buscarPorPaciente($idPaciente);
    }

    public function actualizarAntecedentes(int $idHistoria, array $d): bool
    {
        $sets = [];
        foreach (array_keys(self::CAMPOS) as $campo) {
            $sets[] = "$campo = :$campo";
        }
        $sql = "UPDATE historia_clinica SET " . implode(', ', $sets) . " WHERE id_historia = :id";
        $d['id'] = $idHistoria;
        return $this->conexion->prepare($sql)->execute($d);
    }

    // Pacientes con su número de historia, si ya tienen (paginado: ['filas', 'paginacion'])
    public function buscarPacientes(string $busqueda = ''): array
    {
        $sql = "
            SELECT p.id_paciente, p.numero_documento, p.fecha_nacimiento,
                   CONCAT(p.apellido_paterno, ' ', COALESCE(p.apellido_materno, ''), ', ', p.nombres) AS paciente,
                   h.numero_historia, h.fecha_apertura
            FROM pacientes AS p
            LEFT JOIN historia_clinica AS h ON h.id_paciente = p.id_paciente
            WHERE p.estado = 1
        ";
        $params = [];

        if ($busqueda !== '') {
            $sql .= " AND (p.numero_documento LIKE :b1 OR p.nombres LIKE :b2 OR p.apellido_paterno LIKE :b3 OR h.numero_historia LIKE :b4)";
            $b = '%' . $busqueda . '%';
            $params = [':b1' => $b, ':b2' => $b, ':b3' => $b, ':b4' => $b];
        }

        $sql .= " ORDER BY p.apellido_paterno, p.nombres";
        return Paginador::consulta($this->conexion, $sql, $params);
    }
}
