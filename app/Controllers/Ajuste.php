<?php

namespace App\Controllers;

class Ajuste extends BaseController
{
    protected $modeloAjuste;
    protected $modeloPieza;
    protected $helpers = ['funciones'];

    //true = quien registro el ajuste NO puede aplicarlo (doble control). Activar cuando existan mas usuarios Administrador.
    private $dobleControl = false;

    private $alcances    = ['ANUAL', 'CICLICO', 'SELECTIVO'];
    private $modalidades = ['PROGRAMADO', 'INOPINADO'];

    public function __construct(){
        $this->modeloAjuste = model('AjusteModel');
        $this->modeloPieza  = model('PiezaModel');
    }

    //LISTADO DE AJUSTES
    public function index(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']            = "Ajuste de Inventarios | ".help_nombreWeb();
        $data['ajusteLinkActive'] = 1;

        return view('sistema/ajuste/index', $data);
    }

    public function listarAjustes(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $fechaOk = '/^\d{4}-\d{2}-\d{2}$/';
            $desde   = trim($this->request->getVar('desde'));
            $hasta   = trim($this->request->getVar('hasta'));
            $estado  = trim($this->request->getVar('estado'));
            $cri     = trim($this->request->getVar('cri'));

            if( !preg_match($fechaOk, $desde) ) $desde = date('Y-m-01');
            if( !preg_match($fechaOk, $hasta) ) $hasta = date('Y-m-d');
            if( !in_array($estado, ['BORRADOR', 'APLICADO', 'ANULADO']) ) $estado = '';

            //El Operador solo ve los ajustes que el registro
            $idusuario = $this->esAdmin() ? 0 : intval(session('idusuario'));

            $data = [];
            foreach( $this->modeloAjuste->getAjustes($desde, $hasta, $estado, $cri, $idusuario) as $a ){
                $data[] = [
                    'id'         => (int)$a['idajuste'],
                    'numero'     => $a['numero'],
                    'fecha'      => date('d/m/Y', strtotime($a['aju_fecha'])),
                    'bodega'     => $a['bod_nombre'],
                    'alcance'    => $a['aju_alcance'],
                    'modalidad'  => $a['aju_modalidad'],
                    'estado'     => $a['aju_estado'],
                    'items'      => (int)$a['items'],
                    'con_dif'    => (int)$a['con_diferencia'],
                    'creador'    => $a['creador'],
                    'obs'        => $a['aju_obs'],
                    'permisos'   => $this->permisos($a),
                ];
            }

            return $this->response->setJson(['status' => 'ok', 'data' => $data]);
        }
    }

    //FORMULARIO (nuevo, editar borrador o ver en solo lectura)
    public function nuevoAjuste($idajuste = 0){
        if( !session('idusuario') ) return redirect()->to('/');

        $idajuste = intval($idajuste);
        $ajuste   = null;
        $filas    = [];

        $permisos    = ['ver' => true, 'editar' => true, 'aplicar' => false, 'anular' => false];
        $soloLectura = false;

        if( $idajuste > 0 ){
            $ajuste = $this->modeloAjuste->getAjuste($idajuste);
            if( !$ajuste ) return redirect()->to('ajustes');

            $permisos = $this->permisos($ajuste);
            if( !$permisos['ver'] ) return redirect()->to('ajustes');

            $soloLectura = !$permisos['editar'];

            $detalle = $this->modeloAjuste->getAjusteDetalle($idajuste);

            //Si todavia se puede editar, se muestra el stock actual (el guardado puede estar desactualizado)
            $stockVivo = [];
            if( !$soloLectura ){
                $ids = [];
                foreach( $detalle as $d ) $ids[] = (int)$d['idpieza'];
                $stockVivo = $this->stockPorPieza($ids, (int)$ajuste['idbodega']);
            }

            foreach( $detalle as $d ){
                $idp = (int)$d['idpieza'];
                $filas[] = [
                    'idpieza'  => $idp,
                    'codigo'   => $d['pie_codigo'],
                    'desc'     => $d['pie_desc'],
                    'stock'    => $soloLectura ? (int)$d['ajd_stock_sistema'] : (isset($stockVivo[$idp]) ? $stockVivo[$idp] : 0),
                    'conteo'   => (int)$d['ajd_conteo'],
                    'idmotivo' => $d['idmotivo'] ? (int)$d['idmotivo'] : '',
                    'obs'      => $d['ajd_obs'] ? $d['ajd_obs'] : '',
                ];
            }
        }

        $data['title']            = ($idajuste > 0 ? 'Ajuste de Inventario' : 'Nuevo Ajuste de Inventario').' | '.help_nombreWeb();
        $data['ajusteLinkActive'] = 1;
        $data['ajuste']           = $ajuste;
        $data['permisos']         = $permisos;
        $data['soloLectura']      = $soloLectura;
        $data['bodegas']          = $this->modeloAjuste->getBodegasAjusteCbo();
        $data['motivos']          = $this->modeloAjuste->getMotivosCbo();
        $data['filas']            = $filas;
        $data['alcances']         = $this->alcances;
        $data['modalidades']      = $this->modalidades;

        return view('sistema/ajuste/nuevo', $data);
    }

    //Autocompletado (Select2): codigo o descripcion, con el stock actual
    public function buscarPiezas(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $cri = trim($this->request->getVar('search'));

            $pData = [];
            if( strlen($cri) >= 2 ){
                $piezas = $this->modeloAjuste->buscarPiezasAjuste($cri);

                $ids = [];
                foreach( $piezas as $p ) $ids[] = (int)$p['idpieza'];
                $stock = $this->stockPorPieza($ids, $this->bodegaParam());

                foreach( $piezas as $p ){
                    $idp = (int)$p['idpieza'];
                    $pData[] = [
                        'id'     => $idp,
                        'text'   => $p['pie_codigo'].' - '.$p['pie_desc'],
                        'codigo' => $p['pie_codigo'],
                        'desc'   => $p['pie_desc'],
                        'stock'  => isset($stock[$idp]) ? $stock[$idp] : 0,
                    ];
                }
            }

            return $this->response->setJson($pData);
        }
    }

    //Todas las piezas con su stock actual (para un inventario general)
    public function todasPiezas(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $piezas = $this->modeloAjuste->getPiezasTodas();

            $ids = [];
            foreach( $piezas as $p ) $ids[] = (int)$p['idpieza'];
            $stock = $this->stockPorPieza($ids, $this->bodegaParam());

            $data = [];
            foreach( $piezas as $p ){
                $idp = (int)$p['idpieza'];
                $data[] = [
                    'idpieza' => $idp,
                    'codigo'  => $p['pie_codigo'],
                    'desc'    => $p['pie_desc'],
                    'stock'   => isset($stock[$idp]) ? $stock[$idp] : 0,
                ];
            }

            return $this->response->setJson(['status' => 'ok', 'data' => $data]);
        }
    }

    //GUARDAR COMO BORRADOR (nuevo o edicion)
    public function registrarAjuste(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $idajuste  = intval($this->request->getVar('idajuste'));
            $fecha     = trim($this->request->getVar('fecha'));
            $idbodega  = intval($this->request->getVar('idbodega'));
            $alcance   = trim($this->request->getVar('alcance'));
            $modalidad = trim($this->request->getVar('modalidad'));
            $obs       = trim($this->request->getVar('obs'));
            $items     = $this->request->getPost('items');

            $validation = \Config\Services::validation();

            $data = [
                'fecha'     => $fecha,
                'idbodega'  => $idbodega,
                'alcance'   => $alcance,
                'modalidad' => $modalidad,
                'obs'       => $obs,
            ];

            $rules = [
                'fecha' => [
                    'label' => 'Fecha',
                    'rules' => 'required|valid_date[Y-m-d]',
                    'errors' => [
                        'required'   => '* La {field} es requerida.',
                        'valid_date' => '* La {field} no es válida.'
                    ]
                ],
                'idbodega' => [
                    'label' => 'Bodega',
                    'rules' => 'required|is_natural_no_zero',
                    'errors' => [
                        'required'           => '* Seleccione una {field}.',
                        'is_natural_no_zero' => '* La {field} no es válida.'
                    ]
                ],
                'alcance' => [
                    'label' => 'Alcance',
                    'rules' => 'required|in_list[ANUAL,CICLICO,SELECTIVO]',
                    'errors' => [
                        'required' => '* Seleccione el {field}.',
                        'in_list'  => '* El {field} no es válido.'
                    ]
                ],
                'modalidad' => [
                    'label' => 'Modalidad',
                    'rules' => 'required|in_list[PROGRAMADO,INOPINADO]',
                    'errors' => [
                        'required' => '* Seleccione la {field}.',
                        'in_list'  => '* La {field} no es válida.'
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

            if( $fecha > date('Y-m-d') ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['fecha' => '* La fecha del conteo no puede ser futura.']]);
            }

            //La bodega debe admitir ajustes (movimientos manuales)
            $bodegasOk = [];
            foreach( $this->modeloAjuste->getBodegasAjusteCbo() as $b ){
                $bodegasOk[(int)$b['idbodega']] = true;
            }
            if( !isset($bodegasOk[$idbodega]) ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['idbodega' => '* La bodega seleccionada no admite ajustes.']]);
            }

            //Un ajuste ya creado no cambia de bodega: su stock se calculo con la bodega original
            if( $idajuste > 0 ){
                $previo = $this->modeloAjuste->getAjuste($idajuste);
                if( $previo && (int)$previo['idbodega'] != $idbodega ){
                    return $this->response->setJson(['status' => 'error', 'errors' => ['idbodega' => '* La bodega de un ajuste existente no se puede cambiar. Cree otro ajuste.']]);
                }
            }

            //Detalle: solo viajan las piezas que se contaron
            if( !is_array($items) || count($items) == 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['items' => '* Agregue al menos una pieza con su conteo.']]);
            }

            //Stock actual de cada pieza (calculado por el servidor, nunca viene del navegador)
            $ids = [];
            foreach( $items as $it ){
                $ids[] = isset($it['idpieza']) ? intval($it['idpieza']) : 0;
            }
            $stock   = $this->stockPorPieza($ids, $idbodega);
            $codigos = $this->modeloAjuste->getCodigosPiezas($ids);

            $motivos = [];
            foreach( $this->modeloAjuste->getMotivosCbo() as $m ){
                $motivos[(int)$m['idmotivo']] = $m;
            }

            $lineas  = [];
            $errores = [];
            $vistos  = [];
            $fila    = 0;

            foreach( $items as $it ){
                $fila++;
                $idpieza  = isset($it['idpieza']) ? intval($it['idpieza']) : 0;
                $conteo   = isset($it['conteo']) ? trim((string)$it['conteo']) : '';
                $idmotivo = isset($it['idmotivo']) ? intval($it['idmotivo']) : 0;
                $obsLin   = isset($it['obs']) ? trim((string)$it['obs']) : '';
                $cod      = isset($codigos[$idpieza]) ? $codigos[$idpieza] : '#'.$idpieza;

                if( !isset($codigos[$idpieza]) ){
                    $errores[] = "* Fila $fila: la pieza no existe.";
                    continue;
                }
                if( isset($vistos[$idpieza]) ){
                    $errores[] = "* Fila $fila ($cod): la pieza está repetida.";
                    continue;
                }
                $vistos[$idpieza] = true;

                if( $conteo === '' || !ctype_digit($conteo) || strlen($conteo) > 7 ){
                    $errores[] = "* Fila $fila ($cod): el conteo debe ser un número entero mayor o igual a 0.";
                    continue;
                }
                $conteo = intval($conteo);

                if( mb_strlen($obsLin) > 255 ){
                    $errores[] = "* Fila $fila ($cod): la observación no puede superar los 255 caracteres.";
                    continue;
                }

                $stockSis = isset($stock[$idpieza]) ? $stock[$idpieza] : 0;
                $dif      = $conteo - $stockSis;
                $estado   = $dif < 0 ? 'FALTANTE' : ($dif > 0 ? 'SOBRANTE' : 'CONFORME');

                if( $dif == 0 ){
                    $idmotivo = 0;//sin diferencia no hay motivo
                }else{
                    if( !isset($motivos[$idmotivo]) ){
                        $errores[] = "* Fila $fila ($cod): seleccione el motivo de la diferencia.";
                        continue;
                    }
                    $mot = $motivos[$idmotivo];

                    if( ($dif < 0 && $mot['mot_signo'] == 'POSITIVO') || ($dif > 0 && $mot['mot_signo'] == 'NEGATIVO') ){
                        $errores[] = "* Fila $fila ($cod): el motivo '".$mot['mot_nombre']."' no corresponde a un ".strtolower($estado).".";
                        continue;
                    }
                    if( $mot['mot_sustento'] == 1 && $obsLin === '' ){
                        $errores[] = "* Fila $fila ($cod): el motivo '".$mot['mot_nombre']."' exige una observación.";
                        continue;
                    }
                }

                $lineas[] = [
                    'idpieza'  => $idpieza,
                    'stock'    => $stockSis,
                    'conteo'   => $conteo,
                    'dif'      => $dif,
                    'estado'   => $estado,
                    'idmotivo' => $idmotivo > 0 ? $idmotivo : null,
                    'obs'      => $obsLin !== '' ? $obsLin : null,
                ];
            }

            if( count($errores) > 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['items' => implode("\n", array_slice($errores, 0, 15))]]);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            if( $idajuste > 0 ){
                $aju = $this->modeloAjuste->getAjusteParaActualizar($idajuste);
                if( !$aju ){
                    $db->transRollback();
                    return $this->response->setJson(['status' => 'error', 'message' => 'El ajuste no existe.']);
                }
                $perm = $this->permisos($aju);
                if( !$perm['editar'] ){
                    $db->transRollback();
                    return $this->response->setJson(['status' => 'error', 'message' => 'Este ajuste ya no se puede modificar o no tiene permiso.']);
                }

                $this->modeloAjuste->modificarAjuste($idajuste, $fecha, $alcance, $modalidad, $obs !== '' ? $obs : null);
                $this->modeloAjuste->eliminarDetalleAjuste($idajuste);
            }else{
                $idajuste = $this->modeloAjuste->insertarAjuste($fecha, $idbodega, $alcance, $modalidad, $obs !== '' ? $obs : null, session('idusuario'), $this->request->getIPAddress());
            }

            foreach( $lineas as $l ){
                $this->modeloAjuste->insertarAjusteDetalle($idajuste, $l['idpieza'], $l['stock'], $l['conteo'], $l['dif'], $l['estado'], $l['idmotivo'], $l['obs']);
            }

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->response->setJson(['status' => 'error', 'message' => 'No se pudo guardar el ajuste. Intente nuevamente.']);
            }

            return $this->response->setJson(['status' => 'ok', 'message' => 'El ajuste se guardó como borrador.', 'idajuste' => $idajuste]);
        }
    }

    //APLICAR: genera los movimientos de stock. Solo Administrador.
    public function aplicarAjuste(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $idajuste = intval($this->request->getVar('idajuste'));

            $db = \Config\Database::connect();
            $db->transStart();

            //Se bloquea la cabecera para que nadie la modifique ni la aplique al mismo tiempo
            $aju = $this->modeloAjuste->getAjusteParaActualizar($idajuste);
            if( !$aju ){
                $db->transRollback();
                return $this->jsonError('El ajuste no existe.');
            }

            $perm = $this->permisos($aju);
            if( !$perm['aplicar'] ){
                $db->transRollback();
                return $this->jsonError('No tiene permiso para aplicar este ajuste o ya no está en borrador.');
            }

            $detalle = $this->modeloAjuste->getAjusteDetalle($idajuste);
            if( count($detalle) == 0 ){
                $db->transRollback();
                return $this->jsonError('El ajuste no tiene piezas.');
            }

            //El stock de cada pieza debe seguir igual al que se uso al contar
            $ids = [];
            foreach( $detalle as $d ) $ids[] = (int)$d['idpieza'];
            $stock = $this->stockPorPieza($ids, (int)$aju['idbodega']);

            $cambiaron = [];
            foreach( $detalle as $d ){
                $actual = isset($stock[(int)$d['idpieza']]) ? $stock[(int)$d['idpieza']] : 0;
                if( $actual != (int)$d['ajd_stock_sistema'] ){
                    $cambiaron[] = $d['pie_codigo'].' (registrado '.$d['ajd_stock_sistema'].', actual '.$actual.')';
                }
            }
            if( count($cambiaron) > 0 ){
                $db->transRollback();
                $msj = 'El stock cambió desde que se guardó el conteo en: '.implode('; ', array_slice($cambiaron, 0, 10));
                if( count($cambiaron) > 10 ) $msj .= ' y '.(count($cambiaron) - 10).' más';
                $msj .= '. Abra el borrador, vuelva a contar esas piezas y guarde de nuevo.';
                return $this->jsonError($msj);
            }

            foreach( $detalle as $d ){
                $dif = (int)$d['ajd_diferencia'];
                if( $dif != 0 ){
                    $obsMov = mb_substr($aju['numero'].' '.($d['mot_nombre'] ? $d['mot_nombre'] : ''), 0, 255);
                    $this->modeloAjuste->insertarMovimientoStock($aju['idbodega'], $d['idpieza'], 'AJUSTE', $idajuste, $dif, $obsMov, session('idusuario'));
                }
            }

            $this->modeloAjuste->aplicarAjuste($idajuste, session('idusuario'));

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->jsonError('No se pudo aplicar el ajuste. Intente nuevamente.');
            }

            return $this->response->setJson(['status' => 'ok', 'message' => 'El ajuste '.$aju['numero'].' se aplicó correctamente.']);
        }
    }

    //ANULAR: un borrador se anula sin mas; uno aplicado se revierte con movimientos de signo contrario
    public function anularAjuste(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $idajuste = intval($this->request->getVar('idajuste'));
            $motivo   = trim($this->request->getVar('motivo'));

            if( mb_strlen($motivo) < 5 || mb_strlen($motivo) > 255 ){
                return $this->jsonError('Ingrese el motivo de la anulación (entre 5 y 255 caracteres).');
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $aju = $this->modeloAjuste->getAjusteParaActualizar($idajuste);
            if( !$aju ){
                $db->transRollback();
                return $this->jsonError('El ajuste no existe.');
            }

            $perm = $this->permisos($aju);
            if( !$perm['anular'] ){
                $db->transRollback();
                return $this->jsonError('No tiene permiso para anular este ajuste.');
            }

            if( $aju['aju_estado'] == 'APLICADO' ){
                $detalle = $this->modeloAjuste->getAjusteDetalle($idajuste);

                $ids = [];
                foreach( $detalle as $d ) $ids[] = (int)$d['idpieza'];
                $stock = $this->stockPorPieza($ids, (int)$aju['idbodega']);

                //Revertir un sobrante resta stock: no puede quedar negativo
                $problemas = [];
                foreach( $detalle as $d ){
                    $dif    = (int)$d['ajd_diferencia'];
                    $actual = isset($stock[(int)$d['idpieza']]) ? $stock[(int)$d['idpieza']] : 0;
                    if( $dif != 0 && ($actual - $dif) < 0 ){
                        $problemas[] = $d['pie_codigo'].' (stock actual '.$actual.', se restarían '.$dif.')';
                    }
                }
                if( count($problemas) > 0 ){
                    $db->transRollback();
                    return $this->jsonError('No se puede anular: el stock actual no permite revertir '.implode('; ', array_slice($problemas, 0, 10)).'.');
                }

                foreach( $detalle as $d ){
                    $dif = (int)$d['ajd_diferencia'];
                    if( $dif != 0 ){
                        $obsMov = mb_substr('ANULACION '.$aju['numero'].': '.$motivo, 0, 255);
                        $this->modeloAjuste->insertarMovimientoStock($aju['idbodega'], $d['idpieza'], 'AJUSTE', $idajuste, -$dif, $obsMov, session('idusuario'));
                    }
                }
            }

            $this->modeloAjuste->anularAjuste($idajuste, session('idusuario'), $motivo);

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->jsonError('No se pudo anular el ajuste. Intente nuevamente.');
            }

            return $this->response->setJson(['status' => 'ok', 'message' => 'El ajuste '.$aju['numero'].' fue anulado.']);
        }
    }

    //REPORTE EXCEL: una fila por pieza contada
    public function ajustesExcel(){
        if( !session('idusuario') ) return redirect()->to('/');

        $fechaOk = '/^\d{4}-\d{2}-\d{2}$/';
        $desde   = trim($this->request->getVar('desde'));
        $hasta   = trim($this->request->getVar('hasta'));
        $estado  = trim($this->request->getVar('estado'));

        if( !preg_match($fechaOk, $desde) || !preg_match($fechaOk, $hasta) || $desde > $hasta ){
            return redirect()->to('ajustes');
        }
        if( !in_array($estado, ['BORRADOR', 'APLICADO', 'ANULADO']) ) $estado = '';

        $idusuario = $this->esAdmin() ? 0 : intval(session('idusuario'));
        $filas     = $this->modeloAjuste->getAjustesDetalleReporte($desde, $hasta, $estado, $idusuario);

        $e = function($t){ return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };

        $tabla = '<meta charset="utf-8">
        <table>
            <tr><td colspan="13" style="font-weight:bold;color:#1F3864">ANDAMIOS ANDAR</td></tr>
            <tr><td colspan="13" style="font-weight:bold;color:#1F3864">REPORTE DE AJUSTE DE INVENTARIO</td></tr>
            <tr><td colspan="13" style="font-weight:bold;color:#1F3864">Del '.date('d/m/Y', strtotime($desde)).' al '.date('d/m/Y', strtotime($hasta)).($estado != '' ? ' | Estado: '.$estado : '').'</td></tr>
            <tr><td colspan="13"></td></tr>
            <tr style="font-weight:bold;color:#1F3864;text-align:center">
                <th border="1">FECHA</th><th border="1">N° AJUSTE</th><th border="1">CODIGO</th><th border="1">DESCRIPCION</th>
                <th border="1">ALMACEN</th><th border="1">TIPO</th><th border="1">MODALIDAD</th><th border="1">MOTIVO</th>
                <th border="1">STOCK SISTEMA</th><th border="1">CONTEO</th><th border="1">DIF</th><th border="1">ESTADO</th><th border="1">ESTADO AJUSTE</th>
            </tr>';

        foreach( $filas as $f ){
            $tabla .= '<tr>
                <td border="1">'.date('d/m/Y', strtotime($f['aju_fecha'])).'</td>
                <td border="1">'.$e($f['numero']).'</td>
                <td border="1" style="mso-number-format:\'\@\'">'.$e($f['pie_codigo']).'</td>
                <td border="1">'.$e($f['pie_desc']).'</td>
                <td border="1">'.$e($f['bod_nombre']).'</td>
                <td border="1">'.$e($f['aju_alcance']).'</td>
                <td border="1">'.$e($f['aju_modalidad']).'</td>
                <td border="1">'.$e($f['mot_nombre']).'</td>
                <td border="1" align="right">'.$f['ajd_stock_sistema'].'</td>
                <td border="1" align="right">'.$f['ajd_conteo'].'</td>
                <td border="1" align="right">'.$f['ajd_diferencia'].'</td>
                <td border="1">'.$e($f['ajd_estado']).'</td>
                <td border="1">'.$e($f['aju_estado']).'</td>
            </tr>';
        }

        $tabla .= '</table>';

        $filename = 'ajustes_inventario_'.date('d-m-Y_His').'.xls';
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

    //Respuesta JSON de error
    private function jsonError($mensaje){
        return $this->response->setJson(['status' => 'error', 'message' => $mensaje]);
    }

    //Stock de una bodega por pieza: [idpieza => stock]. Usa las formulas unicas de PiezaModel.
    private function stockPorPieza($ids, $idbodega = \App\Models\PiezaModel::BODEGA_OPERATIVO){
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $res = [];
        foreach( $this->modeloPieza->listarStockBodega($ids, $idbodega) as $s ){
            $res[(int)$s['idpieza']] = (int)$s['stock'];
        }

        return $res;
    }

    //Bodega que llega por parametro (por defecto Operativo)
    private function bodegaParam(){
        $id = intval($this->request->getVar('idbodega'));

        return $id > 0 ? $id : \App\Models\PiezaModel::BODEGA_OPERATIVO;
    }

    //Que puede hacer el usuario actual con un ajuste (necesita idusuario2 y aju_estado)
    private function permisos($aju){
        $admin    = $this->esAdmin();
        $propio   = ($aju['idusuario2'] == session('idusuario'));
        $borrador = ($aju['aju_estado'] == 'BORRADOR');

        return [
            'ver'     => ($admin || $propio),
            'editar'  => ($borrador && ($admin || $propio)),
            'aplicar' => ($borrador && $admin && !($this->dobleControl && $propio)),
            'anular'  => (($admin && ($borrador || $aju['aju_estado'] == 'APLICADO')) || ($propio && $borrador)),
        ];
    }

}