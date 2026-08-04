<?php
require_once __DIR__ . '/../lib/VigenciaPlan.php';

class Asistencia {
    private $conn;
    private $table_name = "asistencias";
    private $ultimoResultado = [];

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Registrar una nueva entrada
    public function registrar($socio_id, string $origen = 'manual') {
        $origen = $origen === 'qr' ? 'qr' : 'manual';
        $hoy = date('Y-m-d');
        try {
            $this->conn->beginTransaction();
            $suscripcion = $this->buscarSuscripcionParaAcceso((int) $socio_id, $hoy, true);
            if (!$suscripcion) {
                $this->conn->rollBack();
                $this->ultimoResultado = ['ok' => false, 'mensaje' => 'El socio no tiene una suscripción disponible.'];
                return false;
            }
            $duplicada = $this->conn->prepare("SELECT id FROM asistencias WHERE socio_id = :socio_id AND DATE(fecha_hora) = :hoy LIMIT 1 FOR UPDATE");
            $duplicada->execute(['socio_id' => $socio_id, 'hoy' => $hoy]);
            if ($duplicada->fetchColumn()) {
                $this->conn->commit();
                $this->ultimoResultado = ['ok' => true, 'duplicada' => true, 'mensaje' => 'La asistencia de hoy ya estaba registrada.'];
                return true;
            }

            $reactivadaAnticipadamente = false;
            $diasPausaAplicados = 0;
            if (!empty($suscripcion['bloqueada'])) {
                $fechaActual = new DateTimeImmutable($hoy);
                $fechaInicioPausa = new DateTimeImmutable($suscripcion['congelacion_inicio']);
                $diasPausaAplicados = max(0, min((int)$suscripcion['dias_programados'], (int)$fechaInicioPausa->diff($fechaActual)->days));
                $diasNoUsados = (int)$suscripcion['dias_programados'] - $diasPausaAplicados;
                $nuevoVencimiento = (new DateTimeImmutable($suscripcion['fecha_fin']))->modify("-$diasNoUsados days");
                $finReal = $diasPausaAplicados > 0 ? $fechaActual->modify('-1 day')->format('Y-m-d') : null;
                $this->conn->prepare("UPDATE congelaciones_suscripciones SET estado = 'finalizada', fecha_fin_real = :fin_real, dias_aplicados = :dias WHERE id = :id")
                    ->execute(['fin_real' => $finReal, 'dias' => $diasPausaAplicados, 'id' => $suscripcion['congelacion_id']]);
                $this->conn->prepare("UPDATE suscripciones SET estado = 'activa', fecha_fin = :fecha_fin WHERE id = :id")
                    ->execute(['fecha_fin' => $nuevoVencimiento->format('Y-m-d'), 'id' => $suscripcion['id']]);
                $suscripcion['estado'] = 'activa';
                $suscripcion['fecha_fin'] = $nuevoVencimiento->format('Y-m-d');
                $reactivadaAnticipadamente = true;
            }

            $activada = false;
            if ($suscripcion['estado'] === 'pendiente') {
                $fechaFin = VigenciaPlan::calcularFin($hoy, (int) $suscripcion['duracion_cantidad'], $suscripcion['duracion_unidad']);
                $activar = $this->conn->prepare("UPDATE suscripciones SET estado = 'activa', fecha_inicio = :inicio, fecha_fin = :fin WHERE id = :id");
                $activar->execute(['inicio' => $hoy, 'fin' => $fechaFin, 'id' => $suscripcion['id']]);
                $suscripcion['fecha_inicio'] = $hoy;
                $suscripcion['fecha_fin'] = $fechaFin;
                $suscripcion['estado'] = 'activa';
                $activada = true;
            }

            $stmt = $this->conn->prepare("INSERT INTO asistencias (socio_id, suscripcion_id, origen) VALUES (:socio_id, :suscripcion_id, :origen)");
            $stmt->execute(['socio_id' => $socio_id, 'suscripcion_id' => $suscripcion['id'], 'origen' => $origen]);

            $clasesUsadas = (int) $suscripcion['clases_usadas'];
            if ($suscripcion['clases_incluidas'] !== null) {
                $clasesUsadas++;
                $estado = $clasesUsadas >= (int) $suscripcion['clases_incluidas'] ? 'vencida' : 'activa';
                $actualizar = $this->conn->prepare("UPDATE suscripciones SET clases_usadas = :usadas, estado = :estado WHERE id = :id");
                $actualizar->execute(['usadas' => $clasesUsadas, 'estado' => $estado, 'id' => $suscripcion['id']]);
            }

            $this->conn->commit();
            $this->ultimoResultado = [
                'ok' => true,
                'duplicada' => false,
                'activada' => $activada,
                'reactivada_anticipadamente' => $reactivadaAnticipadamente,
                'dias_pausa_aplicados' => $diasPausaAplicados,
                'fecha_fin' => $suscripcion['fecha_fin'],
                'clases_usadas' => $clasesUsadas,
                'clases_incluidas' => $suscripcion['clases_incluidas'],
            ];
            return true;
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            $this->ultimoResultado = ['ok' => false, 'mensaje' => 'No se pudo registrar la asistencia.'];
            return false;
        }
    }

