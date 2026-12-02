<?php
// Un doctor = fila en empleados + fila en medicos + su especialidad principal
class Medico
{
    private PDO $conexion;

    // Subconsulta: especialidad principal del doctor
    private string $espPrincipal = "
        (SELECT es.nombre FROM medico_especialidades me
         INNER JOIN especialidades es ON es.id_especialidad = me.id_especialidad
         WHERE me.id_medico = m.id_medico AND me.es_principal = 1 LIMIT 1)
    ";

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Listado paginado: ['filas', 'paginacion']
    public function listar(): array
    {
        $sql = "
            SELECT m.id_medico, e.dni, e.nombres, e.apellido_paterno, e.apellido_materno,
                   e.telefono, e.email, m.cmp, m.estado,
                   {$this->espPrincipal} AS especialidad
            FROM medicos AS m
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            ORDER BY m.id_medico DESC
        ";
        return Paginador::consulta($this->conexion, $sql);
    }

    // Búsqueda paginada: ['filas', 'paginacion']
    public function buscar(string $busqueda): array
    {
        $sql = "
            SELECT m.id_medico, e.dni, e.nombres, e.apellido_paterno, e.apellido_materno,
                   e.telefono, e.email, m.cmp, m.estado,
                   {$this->espPrincipal} AS especialidad
            FROM medicos AS m
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            WHERE e.dni LIKE :b1 OR e.nombres LIKE :b2
               OR e.apellido_paterno LIKE :b3 OR m.cmp LIKE :b4
            ORDER BY m.id_medico DESC
        ";
        $p = '%' . $busqueda . '%';
        return Paginador::consulta($this->conexion, $sql, [':b1' => $p, ':b2' => $p, ':b3' => $p, ':b4' => $p]);
    }

    public function buscarPorId(int $id): ?array
    {
        $sql = "
            SELECT m.id_medico, e.dni, e.nombres, e.apellido_paterno, e.apellido_materno,
                   e.telefono, e.email, m.cmp, m.estado,
                   (SELECT me.id_especialidad FROM medico_especialidades me
                    WHERE me.id_medico = m.id_medico AND me.es_principal = 1 LIMIT 1) AS id_especialidad
            FROM medicos AS m
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            WHERE m.id_medico = :id
            LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // Doctores activos para el select de citas
    public function listarActivos(): array
    {
        $sql = "
            SELECT m.id_medico,
                   CONCAT(e.apellido_paterno, ' ', e.nombres) AS nombre_completo,
                   {$this->espPrincipal} AS especialidad
            FROM medicos AS m
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            WHERE m.estado = 1
            ORDER BY e.apellido_paterno
        ";
        return $this->conexion->query($sql)->fetchAll();
    }

    // Crea empleado, médico y especialidad en una transacción; devuelve el id del médico
    public function crear(array $d): int
    {
        $this->conexion->beginTransaction();
        try {
            $sql = "
                INSERT INTO empleados
                    (dni, nombres, apellido_paterno, apellido_materno, telefono, email, cargo, fecha_ingreso, estado)
                VALUES
                    (:dni, :nombres, :ap, :am, :telefono, :email, 'Médico', CURDATE(), :estado)
            ";
            $this->conexion->prepare($sql)->execute($this->datosEmpleado($d));
            $idEmpleado = (int) $this->conexion->lastInsertId();

            $this->conexion->prepare("INSERT INTO medicos (id_empleado, cmp, estado) VALUES (:e, :cmp, :estado)")
                ->execute([':e' => $idEmpleado, ':cmp' => $d['cmp'], ':estado' => $d['estado']]);
            $idMedico = (int) $this->conexion->lastInsertId();

            $this->asignarEspecialidad($idMedico, (int) $d['id_especialidad']);
            $this->conexion->commit();
            return $idMedico;
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    public function actualizar(int $idMedico, array $d): void
    {
        $this->conexion->beginTransaction();
        try {
            $stmt = $this->conexion->prepare("SELECT id_empleado FROM medicos WHERE id_medico = :id");
            $stmt->execute([':id' => $idMedico]);
            $idEmpleado = (int) $stmt->fetchColumn();

            $sql = "
                UPDATE empleados SET
                    dni = :dni, nombres = :nombres, apellido_paterno = :ap,
                    apellido_materno = :am, telefono = :telefono, email = :email, estado = :estado
                WHERE id_empleado = :id_empleado
            ";
            $params = $this->datosEmpleado($d);
            $params[':id_empleado'] = $idEmpleado;
            $this->conexion->prepare($sql)->execute($params);

            $this->conexion->prepare("UPDATE medicos SET cmp = :cmp, estado = :estado WHERE id_medico = :id")
                ->execute([':cmp' => $d['cmp'], ':estado' => $d['estado'], ':id' => $idMedico]);

            $this->conexion->prepare("DELETE FROM medico_especialidades WHERE id_medico = :id")
                ->execute([':id' => $idMedico]);
            $this->asignarEspecialidad($idMedico, (int) $d['id_especialidad']);

            $this->conexion->commit();
        } catch (PDOException $e) {
            $this->conexion->rollBack();
            throw $e;
        }
    }

    // Activa o desactiva al doctor (y a su empleado)
    public function cambiarEstado(int $idMedico, int $estado): bool
    {
        $sql = "
            UPDATE medicos AS m
            INNER JOIN empleados AS e ON m.id_empleado = e.id_empleado
            SET m.estado = :s1, e.estado = :s2
            WHERE m.id_medico = :id
        ";
        return $this->conexion->prepare($sql)->execute([':s1' => $estado, ':s2' => $estado, ':id' => $idMedico]);
    }

    // Datos comunes de la tabla empleados
    private function datosEmpleado(array $d): array
    {
        return [
            ':dni'      => $d['dni'],
            ':nombres'  => $d['nombres'],
            ':ap'       => $d['apellido_paterno'],
            ':am'       => $d['apellido_materno'],
            ':telefono' => $d['telefono'],
            ':email'    => $d['email'],
            ':estado'   => $d['estado']
        ];
    }

    private function asignarEspecialidad(int $idMedico, int $idEspecialidad): void
    {
        $sql = "INSERT INTO medico_especialidades (id_medico, id_especialidad, es_principal) VALUES (:m, :e, 1)";
        $this->conexion->prepare($sql)->execute([':m' => $idMedico, ':e' => $idEspecialidad]);
    }
}