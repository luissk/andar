<?php

namespace App\Controllers;

class Compra extends BaseController
{
    protected $modeloCompra;
    protected $modeloPieza;
    protected $helpers = ['funciones'];

    //IGV vigente. Para cambiar la tasa se cambia solo aqui.
    const IGV = 0.18;

    //Tipos de documento de ingreso (codigos SUNAT)
    const TIPOS_DOC = ['01' => 'Factura', '03' => 'Boleta de venta', '09' => 'Guía de remisión'];

    const ORIGENES = ['NACIONAL', 'IMPORTADO'];

    public function __construct(){
        $this->modeloCompra = model('CompraModel');
        $this->modeloPieza  = model('PiezaModel');
    }

    // ----------------------------------------------------------------------------------
    // LISTADO
    // ----------------------------------------------------------------------------------
    public function index(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']          = "Registro de Ingresos | ".help_nombreWeb();
        $data['compraLinkActive'] = 1;
        $data['tiposDoc']       = self::TIPOS_DOC;

        return view('sistema/compra/index', $data);
    }

    public function listarCompras(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $fechaOk = '/^\d{4}-\d{2}-\d{2}$/';
            $desde   = trim($this->request->getVar('desde'));
            $hasta   = trim($this->request->getVar('hasta'));
            $tipodoc = trim($this->request->getVar('tipodoc'));
            $estado  = trim($this->request->getVar('estado'));
            $cri     = trim($this->request->getVar('cri'));

            if( !preg_match($fechaOk, $desde) ) $desde = date('Y-m-01');
            if( !preg_match($fechaOk, $hasta) ) $hasta = date('Y-m-d');
            if( !isset(self::TIPOS_DOC[$tipodoc]) ) $tipodoc = '';
            if( !in_array($estado, ['REGISTRADO', 'ANULADO']) ) $estado = '';

            $data = [];
            foreach( $this->modeloCompra->getCompras($desde, $hasta, $tipodoc, $estado, $cri) as $c ){
                $data[] = [
                    'id'       => (int)$c['idcompra'],
                    'codigo'   => $c['codigo'],
                    'fecha'    => date('d/m/Y', strtotime($c['com_fecha'])),
                    'tipodoc'  => $c['com_tipodoc'].' '.(isset(self::TIPOS_DOC[$c['com_tipodoc']]) ? self::TIPOS_DOC[$c['com_tipodoc']] : ''),
                    'documento'=> $c['com_serie'].'-'.$c['com_numero'],
                    'proveedor'=> $c['pro_razon'],
                    'origen'   => $c['com_origen'],
                    'piezas'   => (int)$c['piezas'],
                    'unidades' => (int)$c['unidades'],
                    'factura'  => $c['com_fac_serie'] ? $c['com_fac_serie'].'-'.$c['com_fac_numero'] : '',
                    'estado'   => $c['com_estado'],
                    'creador'  => $c['creador'],
                    'permisos' => ['anular' => ($this->esAdmin() && $c['com_estado'] == 'REGISTRADO')],
                ];
            }

            return $this->response->setJson(['status' => 'ok', 'data' => $data]);
        }
    }

    // ----------------------------------------------------------------------------------
    // FORMULARIO NUEVO o FICHA DE UNA COMPRA
    // ----------------------------------------------------------------------------------
    public function nuevaCompra($idcompra = 0){
        if( !session('idusuario') ) return redirect()->to('/');

        $idcompra = intval($idcompra);
        $compra   = null;
        $detalle  = [];

        if( $idcompra > 0 ){
            $compra = $this->modeloCompra->getCompra($idcompra);
            if( !$compra ) return redirect()->to('compras');

            $detalle = $this->modeloCompra->getCompraDetalle($idcompra);
        }

        $registrada = ($compra && $compra['com_estado'] == 'REGISTRADO');

        $data['title']            = ($idcompra > 0 ? 'Compra' : 'Registro de Ingresos').' | '.help_nombreWeb();
        $data['compraLinkActive'] = 1;
        $data['compra']           = $compra;
        $data['detalle']          = $detalle;
        $data['tiposDoc']         = self::TIPOS_DOC;
        $data['origenes']         = self::ORIGENES;
        $data['igv']              = self::IGV;
        $data['esAdmin']          = $this->esAdmin();
        $data['puedeVincular']    = ($registrada && $compra['com_tipodoc'] == '09' && $compra['com_fac_serie'] === null);
        $data['puedePrecio']      = ($registrada && $this->esAdmin());
        $data['puedeAnular']      = ($registrada && $this->esAdmin());

        return view('sistema/compra/nuevo', $data);
    }

    //Autocompletado (Select2) de piezas
    public function buscarPiezas(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $cri = trim($this->request->getVar('search'));

            $pData = [];
            if( strlen($cri) >= 2 ){
                foreach( $this->modeloCompra->buscarPiezasCompra($cri) as $p ){
                    $pData[] = [
                        'id'      => (int)$p['idpieza'],
                        'text'    => $p['pie_codigo'].' - '.$p['pie_desc'],
                        'codigo'  => $p['pie_codigo'],
                        'desc'    => $p['pie_desc'],
                        'linea'   => $p['linea'],
                        'familia' => $p['familia'],
                        'marca'   => $p['marca'],
                    ];
                }
            }

            return $this->response->setJson($pData);
        }
    }

    //Autocompletado (Select2) de proveedores
    public function buscarProveedores(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $cri = trim($this->request->getVar('search'));

            $pData = [];
            if( strlen($cri) >= 2 ){
                foreach( $this->modeloCompra->buscarProveedores($cri) as $p ){
                    $pData[] = [
                        'id'   => (int)$p['idproveedor'],
                        'text' => $p['pro_razon'].' - '.$p['pro_ruc'],
                    ];
                }
            }

            return $this->response->setJson($pData);
        }
    }

    // ----------------------------------------------------------------------------------
    // REGISTRAR: el stock entra a Operativo al guardar
    // ----------------------------------------------------------------------------------
    public function registrarCompra(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $esAdmin     = $this->esAdmin();
            $fecha       = trim($this->request->getVar('fecha'));
            $tipodoc     = trim($this->request->getVar('tipodoc'));
            $serie       = strtoupper(trim($this->request->getVar('serie')));
            $numero      = strtoupper(trim($this->request->getVar('numero')));
            $idproveedor = intval($this->request->getVar('idproveedor'));
            $origen      = trim($this->request->getVar('origen'));
            $obs         = trim($this->request->getVar('obs'));
            $actualiza   = ($this->request->getVar('actualiza') == '1') ? 1 : 0;
            $items       = $this->request->getPost('items');

            $validation = \Config\Services::validation();

            $data = [
                'fecha'       => $fecha,
                'tipodoc'     => $tipodoc,
                'serie'       => $serie,
                'numero'      => $numero,
                'idproveedor' => $idproveedor,
                'origen'      => $origen,
                'obs'         => $obs,
            ];

            $rules = [
                'fecha' => [
                    'label' => 'Fecha',
                    'rules' => 'required|valid_date[Y-m-d]',
                    'errors' => [
                        'required'   => '* La {field} del documento es requerida.',
                        'valid_date' => '* La {field} del documento no es válida.'
                    ]
                ],
                'tipodoc' => [
                    'label' => 'Tipo de documento',
                    'rules' => 'required|in_list[01,03,09]',
                    'errors' => [
                        'required' => '* Seleccione el {field}.',
                        'in_list'  => '* El {field} no es válido.'
                    ]
                ],
                'serie' => [
                    'label' => 'Serie',
                    'rules' => 'required',
                    'errors' => ['required' => '* La {field} es requerida.']
                ],
                'numero' => [
                    'label' => 'Número de documento',
                    'rules' => 'required',
                    'errors' => ['required' => '* El {field} es requerido.']
                ],
                'idproveedor' => [
                    'label' => 'Proveedor',
                    'rules' => 'required|is_natural_no_zero',
                    'errors' => [
                        'required'           => '* Seleccione el {field}.',
                        'is_natural_no_zero' => '* El {field} no es válido.'
                    ]
                ],
                'origen' => [
                    'label' => 'Origen',
                    'rules' => 'required|in_list[NACIONAL,IMPORTADO]',
                    'errors' => [
                        'required' => '* Seleccione el {field}.',
                        'in_list'  => '* El {field} no es válido.'
                    ]
                ],
                'obs' => [
                    'label' => 'Observación',
                    'rules' => 'permit_empty|max_length[255]',
                    'errors' => ['max_length' => '* La {field} no puede superar los 255 caracteres.']
                ],
            ];

            $validation->setRules($rules);

            $errores = [];
            if( !$validation->run($data) ){
                $errores = $validation->getErrors();
            }

            if( !isset($errores['fecha']) && $fecha > date('Y-m-d') ){
                $errores['fecha'] = '* La fecha del documento no puede ser futura.';
            }
            if( !isset($errores['serie']) && !preg_match('/^[A-Z0-9\-]{1,10}$/', $serie) ){
                $errores['serie'] = '* La Serie solo admite letras, números y guion (máximo 10).';
            }
            if( !isset($errores['numero']) && !preg_match('/^[A-Z0-9\-]{1,20}$/', $numero) ){
                $errores['numero'] = '* El Número solo admite letras, números y guion (máximo 20).';
            }
            if( !isset($errores['numero']) && ctype_digit($numero) ){
                $numero = str_pad($numero, 8, '0', STR_PAD_LEFT);//5 se guarda como 00000005 para detectar duplicados
            }

            $proveedor = null;
            if( !isset($errores['idproveedor']) ){
                $proveedor = $this->modeloCompra->getProveedor($idproveedor);
                if( !$proveedor ) $errores['idproveedor'] = '* El Proveedor no existe.';
            }

            if( count($errores) == 0 ){
                $dup = $this->validarDocumentoUnico($idproveedor, $tipodoc, $serie, $numero);
                if( $dup !== '' ) $errores['numero'] = $dup;
            }

            if( count($errores) > 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => $errores]);
            }

            //Detalle
            if( !is_array($items) || count($items) == 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['items' => '* Agregue al menos una pieza.']]);
            }

            $ids = [];
            foreach( $items as $it ){
                $ids[] = isset($it['idpieza']) ? intval($it['idpieza']) : 0;
            }
            $piezas = $this->modeloCompra->getPiezasPorIds($ids);

            $lineas   = [];
            $erroresI = [];
            $vistos   = [];
            $fila     = 0;
            $hayPrecio = false;

            foreach( $items as $it ){
                $fila++;
                $idpieza  = isset($it['idpieza']) ? intval($it['idpieza']) : 0;
                $cantidad = isset($it['cantidad']) ? trim((string)$it['cantidad']) : '';
                $precioRaw = ($esAdmin && isset($it['precio'])) ? trim((string)$it['precio']) : '';//el precio solo lo registra la jefatura
                //casilla de la fila: si esa pieza actualiza el precio de lista (sin la jefatura queda en 1: se decide al registrar precios)
                $lineaAct  = $esAdmin ? ((isset($it['actualiza']) && $it['actualiza'] == '1') ? 1 : 0) : 1;

                if( !isset($piezas[$idpieza]) ){
                    $erroresI[] = "* Fila $fila: la pieza no existe.";
                    continue;
                }
                $cod = $piezas[$idpieza]['pie_codigo'];

                if( isset($vistos[$idpieza]) ){
                    $erroresI[] = "* Fila $fila ($cod): la pieza está repetida.";
                    continue;
                }
                $vistos[$idpieza] = true;

                if( $cantidad === '' || !ctype_digit($cantidad) || strlen($cantidad) > 7 || intval($cantidad) < 1 ){
                    $erroresI[] = "* Fila $fila ($cod): la cantidad debe ser un número entero mayor a 0.";
                    continue;
                }

                $precio = null;
                $sinIgv = null;
                $tasa   = null;
                if( $precioRaw !== '' ){
                    if( !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $precioRaw) ){
                        $erroresI[] = "* Fila $fila ($cod): el precio debe ser un número con hasta 2 decimales.";
                        continue;
                    }
                    $precio = round((float)$precioRaw, 2);
                    $sinIgv = $this->precioSinIgv($precio);
                    if( $precio <= 0 || $sinIgv <= 0 ){
                        $erroresI[] = "* Fila $fila ($cod): el precio debe ser mayor a 0.";
                        continue;
                    }
                    $tasa = self::IGV;
                    $hayPrecio = true;
                }

                $lineas[] = [
                    'idpieza'  => $idpieza,
                    'cantidad' => intval($cantidad),
                    'precio'   => $precio,
                    'tasa'     => $tasa,
                    'sinIgv'   => $sinIgv,
                    'actualiza'=> $lineaAct,
                ];
            }

            if( count($erroresI) > 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['items' => implode("\n", array_slice($erroresI, 0, 15))]]);
            }

            //Todo lo anterior no usa bloqueos. Desde aqui se serializa por proveedor y por pieza.
            $db = \Config\Database::connect();
            $db->transStart();

            $this->modeloCompra->bloquearProveedor($idproveedor);

            $dup = $this->validarDocumentoUnico($idproveedor, $tipodoc, $serie, $numero);
            if( $dup !== '' ){
                $db->transRollback();
                return $this->response->setJson(['status' => 'error', 'errors' => ['numero' => $dup]]);
            }

            $this->modeloCompra->bloquearPiezas($ids);

            $idbodega = \App\Models\PiezaModel::BODEGA_OPERATIVO;
            $flag     = $esAdmin ? $actualiza : 1;

            $idcompra = $this->modeloCompra->insertarCompra($fecha, $tipodoc, $serie, $numero, $idproveedor, $origen, $idbodega, $flag, $obs !== '' ? $obs : null, session('idusuario'), $this->request->getIPAddress());
            $codigo   = 'COM-'.str_pad($idcompra, 6, '0', STR_PAD_LEFT);

            $obsMov = mb_substr($codigo.' '.self::TIPOS_DOC[$tipodoc].' '.$serie.'-'.$numero.' '.$proveedor['pro_razon'], 0, 255);

            foreach( $lineas as $l ){
                $this->modeloCompra->insertarCompraDetalle($idcompra, $l['idpieza'], $l['cantidad'], $l['precio'], $l['tasa'], $l['sinIgv'], $l['actualiza']);
                $this->modeloCompra->insertarMovimientoStock($idbodega, $l['idpieza'], 'COMPRA', $idcompra, $l['cantidad'], $obsMov, session('idusuario'));
            }

            $resumen = '';
            if( $hayPrecio ){
                $this->modeloCompra->marcarPrecioCompra($idcompra, $flag, session('idusuario'));
                if( $flag == 1 ){
                    $resumen = $this->textoResumenPrecios($this->aplicarPreciosLista($idcompra));
                }
            }

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->response->setJson(['status' => 'error', 'message' => 'No se pudo registrar la compra. Intente nuevamente.']);
            }

            $msj = 'La compra '.$codigo.' se registró y el stock ingresó a Operativo.';
            if( $resumen !== '' ) $msj .= "\n".$resumen;

            return $this->response->setJson(['status' => 'ok', 'message' => $msj, 'idcompra' => $idcompra]);
        }
    }

    // ----------------------------------------------------------------------------------
    // VINCULAR FACTURA a un ingreso hecho con guia de remision (no mueve stock)
    // ----------------------------------------------------------------------------------
    public function vincularFactura(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $idcompra = intval($this->request->getVar('idcompra'));
            $serie    = strtoupper(trim($this->request->getVar('serie')));
            $numero   = strtoupper(trim($this->request->getVar('numero')));
            $fecha    = trim($this->request->getVar('fecha'));

            $errores = [];
            if( !preg_match('/^[A-Z0-9\-]{1,10}$/', $serie) ){
                $errores['fserie'] = '* La Serie es requerida (letras, números y guion, máximo 10).';
            }
            if( !preg_match('/^[A-Z0-9\-]{1,20}$/', $numero) ){
                $errores['fnumero'] = '* El Número es requerido (letras, números y guion, máximo 20).';
            }elseif( ctype_digit($numero) ){
                $numero = str_pad($numero, 8, '0', STR_PAD_LEFT);
            }
            if( !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !$this->fechaValida($fecha) ){
                $errores['ffecha'] = '* La fecha de la factura no es válida.';
            }elseif( $fecha > date('Y-m-d') ){
                $errores['ffecha'] = '* La fecha de la factura no puede ser futura.';
            }

            if( count($errores) > 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => $errores]);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $com = $this->modeloCompra->getCompraParaActualizar($idcompra);
            if( !$com ){
                $db->transRollback();
                return $this->jsonError('La compra no existe.');
            }
            if( $com['com_estado'] != 'REGISTRADO' ){
                $db->transRollback();
                return $this->jsonError('La compra está anulada.');
            }
            if( $com['com_tipodoc'] != '09' ){
                $db->transRollback();
                return $this->jsonError('Solo se vincula factura a los ingresos hechos con guía de remisión.');
            }
            if( $com['com_fac_serie'] !== null ){
                $db->transRollback();
                return $this->jsonError('Esta compra ya tiene una factura vinculada.');
            }

            //Esa factura no puede haberse registrado ya como un ingreso directo (doble ingreso de stock)
            $directo = $this->modeloCompra->getCompraPorDocumento($com['idproveedor'], '01', $serie, $numero);
            if( $directo ){
                $db->transRollback();
                return $this->response->setJson(['status' => 'error', 'errors' => ['fnumero' => '* Esa factura ya se registró como ingreso en '.$directo['codigo'].'. No se vincula para evitar duplicar el stock.']]);
            }

            $this->modeloCompra->vincularFactura($idcompra, $serie, $numero, $fecha, session('idusuario'));

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->jsonError('No se pudo vincular la factura. Intente nuevamente.');
            }

            return $this->response->setJson(['status' => 'ok', 'message' => 'La factura '.$serie.'-'.$numero.' se vinculó a '.$com['codigo'].'.']);
        }
    }

    // ----------------------------------------------------------------------------------
    // REGISTRAR PRECIOS (solo la jefatura = Administrador). Puede repetirse.
    // ----------------------------------------------------------------------------------
    public function registrarPrecios(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            if( !$this->esAdmin() ){
                return $this->jsonError('Solo la jefatura (Administrador) puede registrar precios.');
            }

            $idcompra  = intval($this->request->getVar('idcompra'));
            $actualiza = ($this->request->getVar('actualiza') == '1') ? 1 : 0;
            $items     = $this->request->getPost('items');

            if( !is_array($items) || count($items) == 0 ){
                return $this->response->setJson(['status' => 'error', 'message' => 'No hay precios para guardar.']);
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $com = $this->modeloCompra->getCompraParaActualizar($idcompra);
            if( !$com ){
                $db->transRollback();
                return $this->jsonError('La compra no existe.');
            }
            if( $com['com_estado'] != 'REGISTRADO' ){
                $db->transRollback();
                return $this->jsonError('La compra está anulada.');
            }

            $detalle = $this->modeloCompra->getCompraDetalle($idcompra);

            $porId = [];
            foreach( $detalle as $d ) $porId[(int)$d['idcompra_det']] = $d;

            //Precios y casilla "actualizar lista" recibidos por linea
            $nuevos  = [];
            $acts    = [];
            $errores = [];
            foreach( $items as $it ){
                $iddet = isset($it['iddet']) ? intval($it['iddet']) : 0;
                $raw   = isset($it['precio']) ? trim((string)$it['precio']) : '';

                if( !isset($porId[$iddet]) ) continue;

                $acts[$iddet] = (isset($it['actualiza']) && $it['actualiza'] == '1') ? 1 : 0;

                if( $raw === '' ){
                    $nuevos[$iddet] = null;
                    continue;
                }

                $cod = $porId[$iddet]['pie_codigo'];
                if( !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $raw) ){
                    $errores[] = "$cod: el precio debe ser un número con hasta 2 decimales.";
                    continue;
                }
                $precio = round((float)$raw, 2);
                $sinIgv = $this->precioSinIgv($precio);
                if( $precio <= 0 || $sinIgv <= 0 ){
                    $errores[] = "$cod: el precio debe ser mayor a 0.";
                    continue;
                }
                $nuevos[$iddet] = ['precio' => $precio, 'sinIgv' => $sinIgv];
            }

            if( count($errores) > 0 ){
                $db->transRollback();
                return $this->jsonError(implode("\n", array_slice($errores, 0, 10)));
            }

            $conPrecio = 0;
            foreach( $nuevos as $n ){ if( $n !== null ) $conPrecio++; }
            if( $conPrecio == 0 ){
                $db->transRollback();
                return $this->jsonError('Ingrese el precio de al menos una pieza.');
            }

            $ids = [];
            foreach( $detalle as $d ) $ids[] = (int)$d['idpieza'];
            $this->modeloCompra->bloquearPiezas($ids);

            //Si antes se sobrescribio el precio de lista con esta compra, se revierte antes de aplicar los nuevos
            $this->revertirPreciosLista($idcompra);

            foreach( $detalle as $d ){
                $iddet = (int)$d['idcompra_det'];
                $act = isset($acts[$iddet]) ? $acts[$iddet] : 1;

                if( isset($nuevos[$iddet]) && $nuevos[$iddet] !== null ){
                    $this->modeloCompra->modificarPrecioDetalle($iddet, $nuevos[$iddet]['precio'], self::IGV, $nuevos[$iddet]['sinIgv'], $act);
                }else{
                    $this->modeloCompra->modificarPrecioDetalle($iddet, null, null, null, $act);
                }
            }

            $this->modeloCompra->marcarPrecioCompra($idcompra, $actualiza, session('idusuario'));

            $resumen = 'Los precios se guardaron.';
            if( $actualiza == 1 ){
                $resumen .= "\n".$this->textoResumenPrecios($this->aplicarPreciosLista($idcompra));
            }

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->jsonError('No se pudieron guardar los precios. Intente nuevamente.');
            }

            return $this->response->setJson(['status' => 'ok', 'message' => $resumen]);
        }
    }

    // ----------------------------------------------------------------------------------
    // ANULAR (solo Administrador): revierte el stock y el precio de lista si nadie lo cambio
    // ----------------------------------------------------------------------------------
    public function anularCompra(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            if( !$this->esAdmin() ){
                return $this->jsonError('Solo un Administrador puede anular compras.');
            }

            $idcompra = intval($this->request->getVar('idcompra'));
            $motivo   = trim($this->request->getVar('motivo'));

            if( mb_strlen($motivo) < 5 || mb_strlen($motivo) > 255 ){
                return $this->jsonError('Ingrese el motivo de la anulación (entre 5 y 255 caracteres).');
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $com = $this->modeloCompra->getCompraParaActualizar($idcompra);
            if( !$com ){
                $db->transRollback();
                return $this->jsonError('La compra no existe.');
            }
            if( $com['com_estado'] != 'REGISTRADO' ){
                $db->transRollback();
                return $this->jsonError('La compra ya fue anulada.');
            }

            $detalle = $this->modeloCompra->getCompraDetalle($idcompra);

            $ids = [];
            foreach( $detalle as $d ) $ids[] = (int)$d['idpieza'];

            $this->modeloCompra->bloquearPiezas($ids);
            $stock = $this->stockOperativo($ids);

            //Anular resta stock de Operativo: esas unidades deben seguir ahi (no despachadas ni trasladadas)
            $problemas = [];
            foreach( $detalle as $d ){
                $disp = isset($stock[(int)$d['idpieza']]) ? $stock[(int)$d['idpieza']] : 0;
                if( $disp < (int)$d['cmd_cantidad'] ){
                    $problemas[] = $d['pie_codigo'].' (se restarían '.$d['cmd_cantidad'].' y en Operativo hay '.$disp.')';
                }
            }
            if( count($problemas) > 0 ){
                $db->transRollback();
                return $this->jsonError('No se puede anular: '.implode('; ', array_slice($problemas, 0, 10)).'.');
            }

            $this->revertirPreciosLista($idcompra);

            $obsMov = mb_substr('ANULACION '.$com['codigo'].': '.$motivo, 0, 255);
            foreach( $detalle as $d ){
                $this->modeloCompra->insertarMovimientoStock($com['idbodega'], $d['idpieza'], 'COMPRA', $idcompra, -(int)$d['cmd_cantidad'], $obsMov, session('idusuario'));
            }

            $this->modeloCompra->anularCompra($idcompra, session('idusuario'), $motivo);

            $db->transComplete();

            if( $db->transStatus() === false ){
                return $this->jsonError('No se pudo anular la compra. Intente nuevamente.');
            }

            return $this->response->setJson(['status' => 'ok', 'message' => 'La compra '.$com['codigo'].' fue anulada.']);
        }
    }

    // ----------------------------------------------------------------------------------
    // REPORTE 1: INGRESOS POR COMPRA (pantalla, Excel y PDF A4). El precio solo lo ve la gerencia (Administrador).
    // ----------------------------------------------------------------------------------
    public function reporteIngresos(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']                = "Reporte de Ingresos por Compra | ".help_nombreWeb();
        $data['repIngresosLinkActive'] = 1;

        return view('sistema/reporte/ingresos', $data);
    }

    public function generarReporteIngresos(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $desde = trim($this->request->getVar('desde'));
            $hasta = trim($this->request->getVar('hasta'));

            $errores = $this->validarRangoFechas($desde, $hasta);
            if( count($errores) > 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => $errores]);
            }

            return $this->response->setJson(['status' => 'ok', 'reporte' => $this->armarReporteIngresos($desde, $hasta)]);
        }
    }

    public function reporteIngresosExcel(){
        if( !session('idusuario') ) return redirect()->to('/');

        $desde = trim($this->request->getVar('desde'));
        $hasta = trim($this->request->getVar('hasta'));

        if( count($this->validarRangoFechas($desde, $hasta)) > 0 ) return redirect()->to('reportes-ingresos');

        $r  = $this->armarReporteIngresos($desde, $hasta);
        $cp = $r['conPrecio'];
        $nc = $cp ? 18 : 15;

        $e = function($t){ return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };

        $tabla = '<meta charset="utf-8">
        <table>
            <tr><td colspan="'.$nc.'" style="font-weight:bold;color:#1F3864">ANDAMIOS ANDAR</td></tr>
            <tr><td colspan="'.$nc.'" style="font-weight:bold;color:#1F3864">REPORTE DE INGRESOS POR COMPRA</td></tr>
            <tr><td colspan="'.$nc.'" style="font-weight:bold;color:#1F3864">Del '.$r['desde_f'].' al '.$r['hasta_f'].'</td></tr>
            <tr><td colspan="'.$nc.'"></td></tr>
            <tr style="font-weight:bold;color:#1F3864;text-align:center">
                <th border="1">FECHA</th><th border="1">TIPO DE DOCUMENTO</th><th border="1">DOCUMENTO</th><th border="1">SERIE</th><th border="1">NUMERO DE DOCUMENTO</th><th border="1">FACTURA VINCULADA</th>
                <th border="1">ALMACEN</th><th border="1">CODIGO</th><th border="1">PRODUCTO</th><th border="1">CANTIDAD</th>
                <th border="1">LINEA</th><th border="1">FAMILIA</th><th border="1">MARCA</th><th border="1">PROVEEDOR</th><th border="1">ORIGEN</th>'
                .($cp ? '<th border="1">PRECIO UNIT. C/IGV</th><th border="1">PRECIO UNIT. S/IGV</th><th border="1">TOTAL C/IGV</th>' : '').'
            </tr>';

        foreach( $r['data'] as $f ){
            $tabla .= '<tr>
                <td border="1">'.$f['fecha'].'</td>
                <td border="1" align="center" style="mso-number-format:\'\@\'">'.$e($f['tipodoc']).'</td>
                <td border="1">'.$e($f['documento']).'</td>
                <td border="1">'.$e($f['serie']).'</td>
                <td border="1" style="mso-number-format:\'\@\'">'.$e($f['numero']).'</td>
                <td border="1" style="mso-number-format:\'\@\'">'.$e($f['factura']).'</td>
                <td border="1" align="center">'.$e($f['almacen']).'</td>
                <td border="1" style="mso-number-format:\'\@\'">'.$e($f['codigo']).'</td>
                <td border="1">'.$e($f['producto']).'</td>
                <td border="1" align="right">'.$f['cantidad'].'</td>
                <td border="1">'.$e($f['linea']).'</td>
                <td border="1">'.$e($f['familia']).'</td>
                <td border="1">'.$e($f['marca']).'</td>
                <td border="1">'.$e($f['proveedor']).'</td>
                <td border="1" align="center">'.$e($f['origen']).'</td>'
                .($cp ? '<td border="1" align="right">'.$f['precio_igv'].'</td><td border="1" align="right">'.$f['precio_sin'].'</td><td border="1" align="right">'.$f['total_igv'].'</td>' : '').'
            </tr>';
        }

        $tabla .= '<tr style="font-weight:bold">
                <td border="1" colspan="9" align="right">TOTALES</td>
                <td border="1" align="right">'.$r['unidades'].'</td>
                <td border="1" colspan="5"></td>'
                .($cp ? '<td border="1" colspan="2"></td><td border="1" align="right">'.$r['total_igv'].'</td>' : '').'
            </tr>
        </table>';

        $filename = 'ingresos_por_compra_'.date('d-m-Y_His').'.xls';
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=$filename");

        echo $tabla;

        exit();
    }

    public function reporteIngresosPdf(){
        if( !session('idusuario') ) return redirect()->to('/');

        $desde = trim($this->request->getVar('desde'));
        $hasta = trim($this->request->getVar('hasta'));

        if( count($this->validarRangoFechas($desde, $hasta)) > 0 ) return redirect()->to('reportes-ingresos');

        $data = $this->armarReporteIngresos($desde, $hasta);

        $options = new \Dompdf\Options();
        $options->setIsRemoteEnabled(true);
        $dompdf = new \Dompdf\Dompdf($options);

        $dompdf->loadHtml(view('sistema/reporte/ingresos_pdf', $data));
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $dompdf->stream("ingresos_por_compra_".date('d-m-Y_His').".pdf", ["Attachment" => false]);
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

    //Precio sin IGV = precio con IGV / (1 + IGV), a 2 decimales
    private function precioSinIgv($precioConIgv){
        return round($precioConIgv / (1 + self::IGV), 2);
    }

    private function fechaValida($f){
        list($y, $m, $d) = explode('-', $f);

        return checkdate((int)$m, (int)$d, (int)$y);
    }

    //Stock de Operativo por pieza: [idpieza => stock]
    private function stockOperativo($ids){
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $res = [];
        foreach( $this->modeloPieza->listarStockBodega($ids, \App\Models\PiezaModel::BODEGA_OPERATIVO) as $s ){
            $res[(int)$s['idpieza']] = (int)$s['stock'];
        }

        return $res;
    }

    //El mismo documento no se registra dos veces, y una factura ya vinculada a una guia no se vuelve a ingresar.
    //Devuelve el mensaje de error o '' si esta libre.
    private function validarDocumentoUnico($idproveedor, $tipodoc, $serie, $numero){
        $dup = $this->modeloCompra->getCompraPorDocumento($idproveedor, $tipodoc, $serie, $numero);
        if( $dup ){
            return '* Ese documento ya se registró para este proveedor ('.$dup['codigo'].').';
        }

        if( $tipodoc == '01' ){
            $vin = $this->modeloCompra->getCompraPorFacturaVinculada($idproveedor, $serie, $numero);
            if( $vin ){
                return '* Esa factura ya está vinculada a la compra '.$vin['codigo'].'. No se vuelve a ingresar para evitar duplicar el stock.';
            }
        }

        return '';
    }

    //Sobrescribe el precio de lista (sin IGV) de las piezas de la compra, solo si esta es la compra mas reciente de cada pieza
    private function aplicarPreciosLista($idcompra){
        $res = ['aplicadas' => 0, 'sin_cambio' => 0, 'no_marcadas' => 0, 'omitidas' => []];

        foreach( $this->modeloCompra->getCompraDetalle($idcompra) as $d ){
            if( $d['cmd_precio_sin_igv'] === null ) continue;

            //solo las piezas cuya casilla esta marcada
            if( (int)$d['cmd_actualiza'] !== 1 ){
                $res['no_marcadas']++;
                continue;
            }

            $ultima = $this->modeloCompra->getUltimaCompraConPrecio($d['idpieza']);
            if( $ultima !== (int)$idcompra ){
                $res['omitidas'][] = $d['pie_codigo'];
                continue;
            }

            $ant = $this->modeloCompra->getPrecioPieza($d['idpieza']);
            if( number_format((float)$ant, 2, '.', '') === number_format((float)$d['cmd_precio_sin_igv'], 2, '.', '') ){
                $res['sin_cambio']++;
                continue;
            }

            $this->modeloCompra->actualizarPrecioPieza($d['idpieza'], $d['cmd_precio_sin_igv'], session('idusuario'));
            $this->modeloCompra->marcarPrecioAplicado($d['idcompra_det'], 1, $ant);
            $res['aplicadas']++;
        }

        return $res;
    }

    //Devuelve al precio de lista anterior las piezas que esta compra habia sobrescrito, solo si nadie las cambio despues
    private function revertirPreciosLista($idcompra){
        foreach( $this->modeloCompra->getCompraDetalle($idcompra) as $d ){
            if( (int)$d['cmd_actualizo'] !== 1 ) continue;

            $actual = $this->modeloCompra->getPrecioPieza($d['idpieza']);
            if( $d['cmd_precio_ant'] !== null && number_format((float)$actual, 2, '.', '') === number_format((float)$d['cmd_precio_sin_igv'], 2, '.', '') ){
                $this->modeloCompra->actualizarPrecioPieza($d['idpieza'], $d['cmd_precio_ant'], session('idusuario'));
            }

            $this->modeloCompra->marcarPrecioAplicado($d['idcompra_det'], 0, null);
        }
    }

    private function textoResumenPrecios($r){
        $t = 'Precio de lista actualizado en '.$r['aplicadas'].' pieza(s).';

        if( $r['sin_cambio'] > 0 ){
            $t .= ' '.$r['sin_cambio'].' ya tenía(n) ese precio.';
        }
        if( $r['no_marcadas'] > 0 ){
            $t .= ' Sin marcar para actualizar: '.$r['no_marcadas'].'.';
        }
        if( count($r['omitidas']) > 0 ){
            $t .= ' No se actualizó (hay una compra más reciente con precio): '.implode(', ', array_slice($r['omitidas'], 0, 10)).'.';
        }

        return $t;
    }

    //Valida el rango de fechas (Y-m-d, fechas reales y Desde <= Hasta). Devuelve los errores por campo.
    private function validarRangoFechas($desde, $hasta){
        $valida = function($f){
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && $this->fechaValida($f);
        };

        $errores = [];
        if( !$valida($desde) ) $errores['desde'] = '* La fecha Desde no es válida.';
        if( !$valida($hasta) ) $errores['hasta'] = '* La fecha Hasta no es válida.';

        if( count($errores) == 0 && $desde > $hasta ){
            $errores['hasta'] = '* La fecha Hasta no puede ser menor a la fecha Desde.';
        }

        return $errores;
    }

    private function armarReporteIngresos($desde, $hasta){
        $conPrecio = $this->esAdmin();

        $data     = [];
        $unidades = 0;
        $totalIgv = 0;

        foreach( $this->modeloCompra->getIngresosReporte($desde, $hasta) as $r ){
            $cant      = (int)$r['cmd_cantidad'];
            $unidades += $cant;

            $fila = [
                'fecha'     => date('d/m/Y', strtotime($r['com_fecha'])),
                'tipodoc'   => $r['com_tipodoc'],
                'documento' => isset(self::TIPOS_DOC[$r['com_tipodoc']]) ? self::TIPOS_DOC[$r['com_tipodoc']] : '',
                'serie'     => $r['com_serie'],
                'numero'    => $r['com_numero'],
                'factura'   => $r['com_fac_serie'] ? $r['com_fac_serie'].'-'.$r['com_fac_numero'] : '',
                'almacen'   => $r['bod_codigo'],
                'codigo'    => $r['pie_codigo'],
                'producto'  => $r['pie_desc'],
                'cantidad'  => $cant,
                'linea'     => $r['linea'],
                'familia'   => $r['familia'],
                'marca'     => $r['marca'],
                'proveedor' => $r['pro_razon'],
                'origen'    => $r['com_origen'],
            ];

            if( $conPrecio ){
                $fila['precio_igv'] = $r['cmd_precio'] !== null ? number_format((float)$r['cmd_precio'], 2, '.', '') : '';
                $fila['precio_sin'] = $r['cmd_precio_sin_igv'] !== null ? number_format((float)$r['cmd_precio_sin_igv'], 2, '.', '') : '';
                $tot                = $r['cmd_precio'] !== null ? $cant * (float)$r['cmd_precio'] : null;
                $fila['total_igv']  = $tot !== null ? number_format($tot, 2, '.', '') : '';
                if( $tot !== null ) $totalIgv += $tot;
            }

            $data[] = $fila;
        }

        return [
            'desde_f'   => date('d/m/Y', strtotime($desde)),
            'hasta_f'   => date('d/m/Y', strtotime($hasta)),
            'conPrecio' => $conPrecio,
            'data'      => $data,
            'unidades'  => $unidades,
            'total_igv' => number_format($totalIgv, 2, '.', ''),
        ];
    }

}