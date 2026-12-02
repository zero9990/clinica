<?php
class Configuracion
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Datos de la clínica
    public function obtener(): array
    {
        return $this->conexion->query("SELECT * FROM configuracion WHERE id_config = 1")->fetch() ?: [];
    }

    // Todos los módulos ordenados
    public function listarModulos(): array
    {
        return $this->conexion->query("SELECT * FROM modulos ORDER BY orden")->fetchAll();
    }

    // Actualiza los datos de la clínica (el logo solo si viene uno nuevo)
    public function actualizar(array $d): bool
    {
        $campoLogo = '';
        $params = [
            ':nombre'    => $d['nombre_clinica'],
            ':ruc'       => $d['ruc'],
            ':direccion' => $d['direccion'],
            ':telefono'  => $d['telefono'],
            ':email'     => $d['email'],
            ':color'     => $d['color_primario'],
            ':moneda'    => $d['moneda'],
            ':igv'       => $d['igv_porcentaje'],
            ':incluye'   => $d['precios_incluyen_igv'],
            ':sfactura'  => $d['serie_factura'],
            ':sboleta'   => $d['serie_boleta']
        ];

        if (!empty($d['logo'])) {
            $campoLogo = ', logo = :logo';
            $params[':logo'] = $d['logo'];
        }

        $sql = "
            UPDATE configuracion SET
                nombre_clinica = :nombre, ruc = :ruc, direccion = :direccion,
                telefono = :telefono, email = :email, color_primario = :color,
                moneda = :moneda, igv_porcentaje = :igv, precios_incluyen_igv = :incluye,
                serie_factura = :sfactura, serie_boleta = :sboleta
                $campoLogo
            WHERE id_config = 1
        ";
        return $this->conexion->prepare($sql)->execute($params);
    }

    // Activa solo los módulos recibidos (los de núcleo no se tocan)
    public function actualizarModulos(array $codigosActivos): void
    {
        $this->conexion->beginTransaction();
        try {
            $this->conexion->exec("UPDATE modulos SET estado = 0 WHERE es_nucleo = 0");
            $stmt = $this->conexion->prepare("UPDATE modulos SET estado = 1 WHERE codigo = :c AND es_nucleo = 0");
            foreach ($codigosActivos as $codigo) {
                $stmt->execute([':c' => $codigo]);
            }
            $this->conexion->commit();
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }
}