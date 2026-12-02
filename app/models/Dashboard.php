<?php
// Indicadores del panel de inicio
class Dashboard
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Totales para las tarjetas del panel
    public function totales(): array
    {
        return [
            'pacientes' => (int) $this->conexion->query("SELECT COUNT(*) FROM pacientes WHERE estado = 1")->fetchColumn(),
            'medicos'   => (int) $this->conexion->query("SELECT COUNT(*) FROM medicos WHERE estado = 1")->fetchColumn(),
            'citas_hoy' => (int) $this->conexion->query("SELECT COUNT(*) FROM citas WHERE fecha_cita = CURDATE()")->fetchColumn(),
        ];
    }

    // Primeras citas del día (para la tabla del panel)
    public function citasDeHoy(int $limite = 8): array
    {
        $sql = "
            SELECT c.hora_inicio,
                   CONCAT(p.apellido_paterno, ' ', p.nombres) AS paciente,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS medico,
                   ec.nombre AS estado, ec.color
            FROM citas AS c
            INNER JOIN pacientes AS p ON c.id_paciente = p.id_paciente
            INNER JOIN medicos AS m ON c.id_medico = m.id_medico
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            INNER JOIN estados_cita AS ec ON c.id_estado_cita = ec.id_estado_cita
            WHERE c.fecha_cita = CURDATE()
            ORDER BY c.hora_inicio
            LIMIT " . (int) $limite;
        return $this->conexion->query($sql)->fetchAll();
    }
}
