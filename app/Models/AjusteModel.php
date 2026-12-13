<?php 
namespace App\Models;

use CodeIgniter\Model;

class AjusteModel extends Model{

    //COMBO DE BODEGAS que admiten ajustes (las de movimientos manuales: Operativo, Mantenimiento y Baja)
    public function getBodegasAjusteCbo(){
        $query = "select idbodega, bod_codigo, bod_nombre from bodega where bod_manual = 1 order by bod_orden asc";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //COMBO DE MOTIVOS ACTIVOS
    public function getMotivosCbo(){
        $query = "select idmotivo, mot_codigo, mot_nombre, mot_signo, mot_sustento
        from motivo_ajuste
        where mot_estado = 1
        order by idmotivo asc";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //AUTOCOMPLETADO DE PIEZAS (codigo o descripcion)
    public function buscarPiezasAjuste($cri = ''){
        $like = $this->db->escapeLikeString($cri);

        $query = "select p.idpieza, p.pie_codigo, p.pie_desc
        from pieza p
        where (p.pie_codigo LIKE '%$like%' or p.pie_desc LIKE '%$like%')
        order by p.pie_codigo asc
        limit 30";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //TODAS LAS PIEZAS (para cargar el listado de un inventario general)
    public function getPiezasTodas(){
        $query = "select p.idpieza, p.pie_codigo, p.pie_desc
        from pieza p
        order by p.pie_codigo asc";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //CODIGOS DE PIEZAS (para mensajes de error)
    public function getCodigosPiezas($ids = []){
        if( empty($ids) ) return [];

        $query = "select idpieza, pie_codigo from pieza where idpieza IN ?";

        $st = $this->db->query($query, [$ids]);

        $res = [];
        foreach( $st->getResultArray() as $r ){
            $res[(int)$r['idpieza']] = $r['pie_codigo'];
        }

        return $res;
    }

    //CABECERA DE UN AJUSTE
    public function getAjuste($idajuste){
        $query = "select a.*, concat('AJU-',lpad(a.idajuste,6,'0')) as numero,
            b.bod_nombre,
            u.usu_usuario as creador, ua.usu_usuario as aplicador, un.usu_usuario as anulador
        from ajuste_inventario a
        inner join bodega b on a.idbodega=b.idbodega
        left join usuario u on a.idusuario2=u.idusuario
        left join usuario ua on a.idusuario_apl=ua.idusuario
        left join usuario un on a.idusuario_anu=un.idusuario
        where a.idajuste = ?";

        $st = $this->db->query($query, [$idajuste]);

        return $st->getRowArray();
    }

    //CABECERA BLOQUEADA (usar dentro de una transaccion)
    public function getAjusteParaActualizar($idajuste){
        $query = "select a.*, concat('AJU-',lpad(a.idajuste,6,'0')) as numero
        from ajuste_inventario a
        where a.idajuste = ?
        for update";

        $st = $this->db->query($query, [$idajuste]);

        return $st->getRowArray();
    }

    //DETALLE DE UN AJUSTE
    public function getAjusteDetalle($idajuste){
        $query = "select d.idajuste_det, d.idpieza, p.pie_codigo, p.pie_desc,
            d.ajd_stock_sistema, d.ajd_conteo, d.ajd_diferencia, d.ajd_estado,
            d.idmotivo, m.mot_nombre, d.ajd_obs
        from ajuste_inventario_detalle d
        inner join pieza p on d.idpieza=p.idpieza
        left join motivo_ajuste m on d.idmotivo=m.idmotivo
        where d.idajuste = ?
        order by p.pie_codigo asc";

        $st = $this->db->query($query, [$idajuste]);

        return $st->getResultArray();
    }

    //LISTADO DE AJUSTES. $idusuario > 0 limita a los registrados por ese usuario (perfil Operador)
    public function getAjustes($desde, $hasta, $estado = '', $cri = '', $idusuario = 0){
        $binds = [$desde, $hasta];

        $query = "select a.idajuste, concat('AJU-',lpad(a.idajuste,6,'0')) as numero,
            a.aju_fecha, a.aju_alcance, a.aju_modalidad, a.aju_estado, a.aju_obs, a.idusuario2,
            b.bod_nombre, u.usu_usuario as creador,
            (select count(*) from ajuste_inventario_detalle d where d.idajuste=a.idajuste) as items,
            (select count(*) from ajuste_inventario_detalle d where d.idajuste=a.idajuste and d.ajd_diferencia<>0) as con_diferencia
        from ajuste_inventario a
        inner join bodega b on a.idbodega=b.idbodega
        left join usuario u on a.idusuario2=u.idusuario
        where a.aju_fecha between ? and ?";

        if( $estado != '' ){
            $query .= " and a.aju_estado = ?";
            $binds[] = $estado;
        }

        if( $idusuario > 0 ){
            $query .= " and a.idusuario2 = ?";
            $binds[] = $idusuario;
        }

        if( $cri != '' ){
            $like = $this->db->escapeLikeString($cri);
            $query .= " and (concat('AJU-',lpad(a.idajuste,6,'0')) LIKE '%$like%' or u.usu_usuario LIKE '%$like%' or a.aju_obs LIKE '%$like%')";
        }

        $query .= " order by a.idajuste desc limit 500";

        $st = $this->db->query($query, $binds);

        return $st->getResultArray();
    }

    //LINEAS PARA EL REPORTE EXCEL (una fila por pieza contada)
    public function getAjustesDetalleReporte($desde, $hasta, $estado = '', $idusuario = 0){
        $binds = [$desde, $hasta];

        $query = "select a.aju_fecha, concat('AJU-',lpad(a.idajuste,6,'0')) as numero,
            p.pie_codigo, p.pie_desc, b.bod_nombre, a.aju_alcance, a.aju_modalidad, a.aju_estado,
            m.mot_nombre, d.ajd_stock_sistema, d.ajd_conteo, d.ajd_diferencia, d.ajd_estado, d.ajd_obs,
            u.usu_usuario as creador
        from ajuste_inventario_detalle d
        inner join ajuste_inventario a on d.idajuste=a.idajuste
        inner join pieza p on d.idpieza=p.idpieza
        inner join bodega b on a.idbodega=b.idbodega
        left join motivo_ajuste m on d.idmotivo=m.idmotivo
        left join usuario u on a.idusuario2=u.idusuario
        where a.aju_fecha between ? and ?";

        if( $estado != '' ){
            $query .= " and a.aju_estado = ?";
            $binds[] = $estado;
        }

        if( $idusuario > 0 ){
            $query .= " and a.idusuario2 = ?";
            $binds[] = $idusuario;
        }

        $query .= " order by a.aju_fecha asc, a.idajuste asc, p.pie_codigo asc";

        $st = $this->db->query($query, $binds);

        return $st->getResultArray();
    }

    //INSERTAR CABECERA (nace siempre como BORRADOR). Devuelve el id.
    public function insertarAjuste($fecha, $idbodega, $alcance, $modalidad, $obs, $idusuario, $ip){
        $query = "insert into ajuste_inventario
            (aju_fecha, idbodega, aju_alcance, aju_modalidad, aju_estado, aju_obs, idusuario2, aju_fechareg, aju_ip)
            values (?,?,?,?,'BORRADOR',UPPER(?),?,now(),?)";

        $this->db->query($query, [$fecha, $idbodega, $alcance, $modalidad, $obs, $idusuario, $ip]);

        return $this->db->insertID();
    }

    //MODIFICAR CABECERA (solo BORRADOR)
    public function modificarAjuste($idajuste, $fecha, $alcance, $modalidad, $obs){
        $query = "update ajuste_inventario set aju_fecha=?, aju_alcance=?, aju_modalidad=?, aju_obs=UPPER(?)
        where idajuste=? and aju_estado='BORRADOR'";

        return $this->db->query($query, [$fecha, $alcance, $modalidad, $obs, $idajuste]);
    }

    //LIMPIAR EL DETALLE DE UN BORRADOR (se vuelve a insertar completo al guardar)
    public function eliminarDetalleAjuste($idajuste){
        $query = "delete from ajuste_inventario_detalle where idajuste = ?";

        return $this->db->query($query, [$idajuste]);
    }

    //INSERTAR UNA LINEA DEL DETALLE
    public function insertarAjusteDetalle($idajuste, $idpieza, $stock, $conteo, $dif, $estado, $idmotivo, $obs){
        $query = "insert into ajuste_inventario_detalle
            (idajuste, idpieza, ajd_stock_sistema, ajd_conteo, ajd_diferencia, ajd_estado, idmotivo, ajd_obs)
            values (?,?,?,?,?,?,?,UPPER(?))";

        return $this->db->query($query, [$idajuste, $idpieza, $stock, $conteo, $dif, $estado, $idmotivo, $obs]);
    }

    //MOVIMIENTO DE STOCK (cantidad con signo: + entra, - sale)
    public function insertarMovimientoStock($idbodega, $idpieza, $tipo, $iddoc, $cantidad, $obs, $idusuario){
        $query = "insert into movimiento_stock
            (idbodega, idpieza, mov_tipo, mov_iddoc, mov_cantidad, mov_fecha, mov_obs, idusuario2, mov_fechareg)
            values (?,?,?,?,?,now(),?,?,now())";

        return $this->db->query($query, [$idbodega, $idpieza, $tipo, $iddoc, $cantidad, $obs, $idusuario]);
    }

    //PASAR BORRADOR A APLICADO
    public function aplicarAjuste($idajuste, $idusuario){
        $query = "update ajuste_inventario set aju_estado='APLICADO', idusuario_apl=?, aju_fechaapl=now()
        where idajuste=? and aju_estado='BORRADOR'";

        return $this->db->query($query, [$idusuario, $idajuste]);
    }

    //ANULAR (BORRADOR o APLICADO)
    public function anularAjuste($idajuste, $idusuario, $motivo){
        $query = "update ajuste_inventario set aju_estado='ANULADO', idusuario_anu=?, aju_fechaanu=now(), aju_motivoanu=UPPER(?)
        where idajuste=? and aju_estado in ('BORRADOR','APLICADO')";

        return $this->db->query($query, [$idusuario, $motivo, $idajuste]);
    }

}