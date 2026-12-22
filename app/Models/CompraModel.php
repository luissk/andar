<?php 
namespace App\Models;

use CodeIgniter\Model;

class CompraModel extends Model{

    // ----------------------------------------------------------------------------------
    // PROVEEDORES Y PIEZAS (buscadores)
    // ----------------------------------------------------------------------------------
    public function getProveedor($idproveedor){
        $query = "select idproveedor, pro_razon, pro_ruc from proveedor where idproveedor = ?";

        $st = $this->db->query($query, [$idproveedor]);

        return $st->getRowArray();
    }

    public function buscarProveedores($cri = ''){
        $like = $this->db->escapeLikeString($cri);

        $query = "select idproveedor, pro_razon, pro_ruc
        from proveedor
        where (pro_razon LIKE '%$like%' or pro_ruc LIKE '%$like%')
        order by pro_razon asc
        limit 30";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    public function buscarPiezasCompra($cri = ''){
        $like = $this->db->escapeLikeString($cri);

        $query = "select p.idpieza, p.pie_codigo, p.pie_desc, p.pie_precio,
            IFNULL(concat(l.linea,' - ',l.lineadesc),'') as linea,
            IFNULL(concat(f.familia,' - ',f.familiadesc),'') as familia,
            IFNULL(mk.marca,'') as marca
        from pieza p
        left join piezalinea l on p.idlinea = l.idlinea
        left join piezafamilia f on p.idfamilia = f.idfamilia
        left join piezamarca mk on p.idmarca = mk.idmarca
        where (p.pie_codigo LIKE '%$like%' or p.pie_desc LIKE '%$like%')
        order by p.pie_codigo asc
        limit 30";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //CODIGO Y DESCRIPCION DE PIEZAS POR ID: [idpieza => fila]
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

    // ----------------------------------------------------------------------------------
    // BLOQUEOS (dentro de una transaccion)
    // ----------------------------------------------------------------------------------
    //Un solo registro de compras a la vez por proveedor: evita duplicar el mismo documento
    public function bloquearProveedor($idproveedor){
        $query = "select idproveedor from proveedor where idproveedor = ? for update";

        $st = $this->db->query($query, [$idproveedor]);

        return $st->getRowArray();
    }

    public function bloquearPiezas($ids = []){
        if( empty($ids) ) return [];

        $query = "select idpieza from pieza where idpieza IN ? order by idpieza asc for update";

        $st = $this->db->query($query, [$ids]);

        return $st->getResultArray();
    }

    // ----------------------------------------------------------------------------------
    // CONSULTAS DE COMPRAS
    // ----------------------------------------------------------------------------------
    public function getCompra($idcompra){
        $query = "select c.*, concat('COM-',lpad(c.idcompra,6,'0')) as codigo,
            p.pro_razon, p.pro_ruc, b.bod_codigo, b.bod_nombre,
            u.usu_usuario as creador, ua.usu_usuario as anulador,
            uf.usu_usuario as vinculador, up.usu_usuario as preciador
        from compra c
        inner join proveedor p on c.idproveedor = p.idproveedor
        inner join bodega b on c.idbodega = b.idbodega
        left join usuario u on c.idusuario2 = u.idusuario
        left join usuario ua on c.idusuario_anu = ua.idusuario
        left join usuario uf on c.idusuario_fac = uf.idusuario
        left join usuario up on c.idusuario_pre = up.idusuario
        where c.idcompra = ?";

        $st = $this->db->query($query, [$idcompra]);

        return $st->getRowArray();
    }

    //CABECERA BLOQUEADA (usar dentro de una transaccion)
    public function getCompraParaActualizar($idcompra){
        $query = "select c.*, concat('COM-',lpad(c.idcompra,6,'0')) as codigo
        from compra c
        where c.idcompra = ?
        for update";

        $st = $this->db->query($query, [$idcompra]);

        return $st->getRowArray();
    }

    public function getCompraDetalle($idcompra){
        $query = "select d.idcompra_det, d.idcompra, d.idpieza, p.pie_codigo, p.pie_desc, p.pie_precio,
            IFNULL(concat(l.linea,' - ',l.lineadesc),'') as linea,
            IFNULL(concat(f.familia,' - ',f.familiadesc),'') as familia,
            IFNULL(mk.marca,'') as marca,
            d.cmd_cantidad, d.cmd_precio, d.cmd_igv_tasa, d.cmd_precio_sin_igv, d.cmd_actualiza, d.cmd_actualizo, d.cmd_precio_ant
        from compra_detalle d
        inner join pieza p on d.idpieza = p.idpieza
        left join piezalinea l on p.idlinea = l.idlinea
        left join piezafamilia f on p.idfamilia = f.idfamilia
        left join piezamarca mk on p.idmarca = mk.idmarca
        where d.idcompra = ?
        order by p.pie_codigo asc";

        $st = $this->db->query($query, [$idcompra]);

        return $st->getResultArray();
    }

    //LISTADO DE COMPRAS (por documento). Filtra por la fecha del documento.
    public function getCompras($desde, $hasta, $tipodoc = '', $estado = '', $cri = ''){
        $binds = [$desde, $hasta];

        $query = "select c.idcompra, concat('COM-',lpad(c.idcompra,6,'0')) as codigo, c.com_fecha, c.com_tipodoc,
            c.com_serie, c.com_numero, c.com_origen, c.com_estado, c.com_fac_serie, c.com_fac_numero,
            p.pro_razon, u.usu_usuario as creador,
            (select count(*) from compra_detalle d where d.idcompra = c.idcompra) as piezas,
            (select IFNULL(sum(d.cmd_cantidad),0) from compra_detalle d where d.idcompra = c.idcompra) as unidades
        from compra c
        inner join proveedor p on c.idproveedor = p.idproveedor
        left join usuario u on c.idusuario2 = u.idusuario
        where c.com_fecha between ? and ?";

        if( $tipodoc != '' ){
            $query .= " and c.com_tipodoc = ?";
            $binds[] = $tipodoc;
        }

        if( $estado != '' ){
            $query .= " and c.com_estado = ?";
            $binds[] = $estado;
        }

        if( $cri != '' ){
            $like = $this->db->escapeLikeString($cri);
            $query .= " and (concat('COM-',lpad(c.idcompra,6,'0')) LIKE '%$like%' or c.com_serie LIKE '%$like%' or c.com_numero LIKE '%$like%'
                or concat(c.com_serie,'-',c.com_numero) LIKE '%$like%' or p.pro_razon LIKE '%$like%' or u.usu_usuario LIKE '%$like%')";
        }

        $query .= " order by c.idcompra desc limit 500";

        $st = $this->db->query($query, $binds);

        return $st->getResultArray();
    }

