<?php

namespace App\Controllers;

class Traslado extends BaseController
{
    protected $modeloTraslado;
    protected $modeloPieza;
    protected $helpers = ['funciones'];

    public function __construct(){
        $this->modeloTraslado = model('TrasladoModel');
        $this->modeloPieza    = model('PiezaModel');
    }

    //LISTADO DE TRASLADOS (por documento)
    public function index(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']              = "Traslados Internos | ".help_nombreWeb();
        $data['trasladoLinkActive'] = 1;
        $data['bodegas']            = $this->modeloTraslado->getBodegasManualesCbo();

        return view('sistema/traslado/index', $data);
    }

    public function listarTraslados(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $fechaOk = '/^\d{4}-\d{2}-\d{2}$/';
            $desde   = trim($this->request->getVar('desde'));
            $hasta   = trim($this->request->getVar('hasta'));
            $origen  = intval($this->request->getVar('origen'));
            $destino = intval($this->request->getVar('destino'));
            $estado  = trim($this->request->getVar('estado'));
            $cri     = trim($this->request->getVar('cri'));

            if( !preg_match($fechaOk, $desde) ) $desde = date('Y-m-01');
            if( !preg_match($fechaOk, $hasta) ) $hasta = date('Y-m-d');
            if( !in_array($estado, ['REGISTRADO', 'ANULADO']) ) $estado = '';

            $data = [];
            foreach( $this->modeloTraslado->getTraslados($desde, $hasta, $origen, $destino, $estado, $cri) as $t ){
                $data[] = [
                    'id'       => (int)$t['idtraslado'],
                    'numero'   => $t['numero'],
                    'fecha'    => date('d/m/Y', strtotime($t['tra_fecha'])),
                    'origen'   => $t['bodega_origen'],
                    'destino'  => $t['bodega_destino'],
                    'piezas'   => (int)$t['piezas'],
                    'unidades' => (int)$t['unidades'],
                    'estado'   => $t['tra_estado'],
                    'creador'  => $t['creador'],
                    'obs'      => $t['tra_obs'],
                    'permisos' => ['anular' => ($this->esAdmin() && $t['tra_estado'] == 'REGISTRADO')],
                ];
            }

            return $this->response->setJson(['status' => 'ok', 'data' => $data]);
        }
    }

    //FORMULARIO NUEVO o FICHA DE UN TRASLADO (solo lectura)
    public function nuevoTraslado($idtraslado = 0){
        if( !session('idusuario') ) return redirect()->to('/');

        $idtraslado = intval($idtraslado);
        $traslado   = null;
        $detalle    = [];

        if( $idtraslado > 0 ){
            $traslado = $this->modeloTraslado->getTraslado($idtraslado);
            if( !$traslado ) return redirect()->to('traslados');

            $detalle = $this->modeloTraslado->getTrasladoDetalle($idtraslado);
        }

        $data['title']              = ($idtraslado > 0 ? 'Traslado Interno' : 'Registro de Traslados Internos').' | '.help_nombreWeb();
        $data['trasladoLinkActive'] = 1;
        $data['traslado']           = $traslado;
        $data['detalle']            = $detalle;
        $data['bodegas']            = $this->modeloTraslado->getBodegasManualesCbo();
        $data['motivos']            = array_values($this->modeloTraslado->getMotivosConRutas());
        $data['esAdmin']            = $this->esAdmin();
        $data['puedeAnular']        = ($traslado && $this->esAdmin() && $traslado['tra_estado'] == 'REGISTRADO');

        return view('sistema/traslado/nuevo', $data);
    }

    //Autocompletado (Select2) de piezas, con el stock de la bodega de salida
    public function buscarPiezas(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $cri    = trim($this->request->getVar('search'));
            $origen = intval($this->request->getVar('origen'));

            $pData = [];
            if( strlen($cri) >= 2 && $origen > 0 ){
                $piezas = $this->modeloTraslado->buscarPiezasTraslado($cri);

                $ids = [];
                foreach( $piezas as $p ) $ids[] = (int)$p['idpieza'];
                $stock = $this->stockBodega($ids, $origen);

                foreach( $piezas as $p ){
                    $idp = (int)$p['idpieza'];
                    $pData[] = [
                        'id'     => $idp,
                        'text'   => $p['pie_codigo'].' - '.$p['pie_desc'],
                        'codigo' => $p['pie_codigo'],
                        'desc'   => $p['pie_desc'],
                        'marca'  => $p['marca'],
                        'stock'  => isset($stock[$idp]) ? $stock[$idp] : 0,
                    ];
                }
            }

            return $this->response->setJson($pData);
        }
    }

    //Autocompletado (Select2) de la referencia: siempre ofrece INTERNO y las guias que coincidan
    public function buscarGuias(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $cri = trim($this->request->getVar('search'));

            $pData = [['id' => 'INTERNO', 'text' => 'INTERNO']];
            foreach( $this->modeloTraslado->buscarGuiasTraslado($cri) as $g ){
                $pData[] = [
                    'id'   => $g['idguia'],
                    'text' => 'GR '.$g['gui_nro'].' - '.$g['cliente'],
                ];
            }

            return $this->response->setJson($pData);
        }
    }

    //REGISTRAR: se aplica de inmediato (sin aprobacion)
    public function registrarTraslado(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $origen  = intval($this->request->getVar('idbodega_origen'));
            $destino = intval($this->request->getVar('idbodega_destino'));
            $obs     = trim($this->request->getVar('obs'));
            $items   = $this->request->getPost('items');

            $validation = \Config\Services::validation();

            $data = [
                'idbodega_origen'  => $origen,
                'idbodega_destino' => $destino,
                'obs'              => $obs,
            ];

            $rules = [
                'idbodega_origen' => [
                    'label' => 'Bodega de salida',
                    'rules' => 'required|is_natural_no_zero',
                    'errors' => [
                        'required'           => '* Seleccione la {field}.',
                        'is_natural_no_zero' => '* La {field} no es válida.'
                    ]
                ],
                'idbodega_destino' => [
                    'label' => 'Bodega de ingreso',
                    'rules' => 'required|is_natural_no_zero',
                    'errors' => [
                        'required'           => '* Seleccione la {field}.',
                        'is_natural_no_zero' => '* La {field} no es válida.'
                    ]
                ],
                'obs' => [
                    'label' => 'Observación',
                    'rules' => 'permit_empty|max_length[255]',
                    'errors' => [
                        'max_length' => '* La {field} no puede superar los 255 caracteres.'
                    ]
                ],
            ];

            $validation->setRules($rules);

            if (!$validation->run($data)) {
                return $this->response->setJson(['status' => 'error', 'errors' => $validation->getErrors()]);
            }

            //Solo bodegas que admiten movimientos manuales
            $manuales = [];
            foreach( $this->modeloTraslado->getBodegasManualesCbo() as $b ){
                $manuales[(int)$b['idbodega']] = $b['bod_nombre'];
            }
            if( !isset($manuales[$origen]) ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['idbodega_origen' => '* La bodega de salida no admite traslados.']]);
            }
            if( !isset($manuales[$destino]) ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['idbodega_destino' => '* La bodega de ingreso no admite traslados.']]);
            }
            if( $origen == $destino ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['idbodega_destino' => '* La bodega de ingreso debe ser distinta a la de salida.']]);
            }
            if( $origen == \App\Models\PiezaModel::BODEGA_BAJA ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['idbodega_origen' => '* Desde Baja no se pueden realizar traslados.']]);
            }
            if( $destino == \App\Models\PiezaModel::BODEGA_BAJA && !$this->esAdmin() ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['idbodega_destino' => '* Solo un Administrador puede enviar piezas a Baja.']]);
            }

            if( !is_array($items) || count($items) == 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['items' => '* Agregue al menos una pieza.']]);
            }

            //Validacion de cada linea
            $ids = [];
            foreach( $items as $it ){
                $ids[] = isset($it['idpieza']) ? intval($it['idpieza']) : 0;
            }
            $piezas  = $this->modeloTraslado->getPiezasPorIds($ids);
            $motivos = $this->modeloTraslado->getMotivosConRutas();
            $ruta    = $origen.'>'.$destino;

            $lineas  = [];
            $errores = [];
            $vistos  = [];
            $fila    = 0;

            foreach( $items as $it ){
                $fila++;
                $idpieza  = isset($it['idpieza']) ? intval($it['idpieza']) : 0;
                $cantidad = isset($it['cantidad']) ? trim((string)$it['cantidad']) : '';
                $idmotivo = isset($it['idmotivo']) ? intval($it['idmotivo']) : 0;
                $ref      = isset($it['ref']) ? trim((string)$it['ref']) : '';
                $obsLin   = isset($it['obs']) ? trim((string)$it['obs']) : '';

                if( !isset($piezas[$idpieza]) ){
                    $errores[] = "* Fila $fila: la pieza no existe.";
                    continue;
                }
                $cod = $piezas[$idpieza]['pie_codigo'];

                if( isset($vistos[$idpieza]) ){
                    $errores[] = "* Fila $fila ($cod): la pieza está repetida.";
                    continue;
                }
                $vistos[$idpieza] = true;

                if( $cantidad === '' || !ctype_digit($cantidad) || strlen($cantidad) > 7 || intval($cantidad) < 1 ){
                    $errores[] = "* Fila $fila ($cod): la cantidad debe ser un número entero mayor a 0.";
                    continue;
                }
                $cantidad = intval($cantidad);

                if( !isset($motivos[$idmotivo]) ){
                    $errores[] = "* Fila $fila ($cod): seleccione el motivo.";
                    continue;
                }
                if( !in_array($ruta, $motivos[$idmotivo]['rutas']) ){
                    $errores[] = "* Fila $fila ($cod): el motivo '".$motivos[$idmotivo]['mtr_nombre']."' no corresponde a este traslado.";
                    continue;
                }

                if( mb_strlen($obsLin) > 255 ){
                    $errores[] = "* Fila $fila ($cod): la observación no puede superar los 255 caracteres.";
                    continue;
                }

                //Referencia: INTERNO o una guia donde la pieza haya salido
                $interno = 0;
                $idguia  = null;
                $guiaNro = null;

                if( $ref === 'INTERNO' ){
                    $interno = 1;
                }elseif( $ref !== '' && ctype_digit($ref) ){
                    $guia = $this->modeloTraslado->getGuiaReferencia(intval($ref));
                    if( !$guia ){
                        $errores[] = "* Fila $fila ($cod): la guía de referencia no existe.";
                        continue;
                    }
                    if( !$this->modeloTraslado->verificarPiezaEnGuia($guia['idguia'], $idpieza) ){
                        $errores[] = "* Fila $fila ($cod): la pieza no figura en la guía ".$guia['gui_nro'].". Use INTERNO si no corresponde a una guía.";
                        continue;
                    }
                    $idguia  = (int)$guia['idguia'];
                    $guiaNro = $guia['gui_nro'];
                }else{
                    $errores[] = "* Fila $fila ($cod): seleccione la referencia (INTERNO o una guía).";
                    continue;
                }

                $lineas[] = [
                    'fila'     => $fila,
                    'idpieza'  => $idpieza,
                    'codigo'   => $cod,
                    'cantidad' => $cantidad,
                    'idmotivo' => $idmotivo,
                    'motivo'   => $motivos[$idmotivo]['mtr_nombre'],
                    'interno'  => $interno,
                    'idguia'   => $idguia,
                    'guiaNro'  => $guiaNro,
                    'obs'      => $obsLin !== '' ? $obsLin : null,
                ];
            }

            if( count($errores) > 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['items' => implode("\n", array_slice($errores, 0, 15))]]);
            }

            //Todo lo anterior no depende del stock. Desde aqui se bloquean las piezas y se lee el stock vigente.
            $db = \Config\Database::connect();
            $db->transStart();

            $this->modeloTraslado->bloquearPiezas($ids);
            $stock = $this->stockBodega($ids, $origen);

            foreach( $lineas as $l ){
                $disp = isset($stock[$l['idpieza']]) ? $stock[$l['idpieza']] : 0;
                if( $l['cantidad'] > $disp ){
                    $errores[] = "* Fila ".$l['fila']." (".$l['codigo']."): stock insuficiente en ".$manuales[$origen].". Se pidieron ".$l['cantidad']." y hay ".$disp.".";
                }
            }
            if( count($errores) > 0 ){
                $db->transRollback();
                return $this->response->setJson(['status' => 'error', 'errors' => ['items' => implode("\n", array_slice($errores, 0, 15))]]);
            }

            $idtraslado = $this->modeloTraslado->insertarTraslado(date('Y-m-d'), $origen, $destino, $obs !== '' ? $obs : null, session('idusuario'), $this->request->getIPAddress());
            $numero     = 'TRA-'.str_pad($idtraslado, 6, '0', STR_PAD_LEFT);

            foreach( $lineas as $l ){
                $this->modeloTraslado->insertarTrasladoDetalle($idtraslado, $l['idpieza'], $l['cantidad'], $l['idmotivo'], $l['interno'], $l['idguia'], $l['guiaNro'], $l['obs']);

                $refTxt = $l['interno'] == 1 ? 'INTERNO' : 'GR '.$l['guiaNro'];
                $obsMov = mb_substr($numero.' '.$l['motivo'].' '.$refTxt, 0, 255);

                //Sale de la bodega de salida y entra a la de ingreso
                $this->modeloTraslado->insertarMovimientoStock($origen,  $l['idpieza'], 'TRASLADO', $idtraslado, -$l['cantidad'], $obsMov, session('idusuario'));
                $this->modeloTraslado->insertarMovimientoStock($destino, $l['idpieza'], 'TRASLADO', $idtraslado,  $l['cantidad'], $obsMov, session('idusuario'));
            }

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->response->setJson(['status' => 'error', 'message' => 'No se pudo registrar el traslado. Intente nuevamente.']);
            }

            return $this->response->setJson(['status' => 'ok', 'message' => 'El traslado '.$numero.' se registró correctamente.', 'idtraslado' => $idtraslado]);
        }
    }

    //ANULAR: solo Administrador. Genera los movimientos contrarios.
    public function anularTraslado(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            if( !$this->esAdmin() ){
                return $this->jsonError('Solo un Administrador puede anular traslados.');
            }

            $idtraslado = intval($this->request->getVar('idtraslado'));
            $motivo     = trim($this->request->getVar('motivo'));

            if( mb_strlen($motivo) < 5 || mb_strlen($motivo) > 255 ){
                return $this->jsonError('Ingrese el motivo de la anulación (entre 5 y 255 caracteres).');
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $tra = $this->modeloTraslado->getTrasladoParaActualizar($idtraslado);
            if( !$tra ){
                $db->transRollback();
                return $this->jsonError('El traslado no existe.');
            }
            if( $tra['tra_estado'] != 'REGISTRADO' ){
                $db->transRollback();
                return $this->jsonError('El traslado ya fue anulado.');
            }

            $detalle = $this->modeloTraslado->getTrasladoDetalle($idtraslado);

            $ids = [];
            foreach( $detalle as $d ) $ids[] = (int)$d['idpieza'];

            $this->modeloTraslado->bloquearPiezas($ids);
            $stock = $this->stockBodega($ids, (int)$tra['idbodega_destino']);

            //Revertir resta stock a la bodega de ingreso: debe seguir habiendo esas unidades
            $problemas = [];
            foreach( $detalle as $d ){
                $disp = isset($stock[(int)$d['idpieza']]) ? $stock[(int)$d['idpieza']] : 0;
                if( $disp < (int)$d['trd_cantidad'] ){
                    $problemas[] = $d['pie_codigo'].' (se devolverían '.$d['trd_cantidad'].' y en la bodega de ingreso hay '.$disp.')';
                }
            }
            if( count($problemas) > 0 ){
                $db->transRollback();
                return $this->jsonError('No se puede anular: '.implode('; ', array_slice($problemas, 0, 10)).'.');
            }

            foreach( $detalle as $d ){
                $cant   = (int)$d['trd_cantidad'];
                $obsMov = mb_substr('ANULACION '.$tra['numero'].': '.$motivo, 0, 255);

                $this->modeloTraslado->insertarMovimientoStock($tra['idbodega_destino'], $d['idpieza'], 'TRASLADO', $idtraslado, -$cant, $obsMov, session('idusuario'));
                $this->modeloTraslado->insertarMovimientoStock($tra['idbodega_origen'],  $d['idpieza'], 'TRASLADO', $idtraslado,  $cant, $obsMov, session('idusuario'));
            }

            $this->modeloTraslado->anularTraslado($idtraslado, session('idusuario'), $motivo);

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->jsonError('No se pudo anular el traslado. Intente nuevamente.');
            }

            return $this->response->setJson(['status' => 'ok', 'message' => 'El traslado '.$tra['numero'].' fue anulado.']);
        }
    }

    // ----------------------------------------------------------------------------------
    // STOCK POR BODEGA (reporte de disponibilidad)
    // ----------------------------------------------------------------------------------
    public function stockBodegas(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']         = "Stock por Bodega | ".help_nombreWeb();
        $data['stockLinkActive'] = 1;

        return view('sistema/traslado/stock', $data);
    }

    public function listarStockBodegas(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $cri = trim($this->request->getVar('cri'));

            return $this->response->setJson(['status' => 'ok'] + $this->armarStockBodegas($cri));
        }
    }

    public function stockBodegasExcel(){
        if( !session('idusuario') ) return redirect()->to('/');

        $cri = trim($this->request->getVar('cri'));
        $r   = $this->armarStockBodegas($cri);

        $e = function($t){ return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };

        $tabla = '<meta charset="utf-8">
        <table>
            <tr><td colspan="10" style="font-weight:bold;color:#1F3864">ANDAMIOS ANDAR</td></tr>
            <tr><td colspan="10" style="font-weight:bold;color:#1F3864">STOCK POR BODEGA</td></tr>
            <tr><td colspan="10" style="font-weight:bold;color:#1F3864">Al '.date('d/m/Y H:i').'</td></tr>
            <tr><td colspan="10"></td></tr>
            <tr style="font-weight:bold;color:#1F3864;text-align:center">
                <th border="1">CODIGO</th><th border="1">PRODUCTO</th><th border="1">LINEA</th><th border="1">FAMILIA</th><th border="1">MARCA</th><th border="1">PESO UNIT. (KG)</th>
                <th border="1">OPERATIVO</th><th border="1">MANTENIMIENTO</th><th border="1">OBRA</th><th border="1">BAJA</th>
                <th border="1">TOTAL PROPIO</th><th border="1">PROVEEDORES</th>
            </tr>';

        foreach( $r['data'] as $f ){
            $tabla .= '<tr>
                <td border="1" style="mso-number-format:\'\@\'">'.$e($f['codigo']).'</td>
                <td border="1">'.$e($f['desc']).'</td>
                <td border="1">'.$e($f['linea']).'</td>
                <td border="1">'.$e($f['familia']).'</td>
                <td border="1">'.$e($f['marca']).'</td>
                <td border="1" align="right">'.$f['peso'].'</td>
                <td border="1" align="right">'.$f['operativo'].'</td>
                <td border="1" align="right">'.$f['mantenimiento'].'</td>
                <td border="1" align="right">'.$f['obra'].'</td>
                <td border="1" align="right">'.$f['baja'].'</td>
                <td border="1" align="right">'.$f['total'].'</td>
                <td border="1" align="right">'.$f['proveedores'].'</td>
            </tr>';
        }

        $t = $r['totales'];
        $tabla .= '<tr style="font-weight:bold">
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td border="1" align="right">TOTALES</td>
                <td border="1" align="right">'.$t['operativo'].'</td>
                <td border="1" align="right">'.$t['mantenimiento'].'</td>
                <td border="1" align="right">'.$t['obra'].'</td>
                <td border="1" align="right">'.$t['baja'].'</td>
                <td border="1" align="right">'.$t['total'].'</td>
                <td border="1" align="right">'.$t['proveedores'].'</td>
            </tr>
        </table>';

        $filename = 'stock_por_bodega_'.date('d-m-Y_His').'.xls';
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=$filename");

        echo $tabla;

        exit();
    }

    // ----------------------------------------------------------------------------------
    // AUXILIARES
    // ----------------------------------------------------------------------------------

    private function esAdmin(){
        return session('idtipousuario') == 1;
    }

    private function jsonError($mensaje){
        return $this->response->setJson(['status' => 'error', 'message' => $mensaje]);
    }

    //Stock de las piezas en una bodega: [idpieza => stock]
    private function stockBodega($ids, $idbodega){
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $res = [];
        foreach( $this->modeloPieza->listarStockBodega($ids, $idbodega) as $s ){
            $res[(int)$s['idpieza']] = (int)$s['stock'];
        }

        return $res;
    }

    //Filas y totales del stock por bodega. Total propio = Operativo + Mantenimiento + Obra + Baja
    private function armarStockBodegas($cri){
        $data = [];
        $tot  = ['operativo' => 0, 'mantenimiento' => 0, 'obra' => 0, 'baja' => 0, 'total' => 0, 'proveedores' => 0];

        foreach( $this->modeloTraslado->getStockPorBodegas($cri) as $r ){
            $op = (int)$r['operativo'];
            $ma = (int)$r['mantenimiento'];
            $ob = (int)$r['obra'];
            $ba = (int)$r['baja'];
            $pr = (int)$r['proveedores'];

            $data[] = [
                'idpieza'       => (int)$r['idpieza'],
                'codigo'        => $r['pie_codigo'],
                'desc'          => $r['pie_desc'],
                'linea'         => $r['linea'],
                'familia'       => $r['familia'],
                'marca'         => $r['marca'],
                'peso'          => number_format((float)$r['pie_peso'], 2, '.', ''),
                'operativo'     => $op,
                'mantenimiento' => $ma,
                'obra'          => $ob,
                'baja'          => $ba,
                'total'         => $op + $ma + $ob + $ba,
                'proveedores'   => $pr,
            ];

            $tot['operativo']     += $op;
            $tot['mantenimiento'] += $ma;
            $tot['obra']          += $ob;
            $tot['baja']          += $ba;
            $tot['total']         += $op + $ma + $ob + $ba;
            $tot['proveedores']   += $pr;
        }

        return ['data' => $data, 'totales' => $tot];
    }

}