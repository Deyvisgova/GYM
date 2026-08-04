<?php

require_once __DIR__ . '/../config/Database.php';

class Auditoria
{
    private static bool $tablaLista = false;

    public static function registrar(
        string $accion,
        string $modulo,
        ?string $entidadTipo,
        $entidadId,
        string $descripcion,
        array $datos = []
    ): void {
        try {
            $db = (new Database())->getConnection();
            self::asegurarTabla($db);
            $datos = self::limpiarDatos($datos);
            $stmt = $db->prepare("INSERT INTO auditoria
                (usuario_id, usuario_nombre, accion, modulo, entidad_tipo, entidad_id, descripcion, datos_json, ip, user_agent)
                VALUES (:usuario_id, :usuario_nombre, :accion, :modulo, :entidad_tipo, :entidad_id, :descripcion, :datos_json, :ip, :user_agent)");
            $stmt->execute([
                'usuario_id' => !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
                'usuario_nombre' => mb_substr((string)($_SESSION['user_name'] ?? 'Sistema'), 0, 150),
                'accion' => mb_substr($accion, 0, 80),
                'modulo' => mb_substr($modulo, 0, 80),
                'entidad_tipo' => $entidadTipo ? mb_substr($entidadTipo, 0, 80) : null,
                'entidad_id' => $entidadId !== null ? (string)$entidadId : null,
                'descripcion' => mb_substr($descripcion, 0, 500),
                'datos_json' => $datos ? json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'ip' => mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? 'local'), 0, 45),
                'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'CLI'), 0, 255),
            ]);
        } catch (Throwable $e) {
            error_log('No se pudo registrar auditoría: ' . $e->getMessage());
        }
    }

    public static function listar(array $filtros = []): array
    {
        $db = (new Database())->getConnection();
        self::asegurarTabla($db);
        $where = ['a.creado_en BETWEEN :desde AND :hasta'];
        $params = [
            'desde' => ($filtros['desde'] ?? date('Y-m-d')) . ' 00:00:00',
            'hasta' => ($filtros['hasta'] ?? date('Y-m-d')) . ' 23:59:59',
        ];
        if (!empty($filtros['modulo'])) { $where[] = 'a.modulo = :modulo'; $params['modulo'] = $filtros['modulo']; }
        if (!empty($filtros['usuario_id'])) { $where[] = 'a.usuario_id = :usuario_id'; $params['usuario_id'] = (int)$filtros['usuario_id']; }
        if (!empty($filtros['buscar'])) {
            $where[] = '(a.descripcion LIKE :buscar OR a.accion LIKE :buscar OR a.entidad_id LIKE :buscar)';
            $params['buscar'] = '%' . mb_substr($filtros['buscar'], 0, 80) . '%';
        }
        $stmt = $db->prepare("SELECT a.* FROM auditoria a WHERE " . implode(' AND ', $where) . " ORDER BY a.id DESC LIMIT 500");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function filtros(): array
    {
        $db = (new Database())->getConnection();
        self::asegurarTabla($db);
        return [
            'modulos' => $db->query("SELECT DISTINCT modulo FROM auditoria ORDER BY modulo")->fetchAll(PDO::FETCH_COLUMN),
            'usuarios' => $db->query("SELECT DISTINCT usuario_id, usuario_nombre FROM auditoria WHERE usuario_id IS NOT NULL ORDER BY usuario_nombre")->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    private static function asegurarTabla(PDO $db): void
    {
        if (self::$tablaLista) return;
        $db->exec("CREATE TABLE IF NOT EXISTS auditoria (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NULL,
            usuario_nombre VARCHAR(150) NOT NULL,
            accion VARCHAR(80) NOT NULL,
            modulo VARCHAR(80) NOT NULL,
            entidad_tipo VARCHAR(80) NULL,
            entidad_id VARCHAR(80) NULL,
            descripcion VARCHAR(500) NOT NULL,
            datos_json JSON NULL,
            ip VARCHAR(45) NOT NULL,
            user_agent VARCHAR(255) NULL,
            creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_auditoria_fecha (creado_en),
            INDEX idx_auditoria_usuario (usuario_id, creado_en),
            INDEX idx_auditoria_modulo (modulo, creado_en)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        self::$tablaLista = true;
    }

    private static function limpiarDatos(array $datos): array
    {
        $sensibles = ['password', 'contraseña', 'token', 'api_key', 'authorization', 'secret'];
        foreach ($datos as $clave => $valor) {
            if (in_array(mb_strtolower((string)$clave), $sensibles, true)) $datos[$clave] = '[PROTEGIDO]';
            elseif (is_array($valor)) $datos[$clave] = self::limpiarDatos($valor);
        }
        return $datos;
    }
}
