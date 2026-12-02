<?php
// Gestiona los pacientes
class Paciente
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Lista todos los pacientes con su tipo de documento (paginado: ['filas', 'paginacion'])
    public function listar(): array
    {
        $sql = "
            SELECT p.id_paciente, td.abreviatura AS tipo_documento, p.numero_documento,
                   p.nombres, p.apellido_paterno, p.apellido_materno,
                   p.telefono, p.email, p.estado
            FROM pacientes AS p
            INNER JOIN tipo_documento AS td ON p.id_tipo_documento = td.id_tipo_documento
            ORDER BY p.id_paciente DESC
        ";
        return Paginador::consulta($this->conexion, $sql);
    }

    // Busca por documento, nombres o apellidos (paginado)
    public function buscar(string $busqueda): array
    {
        $sql = "
            SELECT p.id_paciente, td.abreviatura AS tipo_documento, p.numero_documento,
                   p.nombres, p.apellido_paterno, p.apellido_materno,
                   p.telefono, p.email, p.estado
            FROM pacientes AS p
            INNER JOIN tipo_documento AS td ON p.id_tipo_documento = td.id_tipo_documento
            WHERE p.numero_documento LIKE :b1
               OR p.nombres LIKE :b2
               OR p.apellido_paterno LIKE :b3
               OR p.apellido_materno LIKE :b4
            ORDER BY p.id_paciente DESC
        ";
        $p = '%' . $busqueda . '%';
        return Paginador::consulta($this->conexion, $sql, [':b1' => $p, ':b2' => $p, ':b3' => $p, ':b4' => $p]);
    }

    // Busca un paciente por ID
    public function buscarPorId(int $idPaciente): ?array
    {
        $sql = "SELECT * FROM pacientes WHERE id_paciente = :id LIMIT 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idPaciente]);
        return $stmt->fetch() ?: null;
    }

    // Crea un paciente
    public function crear(array $d): int
    {
        $sql = "
            INSERT INTO pacientes
                (id_tipo_documento, numero_documento, nombres, apellido_paterno,
                 apellido_materno, fecha_nacimiento, sexo, telefono, email,
                 direccion, estado)
            VALUES
                (:id_tipo_documento, :numero_documento, :nombres, :apellido_paterno,
                 :apellido_materno, :fecha_nacimiento, :sexo, :telefono, :email,
                 :direccion, :estado)
        ";
        $this->conexion->prepare($sql)->execute($d);
        return (int) $this->conexion->lastInsertId();   // id del registro creado
    }

    // Actualiza un paciente
    public function actualizar(int $idPaciente, array $d): bool
    {
        $sql = "
            UPDATE pacientes SET
                id_tipo_documento = :id_tipo_documento,
                numero_documento = :numero_documento,
                nombres = :nombres,
                apellido_paterno = :apellido_paterno,
                apellido_materno = :apellido_materno,
                fecha_nacimiento = :fecha_nacimiento,
                sexo = :sexo,
                telefono = :telefono,
                email = :email,
                direccion = :direccion,
                estado = :estado
            WHERE id_paciente = :id_paciente
        ";
        $d['id_paciente'] = $idPaciente;
        return $this->conexion->prepare($sql)->execute($d);
    }

    // Activa o desactiva un paciente
    public function cambiarEstado(int $idPaciente, int $estado): bool
    {
        $sql = "UPDATE pacientes SET estado = :estado WHERE id_paciente = :id";
        return $this->conexion->prepare($sql)->execute([
            ':estado' => $estado,
            ':id'     => $idPaciente
        ]);
    }

    // Tipos de documento para el select del formulario
    public function listarTiposDocumento(): array
    {
        $sql = "SELECT id_tipo_documento, nombre, abreviatura FROM tipo_documento WHERE estado = 1";
        return $this->conexion->query($sql)->fetchAll();
    }
}