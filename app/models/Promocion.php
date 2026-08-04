<?php

class Promocion
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn=(new Database())->getConnection();
    }

    public function obtenerTodas(): array
    {
        return $this->conn->query(
            "SELECT pr.*,p.nombre plan_nombre,p.duracion_cantidad,p.duracion_unidad,p.controla_clases,p.clases_incluidas,
                    d.nombre disciplina_nombre,d.tipo disciplina_tipo,d.color disciplina_color,
                    (SELECT COUNT(*) FROM promocion_ventas pv WHERE pv.promocion_id=pr.id AND pv.estado='pagado') ventas
             FROM promociones pr INNER JOIN planes p ON p.id=pr.plan_id
             LEFT JOIN disciplinas d ON d.id=p.disciplina_id ORDER BY pr.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerActivas(): array
    {
        $stmt=$this->conn->query(
            "SELECT pr.*,p.nombre plan_nombre,p.duracion_cantidad,p.duracion_unidad,p.controla_clases,p.clases_incluidas,
                    d.nombre disciplina_nombre,d.tipo disciplina_tipo,d.color disciplina_color
             FROM promociones pr INNER JOIN planes p ON p.id=pr.plan_id
             LEFT JOIN disciplinas d ON d.id=p.disciplina_id
             WHERE pr.estado='activo' AND p.estado='activo' AND CURDATE() BETWEEN pr.fecha_inicio AND pr.fecha_fin
             ORDER BY pr.fecha_fin,pr.nombre"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt=$this->conn->prepare(
            "SELECT pr.*,p.nombre plan_nombre,p.precio plan_precio,p.disciplina_id,p.duracion_cantidad,p.duracion_unidad,
                    p.controla_clases,p.clases_incluidas,p.estado plan_estado,d.nombre disciplina_nombre,d.tipo disciplina_tipo
             FROM promociones pr INNER JOIN planes p ON p.id=pr.plan_id
             LEFT JOIN disciplinas d ON d.id=p.disciplina_id WHERE pr.id=:id LIMIT 1"
        );
        $stmt->execute(['id'=>$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function crear(array $datos): int
    {
        $stmt=$this->conn->prepare(
            "INSERT INTO promociones(plan_id,nombre,precio_total,cantidad_beneficiarios,fecha_inicio,fecha_fin,descripcion,creado_por)
             VALUES(:plan,:nombre,:precio,:cantidad,:inicio,:fin,:descripcion,:usuario)"
        );
        $stmt->execute($datos);
        return (int)$this->conn->lastInsertId();
    }

    public function cambiarEstado(int $id,string $estado): bool
    {
        if(!in_array($estado,['activo','inactivo'],true)) return false;
        $stmt=$this->conn->prepare("UPDATE promociones SET estado=:estado WHERE id=:id");
        return $stmt->execute(['estado'=>$estado,'id'=>$id]);
    }

    public function registrarVenta(int $promocionId,array $socios,array $pago,int $usuarioId): array
    {
        $socios=array_values(array_unique(array_map('intval',$socios)));
        try{
            $this->conn->beginTransaction();
            $stmt=$this->conn->prepare(
                "SELECT pr.*,p.disciplina_id,p.duracion_cantidad,p.duracion_unidad,p.controla_clases,p.clases_incluidas,
                        p.estado plan_estado,d.tipo disciplina_tipo
                 FROM promociones pr INNER JOIN planes p ON p.id=pr.plan_id LEFT JOIN disciplinas d ON d.id=p.disciplina_id
                 WHERE pr.id=:id FOR UPDATE"
            );
            $stmt->execute(['id'=>$promocionId]);$promo=$stmt->fetch(PDO::FETCH_ASSOC);
            if(!$promo || $promo['estado']!=='activo' || $promo['plan_estado']!=='activo'
                || date('Y-m-d')<$promo['fecha_inicio'] || date('Y-m-d')>$promo['fecha_fin']) throw new RuntimeException('promocion_no_vigente');
            if(count($socios)!==(int)$promo['cantidad_beneficiarios']) throw new RuntimeException('cantidad_beneficiarios');

            $marks=implode(',',array_fill(0,count($socios),'?'));
            $lock=$this->conn->prepare("SELECT id,estado FROM socios WHERE id IN ($marks) ORDER BY id FOR UPDATE");
            $lock->execute($socios);$filas=$lock->fetchAll(PDO::FETCH_ASSOC);
            if(count($filas)!==count($socios) || count(array_filter($filas,fn($s)=>$s['estado']!=='activo'))>0) throw new RuntimeException('socio_invalido');
            $pend=$this->conn->prepare("SELECT s.socio_id FROM suscripciones s INNER JOIN planes p ON p.id=s.plan_id WHERE s.socio_id IN ($marks) AND p.disciplina_id=? AND s.estado='pendiente' LIMIT 1");
            $pend->execute([...$socios,(int)$promo['disciplina_id']]);
            if($pend->fetchColumn()) throw new RuntimeException('renovacion_pendiente');

            $grupos=array_values(array_map('intval',$pago['grupos']??[]));
            if($promo['disciplina_tipo']==='grupal'){
                if(count($grupos)!==count($socios)) throw new RuntimeException('grupo_requerido');
                $validarGrupo=$this->conn->prepare("SELECT id FROM grupos_disciplina WHERE id=:id AND disciplina_id=:disciplina AND estado='activo'");
                foreach($grupos as $grupoId){$validarGrupo->execute(['id'=>$grupoId,'disciplina'=>$promo['disciplina_id']]);if(!$validarGrupo->fetchColumn())throw new RuntimeException('grupo_requerido');}
            }else{$grupos=array_fill(0,count($socios),0);}

            $venta=$this->conn->prepare(
                "INSERT INTO promocion_ventas(promocion_id,caja_id,cliente_id,pagador_socio_id,monto_total,metodo_pago,tipo_comprobante,referencia,registrado_por)
                 VALUES(:promocion,:caja,:cliente,:pagador,:monto,:metodo,:comprobante,:referencia,:usuario)"
            );
            $venta->execute(['promocion'=>$promocionId,'caja'=>$pago['caja_id'],'cliente'=>$pago['cliente_id']?:null,
                'pagador'=>$pago['pagador_socio_id'],'monto'=>$promo['precio_total'],'metodo'=>$pago['metodo_pago'],
                'comprobante'=>$pago['tipo_comprobante'],'referencia'=>$pago['referencia']?:null,'usuario'=>$usuarioId]);
            $ventaId=(int)$this->conn->lastInsertId();

            $crearSub=$this->conn->prepare("INSERT INTO suscripciones(socio_id,plan_id,fecha_inicio,fecha_fin,estado,duracion_cantidad,duracion_unidad,clases_incluidas,clases_usadas) VALUES(:socio,:plan,NULL,NULL,'pendiente',:cantidad,:unidad,:clases,0)");
            $crearBeneficiario=$this->conn->prepare("INSERT INTO promocion_venta_beneficiarios(promocion_venta_id,socio_id,suscripcion_id,monto_asignado) VALUES(:venta,:socio,:suscripcion,:monto)");
            $crearPago=$this->conn->prepare("INSERT INTO pagos_suscripciones(suscripcion_id,caja_id,socio_id,cliente_id,monto,metodo_pago,tipo_comprobante,referencia,promocion_venta_id) VALUES(:suscripcion,:caja,:socio,:cliente,:monto,:metodo,:comprobante,:referencia,:venta)");
            $crearGrupo=$promo['disciplina_tipo']==='grupal'?$this->conn->prepare("INSERT INTO inscripciones_grupo(suscripcion_id,grupo_id) VALUES(:suscripcion,:grupo)"):null;
            $centavos=(int)round((float)$promo['precio_total']*100);$base=intdiv($centavos,count($socios));$asignados=0;$suscripciones=[];
            foreach($socios as $indice=>$socioId){
                $montoCentavos=$indice===count($socios)-1?$centavos-$asignados:$base;$asignados+=$montoCentavos;$monto=$montoCentavos/100;
                $crearSub->execute(['socio'=>$socioId,'plan'=>$promo['plan_id'],'cantidad'=>$promo['duracion_cantidad'],'unidad'=>$promo['duracion_unidad'],'clases'=>(int)$promo['controla_clases']===1?(int)$promo['clases_incluidas']:null]);
                $suscripcionId=(int)$this->conn->lastInsertId();$suscripciones[]=$suscripcionId;
                if($crearGrupo)$crearGrupo->execute(['suscripcion'=>$suscripcionId,'grupo'=>$grupos[$indice]]);
                $crearBeneficiario->execute(['venta'=>$ventaId,'socio'=>$socioId,'suscripcion'=>$suscripcionId,'monto'=>$monto]);
                $crearPago->execute(['suscripcion'=>$suscripcionId,'caja'=>$pago['caja_id'],'socio'=>$socioId,'cliente'=>$pago['cliente_id']?:null,'monto'=>$monto,'metodo'=>$pago['metodo_pago'],'comprobante'=>$pago['tipo_comprobante'],'referencia'=>$pago['referencia']?:null,'venta'=>$ventaId]);
            }
            $this->conn->commit();
            return ['ok'=>true,'venta_id'=>$ventaId,'suscripciones'=>$suscripciones,'monto'=>(float)$promo['precio_total']];
        }catch(Throwable $e){
            if($this->conn->inTransaction())$this->conn->rollBack();
            error_log('Venta promocional fallida: '.$e->getMessage());
            return ['ok'=>false,'error'=>$e->getMessage()];
        }
    }
}
