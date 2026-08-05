<?php
class Configuracion {
    private $conn;
    private $table_name = "configuracion";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function obtenerDatos() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = 1 LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // --- ACTUALIZADO CON MONEDA ---
    public function actualizar($datos) {
        $query = "UPDATE " . $this->table_name . " 
                 SET nombre_sistema = :nombre, 
                     razon_social = :razon_social,
                     ruc = :ruc, 
                     direccion = :dir, 
                     ubigeo = :ubigeo,
                     telefono = :tel, 
                     email = :email, 
                     logo = :logo,
                     moneda = :moneda
                 WHERE id = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":nombre", $datos['nombre']);
        $stmt->bindParam(":razon_social", $datos['razon_social']);
        $stmt->bindParam(":ruc", $datos['ruc']);
        $stmt->bindParam(":dir", $datos['direccion']);
        $stmt->bindParam(":ubigeo", $datos['ubigeo']);
        $stmt->bindParam(":tel", $datos['telefono']);
        $stmt->bindParam(":email", $datos['email']);
        $stmt->bindParam(":logo", $datos['logo']);
        $stmt->bindParam(":moneda", $datos['moneda']); // Nuevo
        
        $ok=$stmt->execute();
        if($ok){$sync=$this->conn->prepare("UPDATE facturacion_configuracion SET ruc=:ruc,razon_social=:razon,nombre_comercial=:comercial,direccion_fiscal=:direccion,ubigeo=:ubigeo,igv_porcentaje=18 WHERE id=1");$sync->execute(['ruc'=>$datos['ruc'],'razon'=>$datos['razon_social'],'comercial'=>$datos['nombre'],'direccion'=>$datos['direccion'],'ubigeo'=>$datos['ubigeo']?:null]);}
        return $ok;
    }

    public static function getInfo() {
        $database = new Database();
        $conn = $database->getConnection();
        $query = "SELECT * FROM configuracion WHERE id = 1 LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
