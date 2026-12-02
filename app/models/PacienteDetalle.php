<?php
// Seguros y contactos de emergencia de un paciente
class PacienteDetalle
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Datos básicos del paciente para la ficha
    public function obtenerPaciente(int $id): ?array
    {
        $sql = "
            SELECT p.*, td.abreviatura AS tipo_documento
            FROM pacientes AS p
            INNER JOIN tipo_documento AS td ON p.id_tipo_documento = td.id_tipo_documento
            WHERE p.id_paciente = :id
            LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // ----- Seguros -----

    public function listarSeguros(int $idPaciente): array
    {
        $sql = "
            SELECT ps.id_paciente_seguro, s.nombre, s.tipo, s.cobertura_porcentaje,
                   ps.numero_poliza, ps.titular, ps.fecha_inicio, ps.fecha_fin
            FROM paciente_seguros AS ps
            INNER JOIN seguros_salud AS s ON ps.id_seguro = s.id_seguro
            WHERE ps.id_paciente = :id AND ps.estado = 1
            ORDER BY ps.fecha_inicio DESC
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idPaciente]);
        return $stmt->fetchAll();
    }

    public function agregarSeguro(array $d): int
    {
        $sql = "
            INSERT INTO paciente_seguros (id_paciente, id_seguro, numero_poliza, titular, fecha_inicio, fecha_fin)
            VALUES (:id_paciente, :id_seguro, :numero_poliza, :titular, :fecha_inicio, :fecha_fin)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    // No se borra (las citas pueden usarlo): se desactiva
    public function quitarSeguro(int $idPacienteSeguro, int $idPaciente): bool
    {
        $sql = "UPDATE paciente_seguros SET estado = 0 WHERE id_paciente_seguro = :id AND id_paciente = :p";
        return $this->conexion->prepare($sql)->execute([':id' => $idPacienteSeguro, ':p' => $idPaciente]);
    }

    // ----- Contactos de emergencia -----

    public function listarContactos(int $idPaciente): array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM contactos_emergencia_paciente WHERE id_paciente = :id");
        $stmt->execute([':id' => $idPaciente]);
        return $stmt->fetchAll();
    }

    public function agregarContacto(array $d): int
    {
        $sql = "
            INSERT INTO contactos_emergencia_paciente (id_paciente, nombre_completo, parentesco, telefono)
            VALUES (:id_paciente, :nombre_completo, :parentesco, :telefono)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function quitarContacto(int $idContacto, int $idPaciente): bool
    {
        $sql = "DELETE FROM contactos_emergencia_paciente WHERE id_contacto = :id AND id_paciente = :p";
        return $this->conexion->prepare($sql)->execute([':id' => $idContacto, ':p' => $idPaciente]);
    }
}