    //COMPRA REGISTRADA CON EL MISMO DOCUMENTO (proveedor + tipo + serie + numero)
    public function getCompraPorDocumento($idproveedor, $tipodoc, $serie, $numero){
        $query = "select idcompra, concat('COM-',lpad(idcompra,6,'0')) as codigo
        from compra
        where idproveedor = ? and com_tipodoc = ? and com_serie = ? and com_numero = ? and com_estado = 'REGISTRADO'
        limit 1";

        $st = $this->db->query($query, [$idproveedor, $tipodoc, $serie, $numero]);

        return $st->getRowArray();
    }

    //COMPRA A LA QUE YA ESTA VINCULADA UNA FACTURA DEL PROVEEDOR
    public function getCompraPorFacturaVinculada($idproveedor, $serie, $numero){
        $query = "select idcompra, concat('COM-',lpad(idcompra,6,'0')) as codigo
        from compra
        where idproveedor = ? and com_fac_serie = ? and com_fac_numero = ? and com_estado = 'REGISTRADO'
        limit 1";

        $st = $this->db->query($query, [$idproveedor, $serie, $numero]);

        return $st->getRowArray();
    }

    // ----------------------------------------------------------------------------------
    // REGISTRO
    // ----------------------------------------------------------------------------------
    public function insertarCompra($fecha, $tipodoc, $serie, $numero, $idproveedor, $origen, $idbodega, $actualiza, $obs, $idusuario, $ip){
        $query = "insert into compra
            (com_fecha, com_tipodoc, com_serie, com_numero, idproveedor, com_origen, idbodega, com_actualiza_precio, com_obs, com_estado, idusuario2, com_fechareg, com_ip)
            values (?,?,?,?,?,?,?,?,UPPER(?),'REGISTRADO',?,now(),?)";

        $this->db->query($query, [$fecha, $tipodoc, $serie, $numero, $idproveedor, $origen, $idbodega, $actualiza, $obs, $idusuario, $ip]);

        return $this->db->insertID();
    }

    public function insertarCompraDetalle($idcompra, $idpieza, $cantidad, $precio, $tasa, $sinIgv, $actualiza = 1){
        $query = "insert into compra_detalle
            (idcompra, idpieza, cmd_cantidad, cmd_precio, cmd_igv_tasa, cmd_precio_sin_igv, cmd_actualiza)
            values (?,?,?,?,?,?,?)";

        return $this->db->query($query, [$idcompra, $idpieza, $cantidad, $precio, $tasa, $sinIgv, $actualiza]);
    }

    //MOVIMIENTO DE STOCK (cantidad con signo: + entra, - sale)
    public function insertarMovimientoStock($idbodega, $idpieza, $tipo, $iddoc, $cantidad, $obs, $idusuario){
        $query = "insert into movimiento_stock
            (idbodega, idpieza, mov_tipo, mov_iddoc, mov_cantidad, mov_fecha, mov_obs, idusuario2, mov_fechareg)
            values (?,?,?,?,?,now(),?,?,now())";

        return $this->db->query($query, [$idbodega, $idpieza, $tipo, $iddoc, $cantidad, $obs, $idusuario]);
    }

