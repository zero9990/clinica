<?php
// Catálogo de categorías de medicamentos
class CategoriaMedicamento
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado paginado: ['filas', 'paginacion']
    public function listar(): array
    {
        return Paginador::consulta($this->conexion, "SELECT * FROM categorias_medicamentos ORDER BY nombre");
    }

    public function listarActivas(): array
    {
        return $this->conexion->query("SELECT id_categoria, nombre FROM categorias_medicamentos WHERE estado = 1 ORDER BY nombre")->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM categorias_medicamentos WHERE id_categoria = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "INSERT INTO categorias_medicamentos (nombre, descripcion, estado) VALUES (:nombre, :descripcion, :estado)";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "UPDATE categorias_medicamentos SET nombre = :nombre, descripcion = :descripcion, estado = :estado WHERE id_categoria = :id";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE categorias_medicamentos SET estado = :estado WHERE id_categoria = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
