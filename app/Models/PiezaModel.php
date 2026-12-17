<?php 
namespace App\Models;

use CodeIgniter\Model;

class PiezaModel extends Model{
    public function getPiezaPorCodigo($codigo){
        $query = "select * from pieza where pie_codigo=?";
        $st = $this->db->query($query, [$codigo]);

        return $st->getRowArray();
    }

    public function obtenerCorrelativoPorGrupo($idlinea, $idfamilia) {
        // 1. Buscar solo los correlativos usados en esa Línea y Familia específicas
        $query = "SELECT pie_correlativo FROM pieza WHERE idlinea = ? AND idfamilia = ?";
        $st = $this->db->query($query, [$idlinea, $idfamilia]);
        $existentes = $st->getResultArray();

        // 2. Extraer columna, convertir a enteros y mapear para búsqueda rápida
        $correlativos = array_map('intval', array_column($existentes, 'pie_correlativo'));
        $ocupados = array_flip($correlativos);

        // 3. Buscar el primer hueco libre del 001 al 999 para ese grupo
        for ($i = 1; $i <= 999; $i++) {
            if (!isset($ocupados[$i])) {
                //return str_pad((string)$i, 3, '0', STR_PAD_LEFT);
                return $i;
            }
        }
    }

    function generarCodigoGeneral($idlinea, $idfamilia, $correlativo = null) {
        $linea   = $this->getLinea($idlinea)['linea'];
        $familia = $this->getFamilia($idfamilia)['familia'];
        // 1. Formar el prefijo de 5 dígitos (Línea 2 + Familia 3)
        $prefijo = str_pad($linea, 2, '0', STR_PAD_LEFT) . str_pad($familia, 3, '0', STR_PAD_LEFT);

        // 2. Traer todos los códigos existentes que empiecen con ese prefijo (ej. '10300%')
        $query = "SELECT pie_codigo FROM pieza WHERE pie_codigo LIKE ?";
        $st = $this->db->query($query, [$prefijo . '%']);
        $codigosExistentes = $st->getResultArray();

        // 3. Extraer los últimos 3 dígitos de cada código y guardarlos como enteros ocupados
        $ocupados = [];
        foreach ($codigosExistentes as $cod) {
            $ultimosTres = (int) substr($cod['pie_codigo'], -3);
            $ocupados[$ultimosTres] = true;
        }

        // 4. Si el producto TIENE medida y ese número (ej. 200) está libre, lo usamos
        if ($correlativo !== null && $correlativo > 0) {
            if (!isset($ocupados[$correlativo])) {
                return $prefijo . str_pad((string)$correlativo, 3, '0', STR_PAD_LEFT);
            }
            // Si la medida YA estaba ocupada en ese grupo, pasa automáticamente 
            // al paso 5 para asignarle el primer correlativo libre y evitar duplicados
        }

        // 5. Si NO tiene medida (o si su medida ya estaba ocupada), buscar el primer hueco libre del 001 al 999
        for ($i = 1; $i <= 999; $i++) {
            if (!isset($ocupados[$i])) {
                return $prefijo . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            }
        }
    }

    public function getPieza($idpieza){//MODIFICAR MAS ADELANTE
        $query = "select idpieza, pie_codigo, pie_desc,pie_fechareg,pie_peso,pie_precio,pie_cant,
            idlinea, idfamilia, idmarca, pie_largo, pie_ancho, pie_alto, pie_espesor, pie_material, pie_certificacion, 
            pie_organismo, pie_procedencia, pie_um, pie_codbar, pie_imagen, pie_estado, pie_fechaupd, idusuario_upd, 
            pie_correlativo, pie_producto, pie_caract, pie_medida, pie_tipocorrelativo, pie_codproveedor 
        from pieza where idpieza = ?";

        $st = $this->db->query($query, [$idpieza]);

        return $st->getRowArray();
    }

    //ID de la bodega OPERATIVO (tabla bodega)
    const BODEGA_OPERATIVO     = 1;
    const BODEGA_MANTENIMIENTO = 2;
    const BODEGA_BAJA          = 5;

