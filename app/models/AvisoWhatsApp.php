<?php

require_once __DIR__ . '/../lib/WhatsAppNotifier.php';

class AvisoWhatsApp
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = (new Database())->getConnection();
    }

    public function generarAvisosDelDia(int $diasVencimiento = 5, int $diasRenovacion = 3): array
    {
        $diasVencimiento = max(1, min(30, $diasVencimiento));
        $diasRenovacion = max(1, min(30, $diasRenovacion));
        $gym = $this->nombreGym();
        $creados = ['cumpleanios' => 0, 'vencimiento' => 0, 'renovacion' => 0];

        $cumples = $this->conn->query(
            "SELECT id,nombre,fecha_nacimiento,TIMESTAMPDIFF(YEAR,fecha_nacimiento,CURDATE()) edad
             FROM socios WHERE estado='activo' AND fecha_nacimiento IS NOT NULL
             AND DATE_FORMAT(fecha_nacimiento,'%m-%d')=DATE_FORMAT(CURDATE(),'%m-%d')"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cumples as $socio) {
            $mensaje = "Hola *{$socio['nombre']}*. Te deseamos un feliz cumpleaños por tus {$socio['edad']} años. "
                . "Gracias por formar parte de *{$gym}*. ¡Que tengas un excelente día!";
            $creados['cumpleanios'] += $this->insertar($socio['id'], null, 'cumpleanios', date('Y-m-d'), $mensaje);
        }

        $stmt = $this->conn->prepare(
            "SELECT sus.id suscripcion_id,s.id socio_id,s.nombre,p.nombre plan,sus.fecha_fin,
                    DATEDIFF(sus.fecha_fin,CURDATE()) dias
             FROM suscripciones sus INNER JOIN socios s ON s.id=sus.socio_id
             INNER JOIN planes p ON p.id=sus.plan_id
             WHERE sus.estado IN('activa','congelada') AND s.estado='activo'
             AND DATEDIFF(sus.fecha_fin,CURDATE()) BETWEEN 1 AND :dias"
        );
        $stmt->execute(['dias' => $diasVencimiento]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $fecha = date('d/m/Y', strtotime($fila['fecha_fin']));
            $mensaje = "Hola *{$fila['nombre']}*. Tu plan *{$fila['plan']}* vence el *{$fecha}* "
                . "(faltan {$fila['dias']} días). Puedes renovarlo con anticipación sin perder los días que aún tienes. *{$gym}*.";
            $creados['vencimiento'] += $this->insertar($fila['socio_id'], $fila['suscripcion_id'], 'vencimiento', $fila['fecha_fin'], $mensaje);
        }

        $stmt = $this->conn->prepare(
            "SELECT sus.id suscripcion_id,s.id socio_id,s.nombre,p.nombre plan,sus.fecha_fin,
                    ABS(DATEDIFF(sus.fecha_fin,CURDATE())) dias
             FROM suscripciones sus INNER JOIN socios s ON s.id=sus.socio_id
             INNER JOIN planes p ON p.id=sus.plan_id
             WHERE sus.estado='vencida' AND s.estado='activo'
             AND DATEDIFF(CURDATE(),sus.fecha_fin) BETWEEN 0 AND :dias
             AND NOT EXISTS(SELECT 1 FROM suscripciones nueva WHERE nueva.socio_id=sus.socio_id
                 AND nueva.plan_id=sus.plan_id AND nueva.id>sus.id AND nueva.estado IN('pendiente','activa','congelada'))"
        );
        $stmt->execute(['dias' => $diasRenovacion]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $mensaje = "Hola *{$fila['nombre']}*. Tu plan *{$fila['plan']}* ya finalizó. "
                . "Cuando gustes, podemos ayudarte a renovarlo para que continúes entrenando en *{$gym}*.";
            $creados['renovacion'] += $this->insertar($fila['socio_id'], $fila['suscripcion_id'], 'renovacion', $fila['fecha_fin'], $mensaje);
        }
        return $creados;
    }

    private function insertar(int $socioId, ?int $suscripcionId, string $tipo, string $fechaEvento, string $mensaje): int
    {
        $clave = implode(':', [$tipo, $socioId, $suscripcionId ?: 0, $fechaEvento]);
        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO avisos_whatsapp(socio_id,suscripcion_id,tipo,fecha_evento,clave_unica,mensaje)
             VALUES(:socio,:suscripcion,:tipo,:fecha,:clave,:mensaje)"
        );
        $stmt->execute(['socio'=>$socioId,'suscripcion'=>$suscripcionId,'tipo'=>$tipo,'fecha'=>$fechaEvento,'clave'=>$clave,'mensaje'=>$mensaje]);
        return $stmt->rowCount() > 0 ? 1 : 0;
    }

    public function procesarPendientes(int $limite = 20): array
    {
        $limite = max(1, min(50, $limite));
        $filas = $this->conn->query(
            "SELECT a.*,s.nombre,s.telefono,s.whatsapp_api_key FROM avisos_whatsapp a
             INNER JOIN socios s ON s.id=a.socio_id
             WHERE a.estado IN('pendiente','sin_configurar') AND a.intentos<3
             ORDER BY a.fecha_evento,a.id LIMIT {$limite}"
        )->fetchAll(PDO::FETCH_ASSOC);
        $resultado = ['enviados'=>0,'sin_configurar'=>0,'errores'=>0];
        foreach ($filas as $fila) {
            if (empty($fila['telefono']) || empty($fila['whatsapp_api_key'])) {
                $this->actualizarEstado((int)$fila['id'], 'sin_configurar', 'Falta teléfono o configuración automática', false);
                $resultado['sin_configurar']++;
                continue;
            }
            $envio = WhatsAppNotifier::enviar($fila['telefono'], $fila['whatsapp_api_key'], $fila['mensaje']);
            if ($envio['success']) {
                $this->actualizarEstado((int)$fila['id'], 'enviado', (string)$envio['response'], true);
                $resultado['enviados']++;
            } else {
                $this->actualizarEstado((int)$fila['id'], 'error', (string)$envio['response'], true);
                $resultado['errores']++;
            }
        }
        return $resultado;
    }

    private function actualizarEstado(int $id, string $estado, string $respuesta, bool $intento): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE avisos_whatsapp SET estado=:estado,respuesta=:respuesta,
             intentos=intentos+:incremento,enviado_at=IF(:estado_envio='enviado',NOW(),enviado_at) WHERE id=:id"
        );
        $stmt->execute(['estado'=>$estado,'respuesta'=>mb_substr($respuesta,0,500),'incremento'=>$intento?1:0,'estado_envio'=>$estado,'id'=>$id]);
    }

    public function obtenerResumen(): array
    {
        $base = ['cumpleanios'=>0,'vencimiento'=>0,'renovacion'=>0,'pendientes'=>0,'enviados'=>0];
        $tipos = $this->conn->query("SELECT tipo,COUNT(*) total FROM avisos_whatsapp WHERE DATE(created_at)=CURDATE() GROUP BY tipo")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tipos as $fila) $base[$fila['tipo']] = (int)$fila['total'];
        $estados = $this->conn->query("SELECT estado,COUNT(*) total FROM avisos_whatsapp WHERE DATE(created_at)=CURDATE() GROUP BY estado")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($estados as $fila) {
            if ($fila['estado']==='enviado') $base['enviados'] += (int)$fila['total'];
            else $base['pendientes'] += (int)$fila['total'];
        }
        return $base;
    }

    public function obtenerAvisos(int $limite = 100): array
    {
        $limite = max(1, min(200, $limite));
        return $this->conn->query(
            "SELECT a.*,s.nombre,s.telefono,s.whatsapp_api_key FROM avisos_whatsapp a INNER JOIN socios s ON s.id=a.socio_id
             ORDER BY a.id DESC LIMIT {$limite}"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function reintentar(int $id): bool
    {
        $stmt=$this->conn->prepare("UPDATE avisos_whatsapp SET estado='pendiente',respuesta=NULL WHERE id=:id AND estado IN('error','sin_configurar')");
        $stmt->execute(['id'=>$id]);
        return $stmt->rowCount()>0;
    }

    public function guardarConfiguracionSocio(int $socioId, string $apiKey): bool
    {
        $stmt=$this->conn->prepare("UPDATE socios SET whatsapp_api_key=:api_key WHERE id=:id");
        return $stmt->execute(['api_key'=>trim($apiKey) ?: null,'id'=>$socioId]);
    }

    public static function enlaceChat(string $telefono, string $mensaje): string
    {
        $numero = preg_replace('/\D+/', '', $telefono);
        if (strlen($numero) === 9) $numero = '51' . $numero;
        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje);
    }

    private function nombreGym(): string
    {
        $nombre = $this->conn->query("SELECT nombre_sistema FROM configuracion WHERE id=1")->fetchColumn();
        return trim((string)$nombre) ?: 'LAGOSFIT';
    }
}
