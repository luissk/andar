<?php 
namespace App\Models;

use CodeIgniter\Model;

class ReporteModel extends Model{

    //Obra y Proveedores no son bodegas de movimientos manuales: se calculan desde las guias (salidas) y las devoluciones.
    //Obra = piezas propias en poder del cliente. Proveedores = piezas de terceros que se despacharon y aun no se devuelven.
    const BODEGA_OBRA        = 4;
    const BODEGA_PROVEEDORES = 6;

    //AUTOCOMPLETADO: busca por codigo o descripcion
    public function buscarPiezasKardex($cri = ''){
        $like = $this->db->escapeLikeString($cri);

        $query = "select p.idpieza, p.pie_codigo, p.pie_desc,
            concat(l.linea,' - ',l.lineadesc) as linea,
            concat(f.familia,' - ',f.familiadesc) as familia
        from pieza p
        left join piezalinea l on p.idlinea=l.idlinea
        left join piezafamilia f on p.idfamilia=f.idfamilia
        where (p.pie_codigo LIKE '%$like%' or p.pie_desc LIKE '%$like%')
        order by p.pie_codigo asc
        limit 30";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //CABECERA DEL KARDEX (pie_cant = stock inicial)
    public function getPiezaKardex($idpieza){
        $query = "select p.idpieza, p.pie_codigo, p.pie_desc, p.pie_cant,
            concat(l.linea,' - ',l.lineadesc) as linea,
            concat(f.familia,' - ',f.familiadesc) as familia
        from pieza p
        left join piezalinea l on p.idlinea=l.idlinea
        left join piezafamilia f on p.idfamilia=f.idfamilia
        where p.idpieza = ?";

        $st = $this->db->query($query, [$idpieza]);

        return $st->getRowArray();
    }

    //BODEGAS QUE TIENEN KARDEX (las que admiten movimientos manuales)
    public function getBodegasKardexCbo(){
        $query = "select idbodega, bod_codigo, bod_nombre from bodega where bod_manual = 1 or idbodega in (".self::BODEGA_OBRA.",".self::BODEGA_PROVEEDORES.") order by bod_orden asc";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    public function getBodegaKardex($idbodega){
        $query = "select idbodega, bod_codigo, bod_nombre from bodega where idbodega = ? and (bod_manual = 1 or idbodega in (?, ?))";

        $st = $this->db->query($query, [$idbodega, self::BODEGA_OBRA, self::BODEGA_PROVEEDORES]);

        return $st->getRowArray();
    }

    //SALIDAS E INGRESOS ANTERIORES A LA FECHA "DESDE" (para el saldo inicial)
    //Operativo: guias + devoluciones + movimientos manuales. Otras bodegas: solo movimientos manuales.
    public function getMovimientosAntes($idpieza, $desde, $idbodega = PiezaModel::BODEGA_OPERATIVO){
        $bod = (int)$idbodega;

        //Obra (propio) y Proveedores (externo): ingresa lo despachado en guias y sale lo devuelto
        if( $bod === self::BODEGA_OBRA || $bod === self::BODEGA_PROVEEDORES ){
            $origen = ($bod === self::BODEGA_OBRA) ? 'propio' : 'externo';

            $query = "select
                IFNULL((select sum(gdd.cantidad_devuelta)
                        from guia_devolucion_detalle gdd
                        inner join guia g on gdd.idguia=g.idguia
                        where gdd.idpieza=? and gdd.dp_origen=? and g.gui_status in (2,3)
                        and date(gdd.gdd_fecha) < ?),0) as salidas,
                IFNULL((select sum(gsd.cantidad_enviada)
                        from guia_salida_detalle gsd
                        inner join guia g on gsd.idguia=g.idguia
                        where gsd.idpieza=? and gsd.dp_origen=? and g.gui_status in (2,3)
                        and g.gui_fechatraslado < ?),0) as ingresos";

            $st = $this->db->query($query, [$idpieza, $origen, $desde, $idpieza, $origen, $desde]);

            return $st->getRowArray();
        }

        if( $bod === PiezaModel::BODEGA_OPERATIVO ){
            $query = "select
                IFNULL((select sum(gsd.cantidad_enviada)
                        from guia_salida_detalle gsd
                        inner join guia g on gsd.idguia=g.idguia
                        where gsd.idpieza=? and gsd.dp_origen='propio' and g.gui_status in (2,3)
                        and g.gui_fechatraslado < ?),0)
                + IFNULL((select sum(-ms.mov_cantidad)
                        from movimiento_stock ms
                        where ms.idpieza=? and ms.idbodega=? and ms.mov_cantidad < 0
                        and date(ms.mov_fecha) < ?),0) as salidas,
                IFNULL((select sum(gdd.cantidad_devuelta)
                        from guia_devolucion_detalle gdd
                        inner join guia g on gdd.idguia=g.idguia
                        where gdd.idpieza=? and gdd.dp_origen='propio' and g.gui_status in (2,3)
                        and date(gdd.gdd_fecha) < ?),0)
                + IFNULL((select sum(ms.mov_cantidad)
                        from movimiento_stock ms
                        where ms.idpieza=? and ms.idbodega=? and ms.mov_cantidad > 0
                        and date(ms.mov_fecha) < ?),0) as ingresos";

            $st = $this->db->query($query, [$idpieza, $desde, $idpieza, $bod, $desde, $idpieza, $desde, $idpieza, $bod, $desde]);

            return $st->getRowArray();
        }

        $query = "select
            IFNULL((select sum(-ms.mov_cantidad)
                    from movimiento_stock ms
                    where ms.idpieza=? and ms.idbodega=? and ms.mov_cantidad < 0
                    and date(ms.mov_fecha) < ?),0) as salidas,
            IFNULL((select sum(ms.mov_cantidad)
                    from movimiento_stock ms
                    where ms.idpieza=? and ms.idbodega=? and ms.mov_cantidad > 0
                    and date(ms.mov_fecha) < ?),0) as ingresos";

        $st = $this->db->query($query, [$idpieza, $bod, $desde, $idpieza, $bod, $desde]);

        return $st->getRowArray();
    }

    //MOVIMIENTOS DEL RANGO. Operativo: salidas (alquiler) por guia, ingresos (devolucion) por ticket y movimientos manuales.
    //Otras bodegas: solo movimientos manuales (traslados, ajustes, etc.)
    public function getMovimientosKardex($idpieza, $desde, $hasta, $idbodega = PiezaModel::BODEGA_OPERATIVO){
        $bod = (int)$idbodega;

        //Movimientos manuales de la bodega. El traslado agrega a que bodega fue o de cual vino.
        $manual = "select date(ms.mov_fecha) as fecha, 2 as orden, ms.mov_tipo as transaccion,
                concat(ms.mov_tipo,'-',lpad(ms.mov_iddoc,6,'0')) as gui_nro, '' as cliente, '' as ticket,
                case when ms.mov_cantidad > 0 then ms.mov_cantidad else 0 end as ingreso,
                case when ms.mov_cantidad < 0 then -ms.mov_cantidad else 0 end as salida,
                concat(IFNULL(ms.mov_obs,''),
                    case when ms.mov_tipo = 'TRASLADO' and t.idtraslado is not null
                         then concat(' | ', case when ms.mov_cantidad < 0 then 'A ' else 'DE ' end,
                                     case when ms.idbodega = t.idbodega_origen then bd.bod_nombre else bo.bod_nombre end)
                         else '' end) as ref_manual, 0 as idpresupuesto
            from movimiento_stock ms
            left join traslado t on ms.mov_tipo = 'TRASLADO' and t.idtraslado = ms.mov_iddoc
            left join bodega bo on t.idbodega_origen = bo.idbodega
            left join bodega bd on t.idbodega_destino = bd.idbodega
            where ms.idpieza=? and ms.idbodega=? and date(ms.mov_fecha) between ? and ?";

        //Obra (piezas propias) y Proveedores (piezas de terceros): ingresos = piezas despachadas por guia, salidas = piezas devueltas.
        //En Proveedores la referencia agrega el nombre del proveedor.
        if( $bod === self::BODEGA_OBRA || $bod === self::BODEGA_PROVEEDORES ){
            $origen = ($bod === self::BODEGA_OBRA) ? 'propio' : 'externo';

            $query = "select m.* from (
                select g.gui_fechatraslado as fecha, 0 as orden, 'ALQUILER' as transaccion,
                    g.gui_nro,
                    case when gsd.dp_origen = 'externo' then concat(c.cli_nombrerazon, ' | PROV. ', IFNULL(pr.pro_razon,'')) else c.cli_nombrerazon end as cliente,
                    '' as ticket,
                    sum(gsd.cantidad_enviada) as ingreso, 0 as salida, '' as ref_manual, g.idpresupuesto as idpresupuesto
                from guia_salida_detalle gsd
                inner join guia g on gsd.idguia=g.idguia
                inner join presupuesto pre on g.idpresupuesto=pre.idpresupuesto
                inner join cliente c on pre.idcliente=c.idcliente
                left join proveedor pr on gsd.idproveedor=pr.idproveedor
                where gsd.idpieza=? and gsd.dp_origen=? and g.gui_status in (2,3)
                and g.gui_fechatraslado between ? and ?
                group by g.idguia, g.gui_fechatraslado, g.gui_nro, c.cli_nombrerazon, gsd.dp_origen, gsd.idproveedor, pr.pro_razon, g.idpresupuesto

                union all

                select date(gdd.gdd_fecha) as fecha, 1 as orden, 'DEVOLUCION' as transaccion,
                    g.gui_nro,
                    case when gdd.dp_origen = 'externo' then concat(c.cli_nombrerazon, ' | PROV. ', IFNULL(pr.pro_razon,'')) else c.cli_nombrerazon end as cliente,
                    gdc.gdc_numero_ticket as ticket,
                    0 as ingreso, sum(gdd.cantidad_devuelta) as salida, '' as ref_manual, g.idpresupuesto as idpresupuesto
                from guia_devolucion_detalle gdd
                inner join guia_devolucion_cabecera gdc on gdd.idguia_dev_cab=gdc.idguia_dev_cab
                inner join guia g on gdd.idguia=g.idguia
                inner join presupuesto pre on g.idpresupuesto=pre.idpresupuesto
                inner join cliente c on pre.idcliente=c.idcliente
                left join proveedor pr on gdd.idproveedor=pr.idproveedor
                where gdd.idpieza=? and gdd.dp_origen=? and g.gui_status in (2,3)
                and date(gdd.gdd_fecha) between ? and ?
                group by gdc.idguia_dev_cab, date(gdd.gdd_fecha), g.gui_nro, c.cli_nombrerazon, gdc.gdc_numero_ticket, gdd.dp_origen, gdd.idproveedor, pr.pro_razon, g.idpresupuesto
            ) m
            order by m.fecha asc, m.orden asc, m.gui_nro asc";

            $st = $this->db->query($query, [$idpieza, $origen, $desde, $hasta, $idpieza, $origen, $desde, $hasta]);

            return $st->getResultArray();
        }

        if( $bod === PiezaModel::BODEGA_OPERATIVO ){
            $query = "select m.* from (
                select g.gui_fechatraslado as fecha, 1 as orden, 'ALQUILER' as transaccion,
                    g.gui_nro, c.cli_nombrerazon as cliente, '' as ticket,
                    0 as ingreso, sum(gsd.cantidad_enviada) as salida, '' as ref_manual, g.idpresupuesto as idpresupuesto
                from guia_salida_detalle gsd
                inner join guia g on gsd.idguia=g.idguia
                inner join presupuesto pre on g.idpresupuesto=pre.idpresupuesto
                inner join cliente c on pre.idcliente=c.idcliente
                where gsd.idpieza=? and gsd.dp_origen='propio' and g.gui_status in (2,3)
                and g.gui_fechatraslado between ? and ?
                group by g.idguia, g.gui_fechatraslado, g.gui_nro, c.cli_nombrerazon, g.idpresupuesto

                union all

                select date(gdd.gdd_fecha) as fecha, 0 as orden, 'DEVOLUCION' as transaccion,
                    g.gui_nro, c.cli_nombrerazon as cliente, gdc.gdc_numero_ticket as ticket,
                    sum(gdd.cantidad_devuelta) as ingreso, 0 as salida, '' as ref_manual, g.idpresupuesto as idpresupuesto
                from guia_devolucion_detalle gdd
                inner join guia_devolucion_cabecera gdc on gdd.idguia_dev_cab=gdc.idguia_dev_cab
                inner join guia g on gdd.idguia=g.idguia
                inner join presupuesto pre on g.idpresupuesto=pre.idpresupuesto
                inner join cliente c on pre.idcliente=c.idcliente
                where gdd.idpieza=? and gdd.dp_origen='propio' and g.gui_status in (2,3)
                and date(gdd.gdd_fecha) between ? and ?
                group by gdc.idguia_dev_cab, date(gdd.gdd_fecha), g.gui_nro, c.cli_nombrerazon, gdc.gdc_numero_ticket, g.idpresupuesto

                union all

                $manual
            ) m
            order by m.fecha asc, m.orden asc, m.gui_nro asc";

            $st = $this->db->query($query, [$idpieza, $desde, $hasta, $idpieza, $desde, $hasta, $idpieza, $bod, $desde, $hasta]);

            return $st->getResultArray();
        }

        $query = "select m.* from (
            $manual
        ) m
        order by m.fecha asc, m.orden asc, m.gui_nro asc";