    /* ==================================================================================
       UNICA FUENTE DE VERDAD DEL STOCK
       Todas las consultas de stock deben usar estas expresiones. Si la regla de stock
       cambia, se cambia SOLO aqui.
       $alias = alias de la tabla pieza en la consulta que la usa.

       Stock actual (Operativo) = pie_cant (stock inicial)
                                  - (salidas propio - devoluciones propio)   [solo guias en estado 2 y 3]
                                  + movimientos manuales de Operativo        [movimiento_stock]
       ================================================================================== */
    public function sqlStock($alias = 'p'){
        $op = self::BODEGA_OPERATIVO;

        $salidasPropio = "IFNULL((SELECT SUM(gsd.cantidad_enviada) FROM guia_salida_detalle gsd INNER JOIN guia g ON g.idguia=gsd.idguia WHERE gsd.idpieza=$alias.idpieza AND gsd.dp_origen='propio' AND g.gui_status IN (2,3)),0)";
        $devueltoPropio = "IFNULL((SELECT SUM(gdd.cantidad_devuelta) FROM guia_devolucion_detalle gdd INNER JOIN guia g ON g.idguia=gdd.idguia WHERE gdd.idpieza=$alias.idpieza AND gdd.dp_origen='propio' AND g.gui_status IN (2,3)),0)";
        $salidasExterno = "IFNULL((SELECT SUM(gsd.cantidad_enviada) FROM guia_salida_detalle gsd INNER JOIN guia g ON g.idguia=gsd.idguia WHERE gsd.idpieza=$alias.idpieza AND gsd.dp_origen='externo' AND g.gui_status IN (2,3)),0)";
        $devueltoExterno = "IFNULL((SELECT SUM(gdd.cantidad_devuelta) FROM guia_devolucion_detalle gdd INNER JOIN guia g ON g.idguia=gdd.idguia WHERE gdd.idpieza=$alias.idpieza AND gdd.dp_origen='externo' AND g.gui_status IN (2,3)),0)";
        $manual = "IFNULL((SELECT SUM(ms.mov_cantidad) FROM movimiento_stock ms WHERE ms.idpieza=$alias.idpieza AND ms.idbodega=$op),0)";

        return [
            'en_obra' => "($salidasPropio - $devueltoPropio)",   //propio que esta en obra
            'externo' => "($salidasExterno - $devueltoExterno)", //de proveedores, en obra
            'manual'  => "($manual)",                            //compras, traslados, ajustes, bajas en Operativo
            'actual'  => "($alias.pie_cant - ($salidasPropio - $devueltoPropio) + $manual)",
        ];
    }

    //STOCK DE UNA BODEGA POR PIEZA: devuelve [idpieza, stock]
    //Operativo usa la formula completa (guias + movimientos). Mantenimiento y Baja solo tienen movimientos manuales.
    public function listarStockBodega($idsPiezas = [], $idbodega = 1){
        if( empty($idsPiezas) ) return [];

        if( (int)$idbodega === self::BODEGA_OPERATIVO ){
            $res = [];
            foreach( $this->listarStockDePiezas($idsPiezas) as $r ){
                $res[] = ['idpieza' => $r['idpieza'], 'stock' => (int)$r['stock_actual_real']];
            }
            return $res;
        }

        $query = "SELECT p.idpieza, IFNULL(SUM(ms.mov_cantidad),0) AS stock
                  FROM pieza p
                  LEFT JOIN movimiento_stock ms ON ms.idpieza = p.idpieza AND ms.idbodega = ?
                  WHERE p.idpieza IN ?
                  GROUP BY p.idpieza";

        $st = $this->db->query($query, [(int)$idbodega, $idsPiezas]);

        return $st->getResultArray();
    }

    //VERIFICAR SI LA PIEZA YA TIENE MOVIMIENTOS (guias, devoluciones o movimientos manuales)
    public function verificarPiezaTieneMovimientos($idpieza){
        $query = "select (
            (select count(*) from guia_salida_detalle where idpieza=?) +
            (select count(*) from guia_devolucion_detalle where idpieza=?) +
            (select count(*) from movimiento_stock where idpieza=?)
        ) as total";

