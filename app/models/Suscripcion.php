<?php
class Suscripcion {
    private $conn;
    private $table_name = "suscripciones";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Traemos datos cruzados (JOIN) para ver nombres reales
    public function obtenerTodas() {
        $this->sincronizarCongelaciones();
        $query = "SELECT s.id, s.socio_id, s.fecha_inicio, s.fecha_fin, s.estado, s.duracion_cantidad,
                         s.duracion_unidad, s.clases_incluidas, s.clases_usadas,
                         so.nombre as nombre_socio, so.dni AS dni_socio, p.nombre as nombre_plan, p.precio,
                         d.nombre AS disciplina_nombre, d.color AS disciplina_color,
                         ps.monto AS monto_pagado, ps.metodo_pago, ps.tipo_comprobante,
                         cg.id AS congelacion_id, cg.fecha_inicio AS congelada_desde,
                         cg.fecha_fin_programada AS congelada_hasta, cg.fecha_retorno,
                         cg.dias_programados AS dias_congelados, cg.motivo AS motivo_congelacion,
                         (SELECT COUNT(*) FROM congelaciones_suscripciones ch WHERE ch.suscripcion_id = s.id AND ch.estado <> 'cancelada') AS total_congelaciones
                  FROM " . $this->table_name . " s
                  INNER JOIN socios so ON s.socio_id = so.id
                  INNER JOIN planes p ON s.plan_id = p.id
                  LEFT JOIN disciplinas d ON d.id = p.disciplina_id
                  LEFT JOIN pagos_suscripciones ps ON ps.suscripcion_id = s.id AND ps.estado = 'pagado'
                  LEFT JOIN congelaciones_suscripciones cg ON cg.suscripcion_id = s.id AND cg.estado = 'activa'
                  ORDER BY s.id DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function crear($datos) {
        $query = "INSERT INTO " . $this->table_name . " 
                 (socio_id, plan_id, fecha_inicio, fecha_fin, estado, duracion_cantidad, duracion_unidad, clases_incluidas, clases_usadas) 
                 VALUES (:socio_id, :plan_id, NULL, NULL, 'pendiente', :duracion_cantidad, :duracion_unidad, :clases_incluidas, 0)";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":socio_id", $datos['socio_id']);
        $stmt->bindParam(":plan_id", $datos['plan_id']);
        $stmt->bindParam(":duracion_cantidad", $datos['duracion_cantidad']);
        $stmt->bindParam(":duracion_unidad", $datos['duracion_unidad']);
        $stmt->bindParam(":clases_incluidas", $datos['clases_incluidas']);

        return $stmt->execute();
    }

    // Método para cancelar suscripción (Soft delete o finalización anticipada)
    public function cancelar($id) {
        $this->conn->prepare("UPDATE congelaciones_suscripciones SET estado = 'cancelada' WHERE suscripcion_id = ? AND estado = 'activa'")->execute([$id]);
        $query = "UPDATE " . $this->table_name . " SET estado = 'vencida' WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        return $stmt->execute();
    }

    public function tienePendiente(int $socioId, int $disciplinaId): bool {
        $stmt = $this->conn->prepare("SELECT 1 FROM suscripciones s INNER JOIN planes p ON p.id=s.plan_id WHERE s.socio_id=:socio_id AND p.disciplina_id=:disciplina_id AND s.estado='pendiente' LIMIT 1");
        $stmt->execute(['socio_id' => $socioId, 'disciplina_id'=>$disciplinaId]);
        return (bool) $stmt->fetchColumn();
    }

    public function obtenerResumenSocio(int $socioId, int $disciplinaId = 0): array {
        $this->sincronizarCongelaciones();
        $filtroDisciplina = $disciplinaId > 0 ? " AND p.disciplina_id = :disciplina_id" : '';
        $actualStmt = $this->conn->prepare(
            "SELECT s.id, s.estado, s.fecha_inicio, s.fecha_fin, s.clases_incluidas, s.clases_usadas,
                    p.nombre AS plan_nombre, GREATEST(0, DATEDIFF(s.fecha_fin, CURDATE())) AS dias_restantes,
                    DATE_ADD(s.fecha_fin, INTERVAL 1 DAY) AS disponible_desde,
                    c.fecha_retorno AS congelada_hasta
             FROM suscripciones s
             INNER JOIN planes p ON p.id = s.plan_id
             LEFT JOIN congelaciones_suscripciones c ON c.suscripcion_id = s.id AND c.estado = 'activa'
             WHERE s.socio_id = :socio_id AND s.estado IN ('activa','congelada')" . $filtroDisciplina . "
             ORDER BY s.id DESC LIMIT 1"
        );
        $params = ['socio_id' => $socioId]; if ($disciplinaId > 0) $params['disciplina_id'] = $disciplinaId;
        $actualStmt->execute($params);
        $actual = $actualStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $pendienteStmt = $this->conn->prepare(
            "SELECT s.id, s.estado, p.nombre AS plan_nombre, ps.monto, ps.fecha_pago,
                    ps.metodo_pago, ps.tipo_comprobante
             FROM suscripciones s
             INNER JOIN planes p ON p.id = s.plan_id
             LEFT JOIN pagos_suscripciones ps ON ps.suscripcion_id = s.id AND ps.estado = 'pagado'
             WHERE s.socio_id = :socio_id AND s.estado = 'pendiente'" . $filtroDisciplina . "
             ORDER BY s.id ASC LIMIT 1"
        );
        $pendienteStmt->execute($params);
        return ['actual' => $actual, 'pendiente' => $pendienteStmt->fetch(PDO::FETCH_ASSOC) ?: null];
    }

    public function obtenerHistorialSocio(int $socioId): array {
        $this->sincronizarCongelaciones();
        $stmt = $this->conn->prepare(
            "SELECT s.id, s.estado, s.fecha_inicio, s.fecha_fin, s.duracion_cantidad, s.duracion_unidad,
                    s.clases_incluidas, s.clases_usadas, p.nombre AS plan_nombre,
                    d.nombre AS disciplina_nombre, d.color AS disciplina_color,
                    g.nombre AS grupo_nombre, g.dias_semana, g.hora_inicio, g.hora_fin, u.nombre AS entrenador_nombre,
                    ps.monto, ps.metodo_pago, ps.tipo_comprobante, ps.referencia, ps.fecha_pago,
                    ps.promocion_venta_id, pr.nombre AS promocion_nombre, pv.monto_total AS promocion_total,
                    COALESCE(fr.total_congelaciones, 0) AS total_congelaciones,
                    COALESCE(fr.dias_congelados, 0) AS dias_congelados,
                    (SELECT c.fecha_inicio FROM congelaciones_suscripciones c WHERE c.suscripcion_id=s.id AND c.estado<>'cancelada' ORDER BY c.id DESC LIMIT 1) AS ultima_pausa_inicio,
                    (SELECT COALESCE(c.fecha_fin_real,c.fecha_fin_programada) FROM congelaciones_suscripciones c WHERE c.suscripcion_id=s.id AND c.estado<>'cancelada' ORDER BY c.id DESC LIMIT 1) AS ultima_pausa_fin,
                    (SELECT c.fecha_retorno FROM congelaciones_suscripciones c WHERE c.suscripcion_id=s.id AND c.estado<>'cancelada' ORDER BY c.id DESC LIMIT 1) AS ultima_pausa_retorno,
                    (SELECT c.motivo FROM congelaciones_suscripciones c WHERE c.suscripcion_id=s.id AND c.estado<>'cancelada' ORDER BY c.id DESC LIMIT 1) AS ultima_pausa_motivo
             FROM suscripciones s
             INNER JOIN planes p ON p.id = s.plan_id
             LEFT JOIN disciplinas d ON d.id=p.disciplina_id
             LEFT JOIN inscripciones_grupo ig ON ig.suscripcion_id=s.id
             LEFT JOIN grupos_disciplina g ON g.id=ig.grupo_id
             LEFT JOIN usuarios u ON u.id=g.entrenador_id
             LEFT JOIN pagos_suscripciones ps ON ps.suscripcion_id = s.id AND ps.estado = 'pagado'
             LEFT JOIN promocion_ventas pv ON pv.id=ps.promocion_venta_id AND pv.estado='pagado'
             LEFT JOIN promociones pr ON pr.id=pv.promocion_id
             LEFT JOIN (
                 SELECT suscripcion_id, COUNT(*) AS total_congelaciones,
                        SUM(COALESCE(dias_aplicados, dias_programados)) AS dias_congelados
                 FROM congelaciones_suscripciones WHERE estado <> 'cancelada' GROUP BY suscripcion_id
             ) fr ON fr.suscripcion_id = s.id
             WHERE s.socio_id = :socio_id
             ORDER BY COALESCE(ps.fecha_pago, s.fecha_inicio) DESC, s.id DESC"
        );
        $stmt->execute(['socio_id' => $socioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function congelar(int $id, int $dias, string $motivo, int $usuarioId): array {
        if ($dias < 1 || $dias > 365) {
            return ['ok' => false, 'error' => 'dias_invalidos'];
        }
        $hoy = new DateTimeImmutable('today');
        try {
            $this->conn->beginTransaction();
            $stmt = $this->conn->prepare("SELECT * FROM suscripciones WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $id]);
            $sub = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$sub || $sub['estado'] !== 'activa' || !$sub['fecha_fin'] || $sub['fecha_fin'] < $hoy->format('Y-m-d')) {
                $this->conn->rollBack();
                return ['ok' => false, 'error' => 'no_congelable'];
            }
            $check = $this->conn->prepare("SELECT id FROM congelaciones_suscripciones WHERE suscripcion_id = :id AND estado = 'activa' LIMIT 1 FOR UPDATE");
            $check->execute(['id' => $id]);
            if ($check->fetchColumn()) {
                $this->conn->rollBack();
                return ['ok' => false, 'error' => 'ya_congelada'];
            }

            $finPausa = $hoy->modify('+' . ($dias - 1) . ' days');
            $retorno = $hoy->modify('+' . $dias . ' days');
            $vencimientoOriginal = new DateTimeImmutable($sub['fecha_fin']);
            $vencimientoExtendido = $vencimientoOriginal->modify("+$dias days");
            $insert = $this->conn->prepare(
                "INSERT INTO congelaciones_suscripciones
                 (suscripcion_id, fecha_inicio, fecha_fin_programada, fecha_retorno, dias_programados, vencimiento_original, vencimiento_extendido, motivo, registrado_por)
                 VALUES (:suscripcion_id, :fecha_inicio, :fecha_fin, :fecha_retorno, :dias, :vencimiento_original, :vencimiento_extendido, :motivo, :usuario)"
            );
            $insert->execute([
                'suscripcion_id' => $id, 'fecha_inicio' => $hoy->format('Y-m-d'),
                'fecha_fin' => $finPausa->format('Y-m-d'), 'fecha_retorno' => $retorno->format('Y-m-d'),
                'dias' => $dias, 'vencimiento_original' => $vencimientoOriginal->format('Y-m-d'),
                'vencimiento_extendido' => $vencimientoExtendido->format('Y-m-d'),
                'motivo' => $motivo !== '' ? $motivo : null, 'usuario' => $usuarioId,
            ]);
            $this->conn->prepare("UPDATE suscripciones SET estado = 'congelada', fecha_fin = :fecha_fin WHERE id = :id")
                ->execute(['fecha_fin' => $vencimientoExtendido->format('Y-m-d'), 'id' => $id]);
            $this->conn->commit();
            return ['ok' => true, 'retorno' => $retorno->format('Y-m-d'), 'nuevo_vencimiento' => $vencimientoExtendido->format('Y-m-d')];
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            return ['ok' => false, 'error' => 'no_registrada'];
        }
    }

    public function reactivar(int $id): array {
        $hoy = new DateTimeImmutable('today');
        try {
            $this->conn->beginTransaction();
            $stmt = $this->conn->prepare(
                "SELECT s.fecha_fin, c.* FROM suscripciones s
                 INNER JOIN congelaciones_suscripciones c ON c.suscripcion_id = s.id AND c.estado = 'activa'
                 WHERE s.id = :id AND s.estado = 'congelada' LIMIT 1 FOR UPDATE"
            );
            $stmt->execute(['id' => $id]);
            $pausa = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pausa) {
                $this->conn->rollBack();
                return ['ok' => false, 'error' => 'no_congelada'];
            }
            $inicio = new DateTimeImmutable($pausa['fecha_inicio']);
            $diasAplicados = max(0, min((int)$pausa['dias_programados'], (int)$inicio->diff($hoy)->days));
            $diasNoUsados = (int)$pausa['dias_programados'] - $diasAplicados;
            $nuevoVencimiento = (new DateTimeImmutable($pausa['fecha_fin']))->modify("-$diasNoUsados days");
            $finReal = $diasAplicados > 0 ? $hoy->modify('-1 day')->format('Y-m-d') : null;
            $this->conn->prepare("UPDATE congelaciones_suscripciones SET estado = 'finalizada', fecha_fin_real = :fin_real, dias_aplicados = :dias WHERE id = :id")
                ->execute(['fin_real' => $finReal, 'dias' => $diasAplicados, 'id' => $pausa['id']]);
            $this->conn->prepare("UPDATE suscripciones SET estado = 'activa', fecha_fin = :fecha_fin WHERE id = :id")
                ->execute(['fecha_fin' => $nuevoVencimiento->format('Y-m-d'), 'id' => $id]);
            $this->conn->commit();
            return ['ok' => true, 'dias_aplicados' => $diasAplicados, 'nuevo_vencimiento' => $nuevoVencimiento->format('Y-m-d')];
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            return ['ok' => false, 'error' => 'no_reactivada'];
        }
    }

    public function sincronizarCongelaciones(): void {
        $hoy = date('Y-m-d');
        $this->conn->prepare("UPDATE congelaciones_suscripciones SET estado = 'finalizada', fecha_fin_real = fecha_fin_programada, dias_aplicados = dias_programados WHERE estado = 'activa' AND fecha_fin_programada < :hoy")
            ->execute(['hoy' => $hoy]);
        $this->conn->exec("UPDATE suscripciones s SET s.estado = 'activa' WHERE s.estado = 'congelada' AND NOT EXISTS (SELECT 1 FROM congelaciones_suscripciones c WHERE c.suscripcion_id = s.id AND c.estado = 'activa')");
        $this->conn->prepare("UPDATE suscripciones SET estado = 'vencida' WHERE estado = 'activa' AND (fecha_fin < :hoy OR (clases_incluidas IS NOT NULL AND clases_usadas >= clases_incluidas))")
            ->execute(['hoy' => $hoy]);
    }
}
