<?php
// Consultas médicas (ligadas a la cita) y sus diagnósticos
class Consulta
{
    public const TIPOS_DIAGNOSTICO = ['PRESUNTIVO', 'DEFINITIVO', 'REPETIDO'];

    // Campos de texto de la consulta: columna => etiqueta
    public const CAMPOS = [
        'anamnesis'        => 'Anamnesis',
        'examen_fisico'    => 'Examen físico',
        'evolucion'        => 'Evolución',
        'plan_tratamiento' => 'Plan de tratamiento',
        'indicaciones'     => 'Indicaciones',
    ];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Citas del día por atender (o ya atendidas); filtro opcional por médico (paginado)
    public function citasPorAtender(string $fecha, int $idMedico = 0): array
    {
        $sql = "
            SELECT c.id_cita, c.hora_inicio, c.motivo, ec.nombre AS estado, ec.color,
                   p.numero_documento,
                   CONCAT(p.apellido_paterno, ' ', COALESCE(p.apellido_materno, ''), ', ', p.nombres) AS paciente,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico,
                   t.nivel_prioridad, cm.id_consulta
            FROM citas AS c
            INNER JOIN pacientes AS p ON c.id_paciente = p.id_paciente
            INNER JOIN medicos AS m ON c.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            LEFT JOIN triaje AS t ON t.id_cita = c.id_cita
            LEFT JOIN consultas_medicas AS cm ON cm.id_cita = c.id_cita
            WHERE c.fecha_cita = :fecha
              AND (:med = 0 OR c.id_medico = :med2)
              AND (ec.nombre IN ('En espera', 'En atención') OR cm.id_consulta IS NOT NULL)
            ORDER BY (cm.id_consulta IS NOT NULL),
                     IF(t.nivel_prioridad IS NULL, 9, FIELD(t.nivel_prioridad, 'I', 'II', 'III', 'IV', 'V')),
                     c.hora_inicio
        ";
        return Paginador::consulta($this->conexion, $sql, [':fecha' => $fecha, ':med' => $idMedico, ':med2' => $idMedico]);
    }

    // Cita con datos del paciente y del médico (cabecera de la consulta)
    public function datosCita(int $idCita): ?array
    {
        $sql = "
            SELECT c.id_cita, c.id_paciente, c.id_medico, c.fecha_cita, c.hora_inicio, c.motivo,
                   ec.nombre AS estado,
                   p.numero_documento, p.fecha_nacimiento, p.sexo, p.grupo_sanguineo,
                   CONCAT(p.apellido_paterno, ' ', COALESCE(p.apellido_materno, ''), ', ', p.nombres) AS paciente,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico
            FROM citas AS c
            INNER JOIN pacientes AS p ON c.id_paciente = p.id_paciente
            INNER JOIN medicos AS m ON c.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            WHERE c.id_cita = :id
            LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idCita]);
        return $stmt->fetch() ?: null;
    }

    public function buscarPorCita(int $idCita): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM consultas_medicas WHERE id_cita = :id LIMIT 1");
        $stmt->execute([':id' => $idCita]);
        return $stmt->fetch() ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM consultas_medicas WHERE id_consulta = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // Consultas de una historia, con su diagnóstico principal
    public function listarPorHistoria(int $idHistoria): array
    {
        $sql = "
            SELECT cm.id_consulta, cm.id_cita, cm.fecha_hora, cm.motivo_consulta,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico,
                   (SELECT CONCAT(d.codigo_cie10, ' - ', d.descripcion)
                    FROM consulta_diagnostico AS cd
                    INNER JOIN diagnosticos AS d ON cd.id_diagnostico = d.id_diagnostico
                    WHERE cd.id_consulta = cm.id_consulta
                    ORDER BY cd.es_principal DESC LIMIT 1) AS diagnostico
            FROM consultas_medicas AS cm
            INNER JOIN medicos AS m ON cm.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            WHERE cm.id_historia = :id
            ORDER BY cm.fecha_hora DESC
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idHistoria]);
        return $stmt->fetchAll();
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO consultas_medicas
                (id_historia, id_cita, id_medico, motivo_consulta, anamnesis, examen_fisico,
                 evolucion, plan_tratamiento, indicaciones, proxima_cita)
            VALUES
                (:id_historia, :id_cita, :id_medico, :motivo_consulta, :anamnesis, :examen_fisico,
                 :evolucion, :plan_tratamiento, :indicaciones, :proxima_cita)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();
    }

    // Solo cambia el contenido clínico (no la historia, cita ni médico)
    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE consultas_medicas SET
                motivo_consulta = :motivo_consulta, anamnesis = :anamnesis, examen_fisico = :examen_fisico,
                evolucion = :evolucion, plan_tratamiento = :plan_tratamiento,
                indicaciones = :indicaciones, proxima_cita = :proxima_cita
            WHERE id_consulta = :id
        ";
        unset($d['id_historia'], $d['id_cita'], $d['id_medico']);
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    // Médico vinculado al usuario (0 si no es médico)
    public function idMedicoDeUsuario(int $idUsuario): int
    {
        $sql = "
            SELECT m.id_medico FROM medicos AS m
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            WHERE e.id_usuario = :id LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idUsuario]);
        return (int) $stmt->fetchColumn();
    }

    // El administrador edita todo; el médico solo las consultas de sus citas
    public function puedeEditar(int $idMedicoConsulta, int $idUsuario, string $rol): bool
    {
        if ($rol === 'Administrador') {
            return true;
        }
        return $rol === 'Médico' && $this->idMedicoDeUsuario($idUsuario) === $idMedicoConsulta;
    }

    // ----- Diagnósticos de la consulta -----

    public function listarDiagnosticos(int $idConsulta): array
    {
        $sql = "
            SELECT cd.*, d.codigo_cie10, d.descripcion
            FROM consulta_diagnostico AS cd
            INNER JOIN diagnosticos AS d ON cd.id_diagnostico = d.id_diagnostico
            WHERE cd.id_consulta = :id
            ORDER BY cd.es_principal DESC, d.codigo_cie10
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idConsulta]);
        return $stmt->fetchAll();
    }

    // Agrega (o actualiza si ya estaba); solo puede haber un principal
    public function agregarDiagnostico(array $d): void
    {
        $this->conexion->beginTransaction();
        try {
            if ($d['es_principal']) {
                $this->conexion->prepare("UPDATE consulta_diagnostico SET es_principal = 0 WHERE id_consulta = :id")
                    ->execute([':id' => $d['id_consulta']]);
            }
            $this->conexion->prepare("
                INSERT INTO consulta_diagnostico (id_consulta, id_diagnostico, tipo, es_principal, observacion)
                VALUES (:id_consulta, :id_diagnostico, :tipo, :es_principal, :observacion)
                ON DUPLICATE KEY UPDATE tipo = VALUES(tipo), es_principal = VALUES(es_principal),
                                        observacion = VALUES(observacion)
            ")->execute($d);
            $this->conexion->commit();
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    public function quitarDiagnostico(int $idConsulta, int $idDiagnostico): bool
    {
        $sql = "DELETE FROM consulta_diagnostico WHERE id_consulta = :c AND id_diagnostico = :d";
        return $this->conexion->prepare($sql)->execute([':c' => $idConsulta, ':d' => $idDiagnostico]);
    }
}