    // ----------------------------------------------------------------------------------
    // PRECIOS
    // ----------------------------------------------------------------------------------
    public function modificarPrecioDetalle($idcompra_det, $precio, $tasa, $sinIgv, $actualiza = 1){
        $query = "update compra_detalle set cmd_precio = ?, cmd_igv_tasa = ?, cmd_precio_sin_igv = ?, cmd_actualiza = ? where idcompra_det = ?";

        return $this->db->query($query, [$precio, $tasa, $sinIgv, $actualiza, $idcompra_det]);
    }

    public function marcarPrecioAplicado($idcompra_det, $actualizo, $precioAnt){
        $query = "update compra_detalle set cmd_actualizo = ?, cmd_precio_ant = ? where idcompra_det = ?";

        return $this->db->query($query, [$actualizo, $precioAnt, $idcompra_det]);
    }

    public function marcarPrecioCompra($idcompra, $actualiza, $idusuario){
        $query = "update compra set com_actualiza_precio = ?, idusuario_pre = ?, com_fechapre = now() where idcompra = ?";

        return $this->db->query($query, [$actualiza, $idusuario, $idcompra]);
    }

    //PRECIO DE LISTA ACTUAL DE LA PIEZA (decimal como texto, por ejemplo '43.03')
    public function getPrecioPieza($idpieza){
        $query = "select pie_precio from pieza where idpieza = ?";

        $st = $this->db->query($query, [$idpieza]);
        $r  = $st->getRowArray();

        return $r ? $r['pie_precio'] : null;
    }

    public function actualizarPrecioPieza($idpieza, $precio, $idusuario){
        $query = "update pieza set pie_precio = ?, idusuario_upd = ?, pie_fechaupd = now() where idpieza = ?";

        return $this->db->query($query, [$precio, $idusuario, $idpieza]);
    }

    //ULTIMA COMPRA (por fecha del documento) REGISTRADA Y CON PRECIO PARA UNA PIEZA. Devuelve idcompra o 0.
    public function getUltimaCompraConPrecio($idpieza){
        $query = "select c.idcompra
        from compra c
        inner join compra_detalle d on d.idcompra = c.idcompra
        where d.idpieza = ? and c.com_estado = 'REGISTRADO' and d.cmd_precio is not null
        order by c.com_fecha desc, c.idcompra desc
        limit 1";

        $st = $this->db->query($query, [$idpieza]);
        $r  = $st->getRowArray();

        return $r ? (int)$r['idcompra'] : 0;
    }

    // ----------------------------------------------------------------------------------
    // FACTURA VINCULADA Y ANULACION
    // ----------------------------------------------------------------------------------
    public function vincularFactura($idcompra, $serie, $numero, $fecha, $idusuario){
        $query = "update compra set com_fac_serie = ?, com_fac_numero = ?, com_fac_fecha = ?, idusuario_fac = ?, com_fac_fechareg = now()
        where idcompra = ? and com_estado = 'REGISTRADO' and com_fac_serie is null";

        return $this->db->query($query, [$serie, $numero, $fecha, $idusuario, $idcompra]);
    }

    public function anularCompra($idcompra, $idusuario, $motivo){
        $query = "update compra set com_estado = 'ANULADO', idusuario_anu = ?, com_fechaanu = now(), com_motivoanu = UPPER(?)
        where idcompra = ? and com_estado = 'REGISTRADO'";

        return $this->db->query($query, [$idusuario, $motivo, $idcompra]);
    }

    // ----------------------------------------------------------------------------------
    // REPORTE 1: INGRESOS POR COMPRA (una fila por pieza; solo compras registradas)
    // ----------------------------------------------------------------------------------
    public function getIngresosReporte($desde, $hasta){
        $query = "select c.com_fecha, c.com_tipodoc, c.com_serie, c.com_numero, c.com_origen, c.com_fac_serie, c.com_fac_numero, b.bod_codigo,
            p.pie_codigo, p.pie_desc, d.cmd_cantidad, d.cmd_precio, d.cmd_precio_sin_igv,
            IFNULL(concat(l.linea,' - ',l.lineadesc),'') as linea,
            IFNULL(concat(f.familia,' - ',f.familiadesc),'') as familia,
            IFNULL(mk.marca,'') as marca,
            pr.pro_razon
        from compra_detalle d
        inner join compra c on d.idcompra = c.idcompra
        inner join bodega b on c.idbodega = b.idbodega
        inner join proveedor pr on c.idproveedor = pr.idproveedor
        inner join pieza p on d.idpieza = p.idpieza
        left join piezalinea l on p.idlinea = l.idlinea
        left join piezafamilia f on p.idfamilia = f.idfamilia
        left join piezamarca mk on p.idmarca = mk.idmarca
        where c.com_estado = 'REGISTRADO' and c.com_fecha between ? and ?
        order by c.com_fecha asc, c.idcompra asc, p.pie_codigo asc";

        $st = $this->db->query($query, [$desde, $hasta]);

        return $st->getResultArray();
    }

}