    public function obtenerAcceso($socio_id) {
        return $this->buscarSuscripcionParaAcceso((int) $socio_id, date('Y-m-d'), false);
    }

    public function obtenerUltimoResultado(): array {
        return $this->ultimoResultado;
    }

    private function buscarSuscripcionParaAcceso(int $socioId, string $hoy, bool $bloquear) {
        $this->conn->prepare("UPDATE congelaciones_suscripciones SET estado = 'finalizada', fecha_fin_real = fecha_fin_programada, dias_aplicados = dias_programados WHERE estado = 'activa' AND fecha_fin_programada < :hoy")
            ->execute(['hoy' => $hoy]);
        $this->conn->prepare("UPDATE suscripciones SET estado = 'activa' WHERE socio_id = :socio_id AND estado = 'congelada' AND NOT EXISTS (SELECT 1 FROM congelaciones_suscripciones c WHERE c.suscripcion_id = suscripciones.id AND c.estado = 'activa')")
            ->execute(['socio_id' => $socioId]);
        $this->conn->prepare("UPDATE suscripciones SET estado = 'vencida' WHERE socio_id = :socio_id AND estado = 'activa' AND (fecha_fin < :hoy OR (clases_incluidas IS NOT NULL AND clases_usadas >= clases_incluidas))")
            ->execute(['socio_id' => $socioId, 'hoy' => $hoy]);

        $lock = $bloquear ? ' FOR UPDATE' : '';
        $stmt = $this->conn->prepare(
            "SELECT s.*, p.nombre AS nombre_plan, c.id AS congelacion_id,
                    c.fecha_inicio AS congelacion_inicio, c.fecha_fin_programada AS congelada_hasta,
                    c.fecha_retorno, c.dias_programados, c.motivo AS motivo_congelacion, 1 AS bloqueada
             FROM suscripciones s
             INNER JOIN planes p ON p.id = s.plan_id
             INNER JOIN congelaciones_suscripciones c ON c.suscripcion_id = s.id AND c.estado = 'activa'
             WHERE s.socio_id = :socio_id AND s.estado = 'congelada'
             ORDER BY c.id DESC LIMIT 1" . $lock
        );
        $stmt->execute(['socio_id' => $socioId]);
        $congelada = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($congelada) {
            return $congelada;
        }

        $stmt = $this->conn->prepare(
            "SELECT s.*, p.nombre AS nombre_plan FROM suscripciones s
             INNER JOIN planes p ON p.id = s.plan_id
             WHERE s.socio_id = :socio_id AND s.estado = 'activa' AND s.fecha_fin >= :hoy
               AND (s.clases_incluidas IS NULL OR s.clases_usadas < s.clases_incluidas)
             ORDER BY s.fecha_inicio ASC, s.id ASC LIMIT 1" . $lock
        );
        $stmt->execute(['socio_id' => $socioId, 'hoy' => $hoy]);
        $suscripcion = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($suscripcion) {
            return $suscripcion;
        }

        $stmt = $this->conn->prepare(
            "SELECT s.*, p.nombre AS nombre_plan FROM suscripciones s
             INNER JOIN planes p ON p.id = s.plan_id
             WHERE s.socio_id = :socio_id AND s.estado = 'pendiente'
             ORDER BY s.id ASC LIMIT 1" . $lock
        );
        $stmt->execute(['socio_id' => $socioId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Ver quiénes han entrado hoy (para mostrar en la pantalla)
    public function obtenerDeHoy() {
        $hoy = date('Y-m-d');
        $query = "SELECT a.fecha_hora, a.origen, s.nombre, s.dni 
                  FROM " . $this->table_name . " a
                  INNER JOIN socios s ON a.socio_id = s.id
                  WHERE DATE(a.fecha_hora) = :hoy
                  ORDER BY a.fecha_hora DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hoy', $hoy);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Reporte de asistencias filtrado por rango y socio opcional
    public function obtenerReporte($desde, $hasta, $socio_id = null) {
        $sql = "SELECT a.fecha_hora, s.nombre, s.dni
                FROM " . $this->table_name . " a
                INNER JOIN socios s ON a.socio_id = s.id
                WHERE DATE(a.fecha_hora) BETWEEN :desde AND :hasta";
        if ($socio_id) {
            $sql .= " AND a.socio_id = :socio_id";
        }
        $sql .= " ORDER BY a.fecha_hora DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':desde', $desde);
        $stmt->bindParam(':hasta', $hasta);
        if ($socio_id) {
            $stmt->bindParam(':socio_id', $socio_id, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ranking de socios más frecuentes en el período
    public function rankingSocios($desde, $hasta) {
        $sql = "SELECT s.nombre, COUNT(*) as visitas
                FROM " . $this->table_name . " a
                INNER JOIN socios s ON a.socio_id = s.id
                WHERE DATE(a.fecha_hora) BETWEEN :desde AND :hasta
                GROUP BY a.socio_id
                ORDER BY visitas DESC
                LIMIT 5";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':desde', $desde);
        $stmt->bindParam(':hasta', $hasta);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
