<?php
// Catálogo de métodos de pago
class MetodoPago
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado paginado: ['filas', 'paginacion']
    public function listar(): array
    {
        return Paginador::consulta($this->conexion, "SELECT * FROM metodos_pago ORDER BY nombre");
    }

    public function listarActivos(): array
    {
        return $this->conexion->query("SELECT * FROM metodos_pago WHERE estado = 1 ORDER BY nombre")->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM metodos_pago WHERE id_metodo_pago = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "INSERT INTO metodos_pago (nombre, requiere_referencia, estado) VALUES (:nombre, :requiere_referencia, :estado)";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "UPDATE metodos_pago SET nombre = :nombre, requiere_referencia = :requiere_referencia, estado = :estado WHERE id_metodo_pago = :id";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE metodos_pago SET estado = :estado WHERE id_metodo_pago = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
