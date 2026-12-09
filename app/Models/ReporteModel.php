<?php 
namespace App\Models;

use CodeIgniter\Model;

class ReporteModel extends Model{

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

    //SALIDAS E INGRESOS ANTERIORES A LA FECHA "DESDE" (para el saldo inicial)
    public function getMovimientosAntes($idpieza, $desde){
        $query = "select
            IFNULL((select sum(gsd.cantidad_enviada)
                    from guia_salida_detalle gsd
                    inner join guia g on gsd.idguia=g.idguia
                    where gsd.idpieza=? and gsd.dp_origen='propio' and g.gui_status in (2,3)
                    and g.gui_fechatraslado < ?),0) as salidas,
            IFNULL((select sum(gdd.cantidad_devuelta)
                    from guia_devolucion_detalle gdd
                    inner join guia g on gdd.idguia=g.idguia
                    where gdd.idpieza=? and gdd.dp_origen='propio' and g.gui_status in (2,3)
                    and date(gdd.gdd_fecha) < ?),0) as ingresos";

        $st = $this->db->query($query, [$idpieza, $desde, $idpieza, $desde]);

        return $st->getRowArray();
    }

    //MOVIMIENTOS DEL RANGO: salidas (alquiler) por guia e ingresos (devolucion) por ticket
    public function getMovimientosKardex($idpieza, $desde, $hasta){
        $query = "select m.* from (
            select g.gui_fechatraslado as fecha, 1 as orden, 'ALQUILER' as transaccion,
                g.gui_nro, c.cli_nombrerazon as cliente, '' as ticket,
                0 as ingreso, sum(gsd.cantidad_enviada) as salida
            from guia_salida_detalle gsd
            inner join guia g on gsd.idguia=g.idguia
            inner join presupuesto pre on g.idpresupuesto=pre.idpresupuesto
            inner join cliente c on pre.idcliente=c.idcliente
            where gsd.idpieza=? and gsd.dp_origen='propio' and g.gui_status in (2,3)
            and g.gui_fechatraslado between ? and ?
            group by g.idguia, g.gui_fechatraslado, g.gui_nro, c.cli_nombrerazon

            union all

            select date(gdd.gdd_fecha) as fecha, 0 as orden, 'DEVOLUCION' as transaccion,
                g.gui_nro, c.cli_nombrerazon as cliente, gdc.gdc_numero_ticket as ticket,
                sum(gdd.cantidad_devuelta) as ingreso, 0 as salida
            from guia_devolucion_detalle gdd
            inner join guia_devolucion_cabecera gdc on gdd.idguia_dev_cab=gdc.idguia_dev_cab
            inner join guia g on gdd.idguia=g.idguia
            inner join presupuesto pre on g.idpresupuesto=pre.idpresupuesto
            inner join cliente c on pre.idcliente=c.idcliente
            where gdd.idpieza=? and gdd.dp_origen='propio' and g.gui_status in (2,3)
            and date(gdd.gdd_fecha) between ? and ?
            group by gdc.idguia_dev_cab, date(gdd.gdd_fecha), g.gui_nro, c.cli_nombrerazon, gdc.gdc_numero_ticket
        ) m
        order by m.fecha asc, m.orden asc, m.gui_nro asc";

        $st = $this->db->query($query, [$idpieza, $desde, $hasta, $idpieza, $desde, $hasta]);

        return $st->getResultArray();
    }

}