        $st = $this->db->query($query, [$idpieza, $bod, $desde, $hasta]);

        return $st->getResultArray();
    }

    //REPORTE DE TRASLADOS INTERNOS: una fila por pieza trasladada (solo traslados registrados, no anulados)
    public function getTrasladosReporte($desde, $hasta){
        $query = "select t.tra_fecha, concat('TRA-',lpad(t.idtraslado,6,'0')) as numero,
            bo.bod_codigo as origen, bd.bod_codigo as destino,
            p.idpieza, p.pie_codigo, p.pie_desc, IFNULL(mk.marca,'') as marca,
            d.idtraslado_det, d.trd_cantidad, d.trd_interno, d.idguia, d.trd_guia_nro, m.mtr_nombre
        from traslado_detalle d
        inner join traslado t on d.idtraslado = t.idtraslado
        inner join bodega bo on t.idbodega_origen = bo.idbodega
        inner join bodega bd on t.idbodega_destino = bd.idbodega
        inner join pieza p on d.idpieza = p.idpieza
        left join piezamarca mk on p.idmarca = mk.idmarca
        inner join motivo_traslado m on d.idmotivo_tra = m.idmotivo_tra
        where t.tra_estado = 'REGISTRADO' and t.tra_fecha between ? and ?
        order by t.tra_fecha asc, t.idtraslado asc, p.pie_codigo asc";

        $st = $this->db->query($query, [$desde, $hasta]);

        return $st->getResultArray();
    }

    //MOVIMIENTOS QUE ENTRAN O SALEN DE MANTENIMIENTO (traslados registrados), en orden cronologico. Base del lead time.
    public function getMovimientosMantenimiento(){
        $mant = PiezaModel::BODEGA_MANTENIMIENTO;

        $query = "select d.idtraslado_det, t.idtraslado, concat('TRA-',lpad(t.idtraslado,6,'0')) as numero, t.tra_fecha,
            t.idbodega_origen, t.idbodega_destino, d.idpieza, p.pie_codigo, p.pie_desc,
            IFNULL(concat(f.familia,' - ',f.familiadesc),'SIN FAMILIA') as familia,
            d.trd_cantidad, d.trd_interno, d.idguia, d.trd_guia_nro
        from traslado_detalle d
        inner join traslado t on d.idtraslado = t.idtraslado
        inner join pieza p on d.idpieza = p.idpieza
        left join piezafamilia f on p.idfamilia = f.idfamilia
        where t.tra_estado = 'REGISTRADO' and (t.idbodega_origen = ? or t.idbodega_destino = ?)
        order by t.tra_fecha asc, t.idtraslado asc, d.idtraslado_det asc";

        $st = $this->db->query($query, [$mant, $mant]);

        return $st->getResultArray();
    }

    //STOCK REAL EN MANTENIMIENTO POR PIEZA (solo piezas con stock distinto de cero)
    public function getStockMantenimiento(){
        $mant = PiezaModel::BODEGA_MANTENIMIENTO;

        $query = "select p.idpieza, p.pie_codigo, p.pie_desc, sum(ms.mov_cantidad) as stock
        from movimiento_stock ms
        inner join pieza p on ms.idpieza = p.idpieza
        where ms.idbodega = ?
        group by p.idpieza, p.pie_codigo, p.pie_desc
        having sum(ms.mov_cantidad) <> 0";

        $st = $this->db->query($query, [$mant]);

        return $st->getResultArray();
    }

    //CODIGO Y DESCRIPCION QUE TENIA LA PIEZA EN CADA PRESUPUESTO (historico guardado en detalle_presupuesto_piezas)
    //Devuelve [idpresupuesto => ['cod' => ..., 'desc' => ...]]
    public function getHistoricoPiezaPresupuestos($idpieza){
        $query = "select idpresupuesto, dp_cod_hist, dp_desc_hist
        from detalle_presupuesto_piezas
        where idpieza = ?
        order by iddetalle_pre_pie asc";

        $st = $this->db->query($query, [$idpieza]);

        $res = [];
        foreach( $st->getResultArray() as $r ){
            $res[(int)$r['idpresupuesto']] = ['cod' => $r['dp_cod_hist'], 'desc' => $r['dp_desc_hist']];
        }

        return $res;
    }

}