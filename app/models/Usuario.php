<?php
// Operaciones de la tabla usuarios
class Usuario
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    // Busca un usuario por username (para el login)
    public function buscarPorUsuario(string $usuario): ?array
    {
        $sql = "
            SELECT u.id_usuario, u.id_rol, u.username AS usuario,
                   u.password_hash AS password, u.nombres, u.apellidos,
                   u.email, u.telefono, u.estado AS activo, r.nombre AS rol,
                   (u.bloqueado_hasta IS NOT NULL AND u.bloqueado_hasta > NOW()) AS bloqueado,
                   CEIL(TIMESTAMPDIFF(SECOND, NOW(), u.bloqueado_hasta) / 60) AS minutos_bloqueo
            FROM usuarios AS u
            INNER JOIN roles AS r ON u.id_rol = r.id_rol
            WHERE u.username = :usuario
            LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':usuario' => $usuario]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Suma un intento fallido. Al llegar al máximo, bloquea por los minutos indicados
     * y reinicia el contador (para que tras el bloqueo tenga de nuevo todos sus intentos).
     * Devuelve true si este intento provocó el bloqueo.
     */
    public function registrarIntentoFallido(int $idUsuario, int $maxIntentos, int $minutosBloqueo): bool
    {
        // MySQL asigna el SET de izquierda a derecha: bloqueado_hasta se calcula con el contador anterior
        $sql = "
            UPDATE usuarios SET
                bloqueado_hasta = IF(intentos_fallidos + 1 >= :max1, DATE_ADD(NOW(), INTERVAL :min MINUTE), bloqueado_hasta),
                intentos_fallidos = IF(intentos_fallidos + 1 >= :max2, 0, intentos_fallidos + 1)
            WHERE id_usuario = :id
        ";
        $this->conexion->prepare($sql)->execute([
            ':max1' => $maxIntentos, ':max2' => $maxIntentos, ':min' => $minutosBloqueo, ':id' => $idUsuario
        ]);

        $stmt = $this->conexion->prepare("SELECT bloqueado_hasta > NOW() FROM usuarios WHERE id_usuario = :id");
        $stmt->execute([':id' => $idUsuario]);
        return (bool) $stmt->fetchColumn();
    }

    // Login correcto o desbloqueo: contador a cero y sin bloqueo
    public function reiniciarIntentos(int $idUsuario): bool
    {
        $sql = "UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = :id";
        return $this->conexion->prepare($sql)->execute([':id' => $idUsuario]);
    }

    // Hash de la contraseña actual (para Mi perfil)
    public function obtenerHash(int $idUsuario): ?string
    {
        $stmt = $this->conexion->prepare("SELECT password_hash FROM usuarios WHERE id_usuario = :id LIMIT 1");
        $stmt->execute([':id' => $idUsuario]);
        $hash = $stmt->fetchColumn();
        return $hash === false ? null : $hash;
    }

    public function cambiarPassword(int $idUsuario, string $nueva): bool
    {
        $sql = "UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id";
        return $this->conexion->prepare($sql)->execute([
            ':hash' => password_hash($nueva, PASSWORD_DEFAULT),
            ':id'   => $idUsuario
        ]);
    }

    // Guarda la fecha del último acceso
    public function actualizarUltimoAcceso(int $idUsuario): bool
    {
        $sql = "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = :id";
        return $this->conexion->prepare($sql)->execute([':id' => $idUsuario]);
    }

    // Lista todos los usuarios con su rol (paginado: ['filas', 'paginacion'])
    public function listar(): array
    {
        $sql = "
            SELECT u.id_usuario, u.username AS usuario, u.nombres, u.apellidos,
                   u.email, u.telefono, u.estado AS activo, u.ultimo_acceso,
                   r.nombre AS rol, (u.bloqueado_hasta > NOW()) AS bloqueado
            FROM usuarios AS u
            INNER JOIN roles AS r ON u.id_rol = r.id_rol
            ORDER BY u.id_usuario DESC
        ";
        return Paginador::consulta($this->conexion, $sql);
    }

    // Busca un usuario por ID
    public function buscarPorId(int $idUsuario): ?array
    {
        $sql = "
            SELECT id_usuario, id_rol, username AS usuario, nombres, apellidos,
                   email, telefono, estado AS activo
            FROM usuarios
            WHERE id_usuario = :id
            LIMIT 1
        ";
        $stmt = $this->conexion->prepare($sql);
        $stmt->execute([':id' => $idUsuario]);
        return $stmt->fetch() ?: null;
    }

    // Crea un usuario (la contraseña se guarda con hash)
    public function crear(array $datos): int
    {
        $sql = "
            INSERT INTO usuarios
                (id_rol, username, password_hash, nombres, apellidos, email, telefono, estado)
            VALUES
                (:id_rol, :usuario, :password, :nombres, :apellidos, :email, :telefono, :activo)
        ";
        $this->conexion->prepare($sql)->execute([
            ':id_rol'    => $datos['id_rol'],
            ':usuario'   => $datos['usuario'],
            ':password'  => password_hash($datos['password'], PASSWORD_DEFAULT),
            ':nombres'   => $datos['nombres'],
            ':apellidos' => $datos['apellidos'],
            ':email'     => $datos['email'],
            ':telefono'  => $datos['telefono'],
            ':activo'    => $datos['activo']
        ]);
        return (int) $this->conexion->lastInsertId();   // id del usuario creado
    }

    
    // Actualiza un usuario (la contraseña solo si se envía una nueva)
    public function actualizar(int $idUsuario, array $datos): bool
    {
        $params = [
            ':id_rol'    => $datos['id_rol'],
            ':usuario'   => $datos['usuario'],
            ':nombres'   => $datos['nombres'],
            ':apellidos' => $datos['apellidos'],
            ':email'     => $datos['email'],
            ':telefono'  => $datos['telefono'],
            ':activo'    => $datos['activo'],
            ':id'        => $idUsuario
        ];

        $campoPassword = '';
        if (!empty($datos['password'])) {
            $campoPassword = 'password_hash = :password,';
            $params[':password'] = password_hash($datos['password'], PASSWORD_DEFAULT);
        }

        $sql = "
            UPDATE usuarios SET
                id_rol = :id_rol,
                username = :usuario,
                $campoPassword
                nombres = :nombres,
                apellidos = :apellidos,
                email = :email,
                telefono = :telefono,
                estado = :activo,
                intentos_fallidos = 0,
                bloqueado_hasta = NULL
            WHERE id_usuario = :id
        ";
        return $this->conexion->prepare($sql)->execute($params);
    }

    // Activa o desactiva un usuario
    public function cambiarEstado(int $idUsuario, int $activo): bool
    {
        $sql = "UPDATE usuarios SET estado = :activo WHERE id_usuario = :id";
        return $this->conexion->prepare($sql)->execute([
            ':activo' => $activo,
            ':id'     => $idUsuario
        ]);
    }

    // Roles activos para el formulario
    public function listarRoles(): array
    {
        $sql = "SELECT id_rol, nombre, descripcion FROM roles WHERE estado = 1 ORDER BY nombre";
        return $this->conexion->query($sql)->fetchAll();
    }

    // Busca por nombres, apellidos o username (paginado: ['filas', 'paginacion'])
    public function buscar(string $busqueda): array
    {
        $sql = "
            SELECT u.id_usuario, u.username AS usuario, u.nombres, u.apellidos,
                   u.email, u.telefono, u.estado AS activo, u.ultimo_acceso,
                   r.nombre AS rol, (u.bloqueado_hasta > NOW()) AS bloqueado
            FROM usuarios AS u
            INNER JOIN roles AS r ON u.id_rol = r.id_rol
            WHERE u.nombres LIKE :b1 OR u.apellidos LIKE :b2 OR u.username LIKE :b3
            ORDER BY u.id_usuario DESC
        ";
        $p = '%' . $busqueda . '%';
        return Paginador::consulta($this->conexion, $sql, [':b1' => $p, ':b2' => $p, ':b3' => $p]);
    }
}