        $st = $this->db->query($query, [$idpieza, $idpieza, $idpieza]);

        return intval($st->getRow()->total) > 0;
    }

    public function listarStockDePiezas($idsPiezas = []) {
        // Si por alguna razón el array llega vacío, evitamos lanzar un error de sintaxis en el IN de SQL
        if (empty($idsPiezas)) {
            return [];
        }

        $s = $this->sqlStock('p');

        $query = "SELECT
                        p.idpieza,
                        p.pie_cant AS stock_inicial,
                        {$s['en_obra']} AS stock_alquilado,
                        {$s['manual']} AS stock_manual,
                        {$s['actual']} AS stock_actual_real
                    FROM pieza p
                    WHERE p.idpieza IN ?";

        // Se ejecuta pasando el array limpio con tu estructura original
        $st = $this->db->query($query, [$idsPiezas]);
        return $st->getResultArray();
    }

    public function getPiezasAjax($cri = ''){
        $sql = $cri != '' ? " and (pie_codigo LIKE '%" . $this->db->escapeLikeString($cri) . "%' or pie_desc LIKE '%" . $this->db->escapeLikeString($cri) . "%') " : '';
        $s = $this->sqlStock('p');

        $query = "SELECT 
            p.idpieza,
            p.pie_codigo,
            p.pie_desc,
            p.pie_peso,
            p.pie_precio,
            p.pie_fechareg,
            p.pie_cant AS cantidad_inicial,
            p.pie_cant AS stock_inicial,
            p.idlinea, p.idfamilia, p.idmarca, p.pie_largo, p.pie_ancho, p.pie_alto, p.pie_espesor, p.pie_material, p.pie_certificacion, 
            p.pie_organismo, p.pie_procedencia, p.pie_um, p.pie_codbar, p.pie_imagen, p.pie_estado, p.pie_fechaupd, p.idusuario_upd, 
            p.pie_correlativo, p.pie_producto, p.pie_caract, p.pie_medida, p.pie_tipocorrelativo, p.pie_codproveedor,
            p.pie_fechaupd,usu.usu_usuario as creador, usu2.usu_usuario as modificador,
            mk.marca,l.lineadesc,f.familiadesc,
            
            {$s['en_obra']} AS stock_en_obra,
            {$s['externo']} AS stock_alquilado_externo,
            {$s['actual']} AS stock_actual_real

        FROM pieza p 
        inner join usuario usu on p.idusuario2=usu.idusuario 
        left join usuario usu2 on p.idusuario_upd=usu2.idusuario 
        left join piezamarca mk on p.idmarca = mk.idmarca 
        left join piezalinea l on p.idlinea=l.idlinea
        left join piezafamilia f on p.idfamilia=f.idfamilia
        WHERE p.idpieza IS NOT NULL $sql
        ORDER BY p.idpieza DESC";

        $st = $this->db->query($query);

        return $st->getResultArray();
    }

    //OBSOLETO: usa calcularStock() sobre presupuesto.pre_piezas (logica antigua). No usar: el stock vigente es sqlStock().
    public function getPiezas($desde, $hasta, $cri = '', $campo = 'pie_desc', $order = 'ASC'){//MODIFICAR MAS ADELANTE
        $sql = $cri != '' ? " and (pie_codigo LIKE '%" . $this->db->escapeLikeString($cri) . "%' or pie_desc LIKE '%" . $this->db->escapeLikeString($cri) . "%') " : '';

        $query = "select idpieza, pie_codigo, pie_desc,pie_fechareg,pie_peso,pie_precio,pie_cant,
        ifnull(( select sum(calcularStock(pre_piezas, idpieza, 'st_sale')) from presupuesto where pre_status in(2,3) ), 0) as salidas,
        ifnull(( select sum(calcularStock(pre_piezas, idpieza, 'ingresa')) from presupuesto where pre_status in(3) ), 0) as entradas,
        (
            pie_cant + 
            ifnull(( select sum(calcularStock(pre_piezas, idpieza, 'ingresa')) from presupuesto where pre_status in(3) ), 0) - 
            ifnull(( select sum(calcularStock(pre_piezas, idpieza, 'st_sale')) from presupuesto where pre_status in(2,3) ), 0)
        ) as stockActual
        from pieza 
        where idpieza is not null $sql order by $campo $order
        limit ?,?";

        $st = $this->db->query($query, [$desde, $hasta]);

        return $st->getResultArray();
    }

    public function getPiezasCount($cri = ''){
        $sql = $cri != '' ? " and (pie_codigo LIKE '%" . $this->db->escapeLikeString($cri) . "%' or pie_desc LIKE '%" . $this->db->escapeLikeString($cri) . "%') " : '';

        $query = "select count(idpieza) as total 
        from pieza where idpieza is not null $sql";

        $st = $this->db->query($query);

        return $st->getRowArray();
    }

    public function insertarPieza(
        $codigo,$desc,$peso,$precio,$cantidad,$idusuario2,$linea,$familia,$marca,
        $correlativo,$tcorrelativo,$producto,$caract,$medida,$umedida,$largo,$ancho,$alto,$espesor,
        $material,$certificacion,$organismo,$procedencia,$codbarra,$estado,$codproveedor
    ){
        $query = "insert into pieza(pie_codigo,pie_desc,pie_peso,pie_precio,pie_cant,idusuario2,pie_fechareg,
            idlinea,idfamilia,idmarca,pie_correlativo,pie_tipocorrelativo,pie_producto,pie_caract,pie_medida,pie_um,pie_largo,pie_ancho,pie_alto,pie_espesor,
            pie_material,pie_certificacion,pie_organismo,pie_procedencia,pie_codbar,pie_estado,pie_codproveedor) 
        values(?,?,?,?,?,?,now(), ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $st = $this->db->query($query, [
            $codigo,$desc,$peso,$precio,$cantidad,$idusuario2,
            $linea,$familia,$marca,$correlativo,$tcorrelativo,$producto,$caract,$medida,$umedida,$largo,$ancho,$alto,$espesor,
            $material,$certificacion,$organismo,$procedencia,$codbarra,$estado,$codproveedor
        ]);

        return $this->db->insertID();
    }

    public function updateRutaImagenPieza($ruta, $idpieza){
        $query = "update pieza set pie_imagen=? where idpieza=?";
        $st = $this->db->query($query, [
            $ruta,$idpieza
        ]);

        return $st;
    }

    public function modificarPieza(
        $codigo,$desc,$peso,$precio,$cantidad,$idpieza, $linea,$familia,$marca,
        $correlativo,$tcorrelativo,$producto,$caract,$medida,$umedida,$largo,$ancho,$alto,$espesor,
        $material,$certificacion,$organismo,$procedencia,$codbarra,$estado,$codproveedor,$idusuario
    ){
        $query = "update pieza set pie_codigo=?,pie_desc=?,pie_peso=?,pie_precio=?,pie_cant=?,
            idlinea=?,idfamilia=?,idmarca=?,pie_correlativo=?,pie_tipocorrelativo=?,pie_producto=?,pie_caract=?,pie_medida=?,pie_um=?,
            pie_largo=?,pie_ancho=?,pie_alto=?,pie_espesor=?,
            pie_material=?,pie_certificacion=?,pie_organismo=?,pie_procedencia=?,pie_codbar=?,pie_estado=?,pie_codproveedor=?,idusuario_upd=?,pie_fechaupd=now()        
            where idpieza=?";
        $st = $this->db->query($query, [
            $codigo,$desc,$peso,$precio,$cantidad, $linea,$familia,$marca,
            $correlativo,$tcorrelativo,$producto,$caract,$medida,$umedida,$largo,$ancho,$alto,$espesor,
            $material,$certificacion,$organismo,$procedencia,$codbarra,$estado,$codproveedor,$idusuario,         
            $idpieza
        ]);

        return $st;
    }

    //VERIFICAR SI TIENE REGISTRO EN TABLAS(detalle_torre) EL USUARIO A ELIMINAR
    public function verificarPieTieneRegEnTablas($idpieza, $tabla){
        $query = "select count(idpieza) as total from $tabla where idpieza=?";
        $st = $this->db->query($query, [$idpieza]);

        return $st->getRowArray();
    }

    public function eliminarPieza($idpieza){
        $query = "delete from pieza where idpieza = ?";
        $st = $this->db->query($query, [$idpieza]);

        return $st;
    }


    //LINEAS FAMILIAS MARCAS
    //LINEAS
    public function getLineas(){
        $query = "select * from piezalinea";
        $st = $this->db->query($query);

        return $st->getResultArray();
    }
    public function getLinea($idlinea){
        $query = "select * from piezalinea where idlinea=?";
        $st = $this->db->query($query, [$idlinea]);

        return $st->getRowArray();
    }
    public function insertarLinea($data){
        $query = "insert into piezalinea(linea,lineadesc,idusuario2) values(?,upper(?),?)";
        $st = $this->db->query($query, [
            $data['linea'], $data['desclinea'], $data['idusuario']
        ]);

        return $st;
    }
    public function modificarLinea($data, $idlinea){
        $query = "update piezalinea set linea=?,lineadesc=? where idlinea=?";
        $st = $this->db->query($query, [
            $data['linea'], $data['desclinea'], $idlinea
        ]);

        return $st;
    }
    public function verificarLineaTieneRegEnTablas($id, $tabla){
        $query = "select count(idlinea) as total from $tabla where idlinea=?";
        $st = $this->db->query($query, [$id]);

        return $st->getRowArray();
    }
    public function eliminarLinea($id){
        $query = "delete from piezalinea where idlinea = ?";
        $st = $this->db->query($query, [
            $id
        ]);

        return $st;
    }

    //FAMILIAS
    public function getFamilias(){
        $query = "select * from piezafamilia";
        $st = $this->db->query($query);

        return $st->getResultArray();
    }
    public function getFamilia($idfamilia){
        $query = "select * from piezafamilia where idfamilia=?";
        $st = $this->db->query($query, [$idfamilia]);

        return $st->getRowArray();
    }
    public function insertarFamilia($data){
        $query = "insert into piezafamilia(familia,familiadesc,idusuario2) values(?,upper(?),?)";
        $st = $this->db->query($query, [
            $data['familia'], $data['descfamilia'], $data['idusuario']
        ]);

        return $st;
    }
    public function modificarFamilia($data, $idfamilia){
        $query = "update piezafamilia set familia=?,familiadesc=? where idfamilia=?";
        $st = $this->db->query($query, [
            $data['familia'], $data['descfamilia'], $idfamilia
        ]);

        return $st;
    }
    public function verificarFamiliaTieneRegEnTablas($id, $tabla){
        $query = "select count(idfamilia) as total from $tabla where idfamilia=?";
        $st = $this->db->query($query, [$id]);

        return $st->getRowArray();
    }
    public function eliminarFamilia($id){
        $query = "delete from piezafamilia where idfamilia = ?";
        $st = $this->db->query($query, [
            $id
        ]);

        return $st;
    }

    //MARCAS
    public function getMarcas(){
        $query = "select * from piezamarca";
        $st = $this->db->query($query);

        return $st->getResultArray();
    }
    public function getMarca($idmarca){
        $query = "select * from piezamarca where idmarca=?";
        $st = $this->db->query($query, [$idmarca]);

        return $st->getRowArray();
    }
    public function insertarMarca($data){
        $query = "insert into piezamarca(marca,abrev,idusuario2) values(upper(?),upper(?),?)";
        $st = $this->db->query($query, [
            $data['marca'], $data['abrev'], $data['idusuario']
        ]);

        return $st;
    }
    public function modificarMarca($data, $idmarca){
        $query = "update piezamarca set marca=?, abrev=? where idmarca=?";
        $st = $this->db->query($query, [
            $data['marca'], $data['abrev'], $idmarca
        ]);

        return $st;
    }
    public function verificarMarcaTieneRegEnTablas($id, $tabla){
        $query = "select count(idmarca) as total from $tabla where idmarca=?";
        $st = $this->db->query($query, [$id]);

        return $st->getRowArray();
    }
    public function eliminarMarca($id){
        $query = "delete from piezamarca where idmarca = ?";
        $st = $this->db->query($query, [
            $id
        ]);

        return $st;
    }


}