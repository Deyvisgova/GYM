<?php

class Cliente
{
    private PDO $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function buscarPorDocumento(string $tipo, string $documento): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT id AS cliente_id, tipo_documento AS tipo, numero_documento AS documento,
                    nombre_razon_social AS nombre, COALESCE(direccion, "") AS direccion
             FROM clientes
             WHERE tipo_documento = :tipo AND numero_documento = :documento
             LIMIT 1'
        );
        $stmt->execute(['tipo' => $tipo, 'documento' => $documento]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        return $cliente ?: null;
    }

    public function obtenerTodos(): array
    {
        $stmt = $this->conn->query(
            'SELECT c.*,
                    GROUP_CONCAT(DISTINCT s.nombre ORDER BY s.nombre SEPARATOR ", ") AS socios_vinculados
             FROM clientes c
             LEFT JOIN socio_clientes sc ON sc.cliente_id = c.id
             LEFT JOIN socios s ON s.id = sc.socio_id
             GROUP BY c.id
             ORDER BY c.updated_at DESC, c.id DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->conn->prepare('SELECT * FROM clientes WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        return $cliente ?: null;
    }

    public function actualizar(int $id, array $datos): bool
    {
        $stmt = $this->conn->prepare(
            'UPDATE clientes SET
                tipo_documento = :tipo,
                numero_documento = :documento,
                nombre_razon_social = :nombre,
                direccion = :direccion,
                email = :email,
                telefono = :telefono,
                estado = :estado,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );

        return $stmt->execute([
            'id' => $id,
            'tipo' => $datos['tipo'],
            'documento' => $datos['documento'],
            'nombre' => trim($datos['nombre']),
            'direccion' => trim($datos['direccion'] ?? '') ?: null,
            'email' => trim($datos['email'] ?? '') ?: null,
            'telefono' => trim($datos['telefono'] ?? '') ?: null,
            'estado' => $datos['estado'] ?? 'activo',
        ]);
    }

    public function cambiarEstado(int $id, string $estado): bool
    {
        $stmt = $this->conn->prepare('UPDATE clientes SET estado = :estado WHERE id = :id');
        return $stmt->execute(['id' => $id, 'estado' => $estado]);
    }

    public function guardar(array $datos): int
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO clientes
                (tipo_documento, numero_documento, nombre_razon_social, direccion, email, telefono, origen)
             VALUES
                (:tipo, :documento, :nombre, :direccion, :email, :telefono, :origen)
             ON DUPLICATE KEY UPDATE
                nombre_razon_social = VALUES(nombre_razon_social),
                direccion = COALESCE(NULLIF(VALUES(direccion), ""), direccion),
                email = COALESCE(NULLIF(VALUES(email), ""), email),
                telefono = COALESCE(NULLIF(VALUES(telefono), ""), telefono),
                updated_at = CURRENT_TIMESTAMP,
                id = LAST_INSERT_ID(id)'
        );
        $stmt->execute([
            'tipo' => $datos['tipo'],
            'documento' => $datos['documento'],
            'nombre' => trim($datos['nombre']),
            'direccion' => trim($datos['direccion'] ?? '') ?: null,
            'email' => trim($datos['email'] ?? '') ?: null,
            'telefono' => trim($datos['telefono'] ?? '') ?: null,
            'origen' => $datos['origen'] ?? 'manual',
        ]);

        return (int) $this->conn->lastInsertId();
    }

    public function buscarSocioPorDni(string $dni): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT id, nombre, dni, email, telefono
             FROM socios WHERE dni = :dni LIMIT 1'
        );
        $stmt->execute(['dni' => $dni]);
        $socio = $stmt->fetch(PDO::FETCH_ASSOC);

        return $socio ?: null;
    }

    public function vincularSocio(int $socioId, int $clienteId, bool $principal = false): void
    {
        if ($principal) {
            $stmt = $this->conn->prepare('UPDATE socio_clientes SET es_principal = 0 WHERE socio_id = :socio_id');
            $stmt->execute(['socio_id' => $socioId]);
        }

        $stmt = $this->conn->prepare(
            'INSERT INTO socio_clientes (socio_id, cliente_id, es_principal)
             VALUES (:socio_id, :cliente_id, :es_principal)
             ON DUPLICATE KEY UPDATE es_principal = VALUES(es_principal)'
        );
        $stmt->execute([
            'socio_id' => $socioId,
            'cliente_id' => $clienteId,
            'es_principal' => $principal ? 1 : 0,
        ]);
    }

    public function sincronizarSocio(int $socioId): ?int
    {
        $stmt = $this->conn->prepare('SELECT id, nombre, dni, email, telefono FROM socios WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $socioId]);
        $socio = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$socio || !preg_match('/^\d{8}$/', (string) $socio['dni'])) {
            return null;
        }

        $clienteId = $this->guardar([
            'tipo' => 'dni',
            'documento' => $socio['dni'],
            'nombre' => $socio['nombre'],
            'email' => $socio['email'] ?? '',
            'telefono' => $socio['telefono'] ?? '',
            'origen' => 'socio',
        ]);
        $this->vincularSocio((int) $socio['id'], $clienteId, true);

        return $clienteId;
    }
}
