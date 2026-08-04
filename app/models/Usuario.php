<?php
class Usuario {
    private $conn;
    private $table_name = "usuarios";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->asegurarTablaIntentos();
    }

    private function asegurarTablaIntentos(): void {
        $this->conn->exec("CREATE TABLE IF NOT EXISTS login_intentos (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(190) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            exitoso TINYINT(1) NOT NULL DEFAULT 0,
            creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_login_email_fecha (email, creado_en),
            INDEX idx_login_ip_fecha (ip, creado_en)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function accesoPermitido(string $email, string $ip): bool {
        $this->conn->exec("DELETE FROM login_intentos WHERE creado_en < (NOW() - INTERVAL 1 DAY)");
        $stmt = $this->conn->prepare("SELECT
            SUM(CASE WHEN ip = :ip THEN 1 ELSE 0 END) intentos_ip,
            COUNT(*) intentos_email
            FROM login_intentos
            WHERE email = :email AND exitoso = 0
              AND creado_en >= (NOW() - INTERVAL 15 MINUTE)");
        $stmt->execute(['ip' => $ip, 'email' => $email]);
        $intentos = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return (int)($intentos['intentos_ip'] ?? 0) < 5
            && (int)($intentos['intentos_email'] ?? 0) < 10;
    }

    public function registrarIntento(string $email, string $ip, bool $exitoso): void {
        if ($exitoso) {
            $stmt = $this->conn->prepare("DELETE FROM login_intentos WHERE email = :email");
            $stmt->execute(['email' => $email]);
            return;
        }
        $stmt = $this->conn->prepare("INSERT INTO login_intentos (email, ip, exitoso) VALUES (:email, :ip, 0)");
        $stmt->execute(['email' => $email, 'ip' => $ip]);
    }

    // --- LOGIN MEJORADO ---
    public function login($email, $password) {
        // Obtenemos también el ROL y el ESTADO
        $query = "SELECT id, nombre, password, rol, estado 
                  FROM " . $this->table_name . " 
                  WHERE email = :email LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verificar contraseña
            if (password_verify($password, $row['password'])) {
                if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                    $rehash = $this->conn->prepare("UPDATE " . $this->table_name . " SET password = :password WHERE id = :id");
                    $rehash->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'id' => $row['id']]);
                }
                // VALIDACIÓN CRÍTICA: Si está inactivo, no puede entrar
                if ($row['estado'] == 'inactivo') {
                    return 'inactivo'; 
                }
                return $row; // Todo OK
            }
        }
        return false; // No existe o clave errónea
    }
    
    // --- CRUD ---

    public function obtenerTodos() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($datos) {
        // Por defecto se crea como 'activo'
        $query = "INSERT INTO " . $this->table_name . " (dni, nombre, email, password, rol, estado) 
                  VALUES (:dni, :nombre, :email, :pass, :rol, 'activo')";
        
        $stmt = $this->conn->prepare($query);
        $passHash = password_hash($datos['password'], PASSWORD_DEFAULT);

        $stmt->bindParam(":nombre", $datos['nombre']);
        $stmt->bindParam(":dni", $datos['dni']);
        $stmt->bindParam(":email", $datos['email']);
        $stmt->bindParam(":pass", $passHash);
        $stmt->bindParam(":rol", $datos['rol']);
        
        return $stmt->execute();
    }

    public function actualizar($datos) {
        // Lógica para actualizar contraseña solo si se envía una nueva
        if (!empty($datos['password'])) {
            $query = "UPDATE " . $this->table_name . " 
                      SET dni=:dni, nombre=:nombre, email=:email, password=:pass, rol=:rol 
                      WHERE id=:id";
            $passHash = password_hash($datos['password'], PASSWORD_DEFAULT);
        } else {
            $query = "UPDATE " . $this->table_name . " 
                      SET dni=:dni, nombre=:nombre, email=:email, rol=:rol 
                      WHERE id=:id";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":nombre", $datos['nombre']);
        $stmt->bindParam(":dni", $datos['dni']);
        $stmt->bindParam(":email", $datos['email']);
        $stmt->bindParam(":rol", $datos['rol']);
        $stmt->bindParam(":id", $datos['id']);

        if (!empty($datos['password'])) {
            $stmt->bindParam(":pass", $passHash);
        }

        return $stmt->execute();
    }

    // --- SOFT DELETE (Activar/Desactivar) ---
    public function cambiarEstado($id, $estado) {
        $query = "UPDATE " . $this->table_name . " SET estado = :estado WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":estado", $estado);
        $stmt->bindParam(":id", $id);
        return $stmt->execute();
    }
}
