<?php 
namespace App\Models;

use CodeIgniter\Model;

class TrasladoModel extends Model{

    //BODEGAS QUE ADMITEN MOVIMIENTOS MANUALES (Operativo, Mantenimiento, Baja)
    public function getBodegasManualesCbo(){
        $query = "select idbodega, bod_codigo, bod_nombre from bodega where bod_manual = 1 order by bod_orden asc";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //MOTIVOS ACTIVOS CON SUS RUTAS PERMITIDAS. Devuelve [idmotivo => [idmotivo_tra, mtr_codigo, mtr_nombre, rutas => ['1>2','1>5',...]]]
    public function getMotivosConRutas(){
        $query = "select m.idmotivo_tra, m.mtr_codigo, m.mtr_nombre, r.idbodega_origen, r.idbodega_destino
        from motivo_traslado m
        left join motivo_traslado_ruta r on m.idmotivo_tra = r.idmotivo_tra
        where m.mtr_estado = 1
        order by m.idmotivo_tra asc";

        $st = $this->db->query($query);

        $res = [];
        foreach( $st->getResultArray() as $r ){
            $id = (int)$r['idmotivo_tra'];
            if( !isset($res[$id]) ){
                $res[$id] = ['idmotivo_tra' => $id, 'mtr_codigo' => $r['mtr_codigo'], 'mtr_nombre' => $r['mtr_nombre'], 'rutas' => []];
            }
            if( $r['idbodega_origen'] !== null ){
                $res[$id]['rutas'][] = $r['idbodega_origen'].'>'.$r['idbodega_destino'];
            }
        }

        return $res;
    }

    //AUTOCOMPLETADO DE PIEZAS (codigo o descripcion), con la marca
    public function buscarPiezasTraslado($cri = ''){
        $like = $this->db->escapeLikeString($cri);

        $query = "select p.idpieza, p.pie_codigo, p.pie_desc, IFNULL(mk.marca,'') as marca
        from pieza p
        left join piezamarca mk on p.idmarca = mk.idmarca
        where (p.pie_codigo LIKE '%$like%' or p.pie_desc LIKE '%$like%')
        order by p.pie_codigo asc
        limit 30";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //CODIGOS Y DESCRIPCION DE PIEZAS POR ID: [idpieza => [pie_codigo, pie_desc]]
    public function getPiezasPorIds($ids = []){
        if( empty($ids) ) return [];

        $query = "select idpieza, pie_codigo, pie_desc from pieza where idpieza IN ?";

        $st = $this->db->query($query, [$ids]);

        $res = [];
        foreach( $st->getResultArray() as $r ){
            $res[(int)$r['idpieza']] = $r;
        }

        return $res;
    }

    //AUTOCOMPLETADO DE GUIAS PARA LA REFERENCIA (numero de guia o cliente)
    public function buscarGuiasTraslado($cri = ''){
        $like = $this->db->escapeLikeString($cri);

        $query = "select g.idguia, g.gui_nro, c.cli_nombrerazon as cliente
        from guia g
        inner join presupuesto pre on g.idpresupuesto = pre.idpresupuesto
        inner join cliente c on pre.idcliente = c.idcliente
        where g.gui_status in (2,3)
        and (g.gui_nro LIKE '%$like%' or c.cli_nombrerazon LIKE '%$like%')
        order by g.idguia desc
        limit 20";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //GUIA VALIDA PARA REFERENCIA (estados 2 y 3)
    public function getGuiaReferencia($idguia){
        $query = "select idguia, gui_nro from guia where idguia = ? and gui_status in (2,3)";

        $st = $this->db->query($query, [$idguia]);

        return $st->getRowArray();
    }

    //LA PIEZA (propia) FIGURA EN EL DETALLE DE SALIDA DE ESA GUIA
    public function verificarPiezaEnGuia($idguia, $idpieza){
        $query = "select count(*) as total from guia_salida_detalle
        where idguia = ? and idpieza = ? and dp_origen = 'propio'";

        $st = $this->db->query($query, [$idguia, $idpieza]);

        return intval($st->getRow()->total) > 0;
    }

    //BLOQUEAR FILAS DE PIEZAS (dentro de una transaccion) para que dos traslados no lean el mismo stock a la vez
    public function bloquearPiezas($ids = []){
        if( empty($ids) ) return [];

        $query = "select idpieza from pieza where idpieza IN ? order by idpieza asc for update";

        $st = $this->db->query($query, [$ids]);

        return $st->getResultArray();
    }

    //CABECERA DE UN TRASLADO
    public function getTraslado($idtraslado){
        $query = "select t.*, concat('TRA-',lpad(t.idtraslado,6,'0')) as numero,
            bo.bod_nombre as bodega_origen, bd.bod_nombre as bodega_destino,
            u.usu_usuario as creador, un.usu_usuario as anulador
        from traslado t
        inner join bodega bo on t.idbodega_origen = bo.idbodega
        inner join bodega bd on t.idbodega_destino = bd.idbodega
        left join usuario u on t.idusuario2 = u.idusuario
        left join usuario un on t.idusuario_anu = un.idusuario
        where t.idtraslado = ?";

        $st = $this->db->query($query, [$idtraslado]);

        return $st->getRowArray();
    }

    //CABECERA BLOQUEADA (usar dentro de una transaccion)
    public function getTrasladoParaActualizar($idtraslado){
        $query = "select t.*, concat('TRA-',lpad(t.idtraslado,6,'0')) as numero
        from traslado t
        where t.idtraslado = ?
        for update";

        $st = $this->db->query($query, [$idtraslado]);

        return $st->getRowArray();
    }

    //DETALLE DE UN TRASLADO
    public function getTrasladoDetalle($idtraslado){
        $query = "select d.idtraslado_det, d.idpieza, p.pie_codigo, p.pie_desc, IFNULL(mk.marca,'') as marca,
            d.trd_cantidad, d.idmotivo_tra, m.mtr_nombre, d.trd_interno, d.idguia, d.trd_guia_nro, d.trd_obs
        from traslado_detalle d
        inner join pieza p on d.idpieza = p.idpieza
        left join piezamarca mk on p.idmarca = mk.idmarca
        inner join motivo_traslado m on d.idmotivo_tra = m.idmotivo_tra
        where d.idtraslado = ?
        order by p.pie_codigo asc";

        $st = $this->db->query($query, [$idtraslado]);

        return $st->getResultArray();
    }

    //LISTADO DE TRASLADOS (por documento)
    public function getTraslados($desde, $hasta, $origen = 0, $destino = 0, $estado = '', $cri = ''){
        $binds = [$desde, $hasta];

        $query = "select t.idtraslado, concat('TRA-',lpad(t.idtraslado,6,'0')) as numero, t.tra_fecha, t.tra_estado, t.tra_obs,
            bo.bod_nombre as bodega_origen, bd.bod_nombre as bodega_destino, u.usu_usuario as creador,
            (select count(*) from traslado_detalle d where d.idtraslado = t.idtraslado) as piezas,
            (select IFNULL(sum(d.trd_cantidad),0) from traslado_detalle d where d.idtraslado = t.idtraslado) as unidades
        from traslado t
        inner join bodega bo on t.idbodega_origen = bo.idbodega
        inner join bodega bd on t.idbodega_destino = bd.idbodega
        left join usuario u on t.idusuario2 = u.idusuario
        where t.tra_fecha between ? and ?";

        if( $origen > 0 ){
            $query .= " and t.idbodega_origen = ?";
            $binds[] = $origen;
        }

        if( $destino > 0 ){
            $query .= " and t.idbodega_destino = ?";
            $binds[] = $destino;
        }

        if( $estado != '' ){
            $query .= " and t.tra_estado = ?";
            $binds[] = $estado;
        }

        if( $cri != '' ){
            $like = $this->db->escapeLikeString($cri);
            $query .= " and (concat('TRA-',lpad(t.idtraslado,6,'0')) LIKE '%$like%' or u.usu_usuario LIKE '%$like%' or t.tra_obs LIKE '%$like%')";
        }

        $query .= " order by t.idtraslado desc limit 500";

        $st = $this->db->query($query, $binds);

        return $st->getResultArray();
    }

    //STOCK POR BODEGA DE TODAS LAS PIEZAS (reporte). Operativo usa la formula unica de PiezaModel.
    public function getStockPorBodegas($cri = ''){
        $s    = model('PiezaModel')->sqlStock('p');
        $mant = PiezaModel::BODEGA_MANTENIMIENTO;
        $baja = PiezaModel::BODEGA_BAJA;
        $like = $this->db->escapeLikeString($cri);

        $query = "select p.idpieza, p.pie_codigo, p.pie_desc, p.pie_peso, IFNULL(mk.marca,'') as marca,
                IFNULL(concat(l.linea,' - ',l.lineadesc),'') as linea,
                IFNULL(concat(f.familia,' - ',f.familiadesc),'') as familia,
            {$s['actual']} as operativo,
            IFNULL((select sum(ms.mov_cantidad) from movimiento_stock ms where ms.idpieza = p.idpieza and ms.idbodega = $mant),0) as mantenimiento,
            {$s['en_obra']} as obra,
            IFNULL((select sum(ms.mov_cantidad) from movimiento_stock ms where ms.idpieza = p.idpieza and ms.idbodega = $baja),0) as baja,
            {$s['externo']} as proveedores
        from pieza p
        left join piezamarca mk on p.idmarca = mk.idmarca
        left join piezalinea l on p.idlinea = l.idlinea
        left join piezafamilia f on p.idfamilia = f.idfamilia
        where (p.pie_codigo LIKE '%$like%' or p.pie_desc LIKE '%$like%')
        order by p.pie_codigo asc";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //INSERTAR CABECERA (la fecha siempre es la del dia). Devuelve el id.
    public function insertarTraslado($fecha, $origen, $destino, $obs, $idusuario, $ip){
        $query = "insert into traslado
            (tra_fecha, idbodega_origen, idbodega_destino, tra_estado, tra_obs, idusuario2, tra_fechareg, tra_ip)
            values (?,?,?,'REGISTRADO',UPPER(?),?,now(),?)";

        $this->db->query($query, [$fecha, $origen, $destino, $obs, $idusuario, $ip]);

        return $this->db->insertID();
    }

    //INSERTAR UNA LINEA DEL DETALLE
    public function insertarTrasladoDetalle($idtraslado, $idpieza, $cantidad, $idmotivo, $interno, $idguia, $guiaNro, $obs){
        $query = "insert into traslado_detalle
            (idtraslado, idpieza, trd_cantidad, idmotivo_tra, trd_interno, idguia, trd_guia_nro, trd_obs)
            values (?,?,?,?,?,?,?,UPPER(?))";

        return $this->db->query($query, [$idtraslado, $idpieza, $cantidad, $idmotivo, $interno, $idguia, $guiaNro, $obs]);
    }

    //MOVIMIENTO DE STOCK (cantidad con signo: + entra, - sale)
    public function insertarMovimientoStock($idbodega, $idpieza, $tipo, $iddoc, $cantidad, $obs, $idusuario){
        $query = "insert into movimiento_stock
            (idbodega, idpieza, mov_tipo, mov_iddoc, mov_cantidad, mov_fecha, mov_obs, idusuario2, mov_fechareg)
            values (?,?,?,?,?,now(),?,?,now())";

        return $this->db->query($query, [$idbodega, $idpieza, $tipo, $iddoc, $cantidad, $obs, $idusuario]);
    }

    //ANULAR (solo REGISTRADO)
    public function anularTraslado($idtraslado, $idusuario, $motivo){
        $query = "update traslado set tra_estado='ANULADO', idusuario_anu=?, tra_fechaanu=now(), tra_motivoanu=UPPER(?)
        where idtraslado=? and tra_estado='REGISTRADO'";

        return $this->db->query($query, [$idusuario, $motivo, $idtraslado]);
    }

}