<?php

class PagoSuscripcion
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = (new Database())->getConnection();
    }

    public function registrar(array $datos): int
    {
        try {
            $this->conn->beginTransaction();

            // Serializa las compras del mismo socio para impedir dos renovaciones
            // pendientes si se envía el formulario dos veces al mismo tiempo.
            $lock = $this->conn->prepare("SELECT id FROM socios WHERE id = :socio_id FOR UPDATE");
            $lock->execute(['socio_id' => $datos['socio_id']]);
            $pendiente = $this->conn->prepare("SELECT s.id FROM suscripciones s INNER JOIN planes p ON p.id=s.plan_id WHERE s.socio_id=:socio_id AND p.disciplina_id=:disciplina_id AND s.estado='pendiente' LIMIT 1");
            $pendiente->execute(['socio_id' => $datos['socio_id'], 'disciplina_id'=>$datos['disciplina_id']]);
            if ($pendiente->fetchColumn()) {
                $this->conn->rollBack();
                return 0;
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO suscripciones
                    (socio_id, plan_id, fecha_inicio, fecha_fin, estado, duracion_cantidad, duracion_unidad, clases_incluidas, clases_usadas)
                 VALUES
                    (:socio_id, :plan_id, NULL, NULL, 'pendiente', :duracion_cantidad, :duracion_unidad, :clases_incluidas, 0)"
            );
            $stmt->execute([
                'socio_id' => $datos['socio_id'],
                'plan_id' => $datos['plan_id'],
                'duracion_cantidad' => $datos['duracion_cantidad'],
                'duracion_unidad' => $datos['duracion_unidad'],
                'clases_incluidas' => $datos['clases_incluidas'],
            ]);
            $suscripcionId = (int) $this->conn->lastInsertId();

            if (!empty($datos['grupo_id'])) {
                $this->conn->prepare("INSERT INTO inscripciones_grupo(suscripcion_id,grupo_id) VALUES(:suscripcion_id,:grupo_id)")
                    ->execute(['suscripcion_id'=>$suscripcionId,'grupo_id'=>$datos['grupo_id']]);
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO pagos_suscripciones
                    (suscripcion_id, caja_id, socio_id, cliente_id, monto, metodo_pago, tipo_comprobante, referencia)
                 VALUES
                    (:suscripcion_id, :caja_id, :socio_id, :cliente_id, :monto, :metodo_pago, :tipo_comprobante, :referencia)"
            );
            $stmt->execute([
                'suscripcion_id' => $suscripcionId,
                'caja_id' => $datos['caja_id'],
                'socio_id' => $datos['socio_id'],
                'cliente_id' => $datos['cliente_id'] ?: null,
                'monto' => $datos['monto'],
                'metodo_pago' => $datos['metodo_pago'],
                'tipo_comprobante' => $datos['tipo_comprobante'],
                'referencia' => $datos['referencia'] ?: null,
            ]);

            $this->conn->commit();
            return $suscripcionId;
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return 0;
        }
    }
}
