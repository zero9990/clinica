<?php
// Lotes de medicamentos: stock, vencimiento y estado
class Lote
{
    // Días de anticipación para avisar que un lote vence
    public const DIAS_ALERTA = 60;

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Recalcula el estado de todos los lotes (los BLOQUEADOS no se tocan)
    public function actualizarEstados(): void
    {
        $this->conexion->exec("
            UPDATE lotes_medicamentos SET estado = CASE
                WHEN fecha_vencimiento < CURDATE() THEN 'VENCIDO'
                WHEN stock_actual = 0 THEN 'AGOTADO'
                ELSE 'DISPONIBLE'
            END
            WHERE estado <> 'BLOQUEADO'
        ");
    }

    // Lista de lotes, con filtro opcional por medicamento (paginado: ['filas', 'paginacion'])
    public function listar(int $idMedicamento = 0): array
    {
        $sql = "
            SELECT l.*, m.nombre_comercial, m.concentracion, p.razon_social AS proveedor,
                   DATEDIFF(l.fecha_vencimiento, CURDATE()) AS dias_restantes
            FROM lotes_medicamentos AS l
            INNER JOIN medicamentos AS m ON l.id_medicamento = m.id_medicamento
            INNER JOIN proveedores AS p ON l.id_proveedor = p.id_proveedor
            WHERE (:med = 0 OR l.id_medicamento = :med2)
            ORDER BY l.fecha_vencimiento
        ";
        return Paginador::consulta($this->conexion, $sql, [':med' => $idMedicamento, ':med2' => $idMedicamento]);
    }

    // Lotes con stock que vencen dentro de los días de alerta (o ya vencieron)
    public function porVencer(): array
    {
        $sql = "
            SELECT l.id_lote, l.numero_lote, l.fecha_vencimiento, l.stock_actual, m.nombre_comercial,
                   DATEDIFF(l.fecha_vencimiento, CURDATE()) AS dias_restantes
            FROM lotes_medicamentos AS l
            INNER JOIN medicamentos AS m ON l.id_medicamento = m.id_medicamento
            WHERE l.stock_actual > 0 AND l.estado <> 'BLOQUEADO'
              AND l.fecha_vencimiento <= DATE_ADD(CURDATE(), INTERVAL :dias DAY)
            ORDER BY l.fecha_vencimiento
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':dias' => self::DIAS_ALERTA]);
        return $stmt->fetchAll();
    }

    // Lotes que se pueden dispensar, el más próximo a vencer primero
    public function listarDispensables(): array
    {
        $sql = "
            SELECT id_lote, id_medicamento, numero_lote, fecha_vencimiento, stock_actual
            FROM lotes_medicamentos
            WHERE estado = 'DISPONIBLE' AND stock_actual > 0 AND fecha_vencimiento >= CURDATE()
            ORDER BY fecha_vencimiento, id_lote
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conexion->prepare("SELECT * FROM lotes_medicamentos WHERE id_lote = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // Al crear, el stock actual es la cantidad inicial
    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO lotes_medicamentos
                (id_medicamento, id_proveedor, numero_lote, fecha_ingreso, fecha_vencimiento,
                 cantidad_inicial, stock_actual, precio_compra)
            VALUES
                (:id_medicamento, :id_proveedor, :numero_lote, :fecha_ingreso, :fecha_vencimiento,
                 :cantidad_inicial, :cantidad_inicial2, :precio_compra)
        ";
        $d['cantidad_inicial2'] = $d['cantidad_inicial'];
        $this->conexion->prepare($sql)->execute($d);
        $id = (int) $this->conexion->lastInsertId();   // se toma antes de actualizar estados
        $this->actualizarEstados();
        return $id;
    }

    // La cantidad inicial no se edita; el stock sí (ajuste de inventario)
    public function actualizar(int $id, array $d): bool
    {
        $sql = "
            UPDATE lotes_medicamentos SET
                id_proveedor = :id_proveedor, numero_lote = :numero_lote, fecha_ingreso = :fecha_ingreso,
                fecha_vencimiento = :fecha_vencimiento, stock_actual = :stock_actual, precio_compra = :precio_compra
            WHERE id_lote = :id
        ";
        $d['id'] = $id;
        $ok = $this->conexion->prepare($sql)->execute($d);
        $this->actualizarEstados();
        return $ok;
    }

    // Bloquea un lote (retirado, en cuarentena) o lo libera recalculando su estado
    public function bloquear(int $id, bool $bloquear): void
    {
        $estado = $bloquear ? 'BLOQUEADO' : 'DISPONIBLE';
        $this->conexion->prepare("UPDATE lotes_medicamentos SET estado = :e WHERE id_lote = :id")
            ->execute([':e' => $estado, ':id' => $id]);
        $this->actualizarEstados();
    }
}
