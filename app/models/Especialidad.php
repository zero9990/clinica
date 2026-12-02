<?php
class Especialidad
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    public function listar(): array
    {
        $sql = "SELECT id_especialidad, nombre, descripcion, estado FROM especialidades ORDER BY nombre";
        return $this->conexion->query($sql)->fetchAll();
    }

    // Solo las activas (para selects)
    public function listarActivas(): array
    {
        $sql = "SELECT id_especialidad, nombre FROM especialidades WHERE estado = 1 ORDER BY nombre";
        return $this->conexion->query($sql)->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM especialidades WHERE id_especialidad = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "INSERT INTO especialidades (nombre, descripcion, estado) VALUES (:nombre, :descripcion, :estado)";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE especialidades
            SET nombre = :nombre, descripcion = :descripcion, estado = :estado
            WHERE id_especialidad = :id
        ";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE especialidades SET estado = :estado WHERE id_especialidad = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}