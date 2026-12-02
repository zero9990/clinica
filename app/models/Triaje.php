<?php
// Signos vitales tomados al paciente antes de la consulta (uno por cita)
class Triaje
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Citas del día en espera o que ya tienen triaje (paginado: ['filas', 'paginacion'])
    public function listarPorFecha(string $fecha): array
    {
        $sql = "
            SELECT c.id_cita, c.hora_inicio, ec.nombre AS estado, ec.color,
                   p.numero_documento,
                   CONCAT(p.apellido_paterno, ' ', p.apellido_materno, ', ', p.nombres) AS paciente,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico,
                   t.id_triaje, t.nivel_prioridad
            FROM citas AS c
            INNER JOIN pacientes AS p ON c.id_paciente = p.id_paciente
            INNER JOIN medicos AS m ON c.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            LEFT JOIN triaje AS t ON t.id_cita = c.id_cita
            WHERE c.fecha_cita = :fecha
              AND (ec.nombre = 'En espera' OR t.id_triaje IS NOT NULL)
            ORDER BY (t.id_triaje IS NOT NULL), c.hora_inicio
        ";
        return Paginador::consulta($this->conexion, $sql, [':fecha' => $fecha]);
    }

    // Datos de la cita y del paciente para la cabecera del formulario
    public function datosCita(int $idCita): ?array
    {
        $sql = "
            SELECT c.id_cita, c.fecha_cita, c.hora_inicio, c.motivo, ec.nombre AS estado,
                   p.numero_documento,
                   CONCAT(p.apellido_paterno, ' ', p.apellido_materno, ', ', p.nombres) AS paciente,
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
        $stmt = $this->conexion->prepare("SELECT * FROM triaje WHERE id_cita = :id LIMIT 1");
        $stmt->execute([':id' => $idCita]);
        return $stmt->fetch() ?: null;
    }

    // Empleado vinculado al usuario en sesión (0 si no tiene)
    public function idEmpleadoDeUsuario(int $idUsuario): int
    {
        $stmt = $this->conexion->prepare("SELECT id_empleado FROM empleados WHERE id_usuario = :id AND estado = 1 LIMIT 1");
        $stmt->execute([':id' => $idUsuario]);
        return (int) $stmt->fetchColumn();
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO triaje
                (id_cita, id_empleado, peso_kg, talla_cm, imc, temperatura_c,
                 presion_sistolica, presion_diastolica, frecuencia_cardiaca, frecuencia_respiratoria,
                 saturacion_o2, nivel_prioridad, observaciones)
            VALUES
                (:id_cita, :id_empleado, :peso_kg, :talla_cm, :imc, :temperatura_c,
                 :presion_sistolica, :presion_diastolica, :frecuencia_cardiaca, :frecuencia_respiratoria,
                 :saturacion_o2, :nivel_prioridad, :observaciones)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $idTriaje, array $d): bool
    {
        $sql = "
            UPDATE triaje SET
                id_empleado = :id_empleado, peso_kg = :peso_kg, talla_cm = :talla_cm, imc = :imc,
                temperatura_c = :temperatura_c, presion_sistolica = :presion_sistolica,
                presion_diastolica = :presion_diastolica, frecuencia_cardiaca = :frecuencia_cardiaca,
                frecuencia_respiratoria = :frecuencia_respiratoria, saturacion_o2 = :saturacion_o2,
                nivel_prioridad = :nivel_prioridad, observaciones = :observaciones
            WHERE id_triaje = :id_triaje AND id_cita = :id_cita
        ";
        $d['id_triaje'] = $idTriaje;
        return $this->conexion->prepare($sql)->execute($d);
    }
}
