<?php
// Catálogo de medicamentos con su stock total (suma de lotes utilizables)
class Medicamento
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Lista con stock disponible; filtro por código, nombre o principio activo (paginado)
    public function listar(string $busqueda = ''): array
    {
        $sql = "
            SELECT m.*, c.nombre AS categoria,
                   COALESCE(SUM(CASE WHEN l.estado = 'DISPONIBLE' AND l.fecha_vencimiento >= CURDATE()
                                     THEN l.stock_actual END), 0) AS stock
            FROM medicamentos AS m
            INNER JOIN categorias_medicamentos AS c ON m.id_categoria = c.id_categoria
            LEFT JOIN lotes_medicamentos AS l ON l.id_medicamento = m.id_medicamento
            WHERE 1 = 1
        ";
        $params = [];

        if ($busqueda !== '') {
            $sql .= " AND (m.codigo LIKE :b1 OR m.nombre_comercial LIKE :b2 OR m.principio_activo LIKE :b3)";
            $p = '%' . $busqueda . '%';
            $params = [':b1' => $p, ':b2' => $p, ':b3' => $p];
        }

        $sql .= " GROUP BY m.id_medicamento ORDER BY m.nombre_comercial";
        return Paginador::consulta($this->conexion, $sql, $params);
    }

    // Medicamentos activos con stock utilizable por debajo del mínimo (para la alerta, sin paginar)
    public function listarStockBajo(): array
    {
        $sql = "
            SELECT m.nombre_comercial, m.stock_minimo,
                   COALESCE(SUM(CASE WHEN l.estado = 'DISPONIBLE' AND l.fecha_vencimiento >= CURDATE()
                                     THEN l.stock_actual END), 0) AS stock
            FROM medicamentos AS m
            LEFT JOIN lotes_medicamentos AS l ON l.id_medicamento = m.id_medicamento
            WHERE m.estado = 1
            GROUP BY m.id_medicamento, m.nombre_comercial, m.stock_minimo
            HAVING stock < m.stock_minimo
            ORDER BY m.nombre_comercial
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    // Para los selects (lotes y dispensación)
    public function listarActivos(): array
    {
        $sql = "
            SELECT id_medicamento, codigo, nombre_comercial, concentracion, presentacion, precio_venta, requiere_receta
            FROM medicamentos WHERE estado = 1 ORDER BY nombre_comercial
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM medicamentos WHERE id_medicamento = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO medicamentos
                (id_categoria, codigo, nombre_comercial, principio_activo, concentracion, forma_farmaceutica,
                 presentacion, laboratorio, precio_venta, stock_minimo, requiere_receta, estado)
            VALUES
                (:id_categoria, :codigo, :nombre_comercial, :principio_activo, :concentracion, :forma_farmaceutica,
                 :presentacion, :laboratorio, :precio_venta, :stock_minimo, :requiere_receta, :estado)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE medicamentos SET
                id_categoria = :id_categoria, codigo = :codigo, nombre_comercial = :nombre_comercial,
                principio_activo = :principio_activo, concentracion = :concentracion,
                forma_farmaceutica = :forma_farmaceutica, presentacion = :presentacion,
                laboratorio = :laboratorio, precio_venta = :precio_venta, stock_minimo = :stock_minimo,
                requiere_receta = :requiere_receta, estado = :estado
            WHERE id_medicamento = :id
        ";
        $d['id'] = $id;
        return $this->conexion->prepare($sql)->execute($d);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $sql = "UPDATE medicamentos SET estado = :estado WHERE id_medicamento = :id";
        return $this->conexion->prepare($sql)->execute([':estado' => $estado, ':id' => $id]);
    }
}
