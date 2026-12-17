<?php

namespace App\Controllers;

class Reporte extends BaseController
{
    protected $modeloReporte;
    protected $helpers = ['funciones'];

    //Dias en Mantenimiento desde los cuales una pieza se considera estancada
    const DIAS_ESTANCADO = 30;

    public function __construct(){
        $this->modeloReporte = model('ReporteModel');
    }

    //KARDEX DETALLADO POR PRODUCTO
    public function index(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']            = "Kardex por Producto | ".help_nombreWeb();
        $data['kardexLinkActive'] = 1;
        $data['bodegas']          = $this->modeloReporte->getBodegasKardexCbo();

        return view('sistema/reporte/kardex', $data);
    }

    //Autocompletado (Select2): busca por codigo o descripcion
    public function buscarPiezas(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $cri = trim($this->request->getVar('search'));

            $pData = [];
            if( strlen($cri) >= 2 ){
                foreach( $this->modeloReporte->buscarPiezasKardex($cri) as $p ){
                    $pData[] = [
                        'id'      => $p['idpieza'],
                        'text'    => $p['pie_codigo'].' - '.$p['pie_desc'],
                        'codigo'  => $p['pie_codigo'],
                        'desc'    => $p['pie_desc'],
                        'linea'   => $p['linea'],
                        'familia' => $p['familia'],
                    ];
                }
            }

            return $this->response->setJson($pData);
        }
    }

    public function generarKardex(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $idpieza = $this->request->getVar('idpieza');
            $desde   = trim($this->request->getVar('desde'));
            $hasta   = trim($this->request->getVar('hasta'));

            $idbodega = intval($this->request->getVar('idbodega'));
            if( $idbodega <= 0 ) $idbodega = \App\Models\PiezaModel::BODEGA_OPERATIVO;

            $validation = \Config\Services::validation();

            $data = [
                'idpieza' => $idpieza,
                'desde'   => $desde,
                'hasta'   => $hasta,
            ];

            $rules = [
                'idpieza' => [
                    'label' => 'Producto',
                    'rules' => 'required|is_natural_no_zero',
                    'errors' => [
                        'required'         => '* Seleccione un {field}.',
                        'is_natural_no_zero' => '* El {field} no es válido.'
                    ]
                ],
                'desde' => [
                    'label' => 'Fecha Desde',
                    'rules' => 'required|valid_date[Y-m-d]',
                    'errors' => [
                        'required'   => '* La {field} es requerida.',
                        'valid_date' => '* La {field} no es válida.'
                    ]
                ],
                'hasta' => [
                    'label' => 'Fecha Hasta',
                    'rules' => 'required|valid_date[Y-m-d]',
                    'errors' => [
                        'required'   => '* La {field} es requerida.',
                        'valid_date' => '* La {field} no es válida.'
                    ]
                ],
            ];

            $validation->setRules($rules);

            if (!$validation->run($data)) {
                return $this->response->setJson(['status' => 'error', 'errors' => $validation->getErrors()]);
            }

            if( $desde > $hasta ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['hasta' => '* La fecha Hasta no puede ser menor a la fecha Desde.']]);
            }

            if( !$this->modeloReporte->getBodegaKardex($idbodega) ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['idbodega' => '* La Bodega no es válida.']]);
            }

            $kardex = $this->armarKardex($idpieza, $desde, $hasta, $idbodega);

            if( !$kardex ){
                return $this->response->setJson(['status' => 'error', 'errors' => ['idpieza' => '* El Producto no existe.']]);
            }

            return $this->response->setJson(['status' => 'ok', 'kardex' => $kardex]);
        }
    }

    public function kardexExcel(){
        if( !session('idusuario') ) return redirect()->to('/');

        $idpieza = $this->request->getVar('idpieza');
        $desde   = trim($this->request->getVar('desde'));
        $hasta   = trim($this->request->getVar('hasta'));

        $idbodega = intval($this->request->getVar('idbodega'));
        if( $idbodega <= 0 ) $idbodega = \App\Models\PiezaModel::BODEGA_OPERATIVO;

        $fechaOk = '/^\d{4}-\d{2}-\d{2}$/';
        if( !ctype_digit((string)$idpieza) || !preg_match($fechaOk, $desde) || !preg_match($fechaOk, $hasta) || $desde > $hasta ){
            return redirect()->to('reportes-kardex');
        }

        $k = $this->armarKardex($idpieza, $desde, $hasta, $idbodega);
        if( !$k ) return redirect()->to('reportes-kardex');

        $e = function($t){ return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };

        $tabla = '<meta charset="utf-8">
        <table>
            <tr><td colspan="7" style="font-weight:bold;color:#1F3864">ANDAMIOS ANDAR</td></tr>
            <tr><td colspan="7" style="font-weight:bold;color:#1F3864">KARDEX DETALLADO POR PRODUCTO</td></tr>
            <tr><td colspan="7" style="font-weight:bold;color:#1F3864">Del '.$k['desde_f'].' al '.$k['hasta_f'].'</td></tr>
            <tr><td colspan="7"></td></tr>
            <tr><td style="font-weight:bold;color:#1F3864">BODEGA</td><td colspan="2">'.$e($k['bodega']).'</td><td style="font-weight:bold;color:#1F3864">LINEA</td><td colspan="3">'.$e($k['linea']).'</td></tr>
            <tr><td style="font-weight:bold;color:#1F3864">CODIGO</td><td colspan="2" style="mso-number-format:\'\@\'">'.$e($k['codigo']).'</td><td style="font-weight:bold;color:#1F3864">FAMILIA</td><td colspan="3">'.$e($k['familia']).'</td></tr>
            <tr><td style="font-weight:bold;color:#1F3864">PRODUCTO</td><td colspan="6"><i>'.$e($k['desc']).'</i></td></tr>
            <tr><td colspan="7"></td></tr>
            <tr style="font-weight:bold;color:#1F3864;text-align:center">
                <th border="1">FECHA</th><th border="1">TRANSACCION</th><th border="1">REFERENCIA</th>
                <th border="1">SALDO INICIAL</th><th border="1">INGRESO</th><th border="1">SALIDA</th><th border="1">SALDO</th>
            </tr>
            <tr>
                <td border="1">'.$k['desde_f'].'</td><td border="1">SALDO INICIAL</td><td border="1"></td>
                <td border="1" align="right">'.$k['saldo_inicial'].'</td><td border="1"></td><td border="1"></td><td border="1" align="right">'.$k['saldo_inicial'].'</td>
            </tr>';

        foreach( $k['movimientos'] as $m ){
            $tabla .= '<tr>
                <td border="1">'.$m['fecha'].'</td>
                <td border="1">'.$e($m['transaccion']).'</td>
                <td border="1">'.$e($m['referencia']).($m['antes'] != '' ? '<br style="mso-data-placement:same-cell" /><span style="font-size:8pt;color:#777777">'.$e($m['antes']).'</span>' : '').'</td>
                <td border="1"></td>
                <td border="1" align="right">'.($m['ingreso'] > 0 ? $m['ingreso'] : '').'</td>
                <td border="1" align="right">'.($m['salida'] > 0 ? $m['salida'] : '').'</td>
                <td border="1" align="right">'.$m['saldo'].'</td>
            </tr>';
        }

        $tabla .= '<tr style="font-weight:bold">
                <td border="1" colspan="3" align="right">TOTALES</td>
                <td border="1"></td>
                <td border="1" align="right">'.$k['total_ingreso'].'</td>
                <td border="1" align="right">'.$k['total_salida'].'</td>
                <td border="1" align="right">'.$k['saldo_final'].'</td>
            </tr>
        </table>';

        $filename = 'kardex_'.$k['codigo'].'_'.date('d-m-Y_His').'.xls';
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=$filename");

        echo $tabla;

        exit();
    }

    // ----------------------------------------------------------------------------------
    // REPORTE DE TRASLADOS INTERNOS ENTRE BODEGAS (una fila por pieza)
    // ----------------------------------------------------------------------------------
    public function trasladosReporte(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']                  = "Reporte de Traslados Internos | ".help_nombreWeb();
        $data['repTrasladosLinkActive'] = 1;

        return view('sistema/reporte/traslados', $data);
    }

    public function generarTrasladosReporte(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $desde = trim($this->request->getVar('desde'));
            $hasta = trim($this->request->getVar('hasta'));

            $errores = $this->validarRangoFechas($desde, $hasta);
            if( count($errores) > 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => $errores]);
            }

            return $this->response->setJson(['status' => 'ok', 'reporte' => $this->armarReporteTraslados($desde, $hasta)]);
        }
    }

    public function trasladosReporteExcel(){
        if( !session('idusuario') ) return redirect()->to('/');

        $desde = trim($this->request->getVar('desde'));
        $hasta = trim($this->request->getVar('hasta'));

        if( count($this->validarRangoFechas($desde, $hasta)) > 0 ) return redirect()->to('reportes-traslados');

        $r = $this->armarReporteTraslados($desde, $hasta);

        $e = function($t){ return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };

        $tabla = '<meta charset="utf-8">
        <table>
            <tr><td colspan="11" style="font-weight:bold;color:#1F3864">ANDAMIOS ANDAR</td></tr>
            <tr><td colspan="11" style="font-weight:bold;color:#1F3864">REPORTE DE TRASLADOS INTERNOS ENTRE BODEGAS</td></tr>
            <tr><td colspan="11" style="font-weight:bold;color:#1F3864">Del '.$r['desde_f'].' al '.$r['hasta_f'].'</td></tr>
            <tr><td colspan="11"></td></tr>
            <tr style="font-weight:bold;color:#1F3864;text-align:center">
                <th border="1">FECHA</th><th border="1">BODEGA SALIDA</th><th border="1">BODEGA INGRESO</th><th border="1">CODIGO</th><th border="1">PRODUCTO</th>
                <th border="1">CANT</th><th border="1">PROPIEDAD</th><th border="1">MARCA</th><th border="1">REFERENCIA</th><th border="1">MOTIVO</th><th border="1">LEAD TIME (DIAS)</th>
            </tr>';

        foreach( $r['data'] as $f ){
            $tabla .= '<tr>
                <td border="1">'.$f['fecha'].'</td>
                <td border="1" align="center">'.$e($f['origen']).'</td>
                <td border="1" align="center">'.$e($f['destino']).'</td>
                <td border="1" style="mso-number-format:\'\@\'">'.$e($f['codigo']).'</td>
                <td border="1">'.$e($f['desc']).'</td>
                <td border="1" align="right">'.$f['cant'].'</td>
                <td border="1" align="center">'.$e($f['propiedad']).'</td>
                <td border="1" align="center">'.$e($f['marca']).'</td>
                <td border="1" align="center"'.($f['par'] ? ' style="background:#F4CCCC"' : '').'>'.$e($f['referencia']).'</td>
                <td border="1" align="center">'.$e($f['motivo']).'</td>
                <td border="1" align="center">'.$e($f['lead']).'</td>
            </tr>';
        }

        $tabla .= '</table>';

        $filename = 'traslados_internos_'.date('d-m-Y_His').'.xls';
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=$filename");

        echo $tabla;

        exit();
    }

    public function trasladosReportePdf(){
        if( !session('idusuario') ) return redirect()->to('/');

        $desde = trim($this->request->getVar('desde'));
        $hasta = trim($this->request->getVar('hasta'));

        if( count($this->validarRangoFechas($desde, $hasta)) > 0 ) return redirect()->to('reportes-traslados');

        $data = $this->armarReporteTraslados($desde, $hasta);

        $options = new \Dompdf\Options();
        $options->setIsRemoteEnabled(true);
        $dompdf = new \Dompdf\Dompdf($options);

        $dompdf->loadHtml(view('sistema/reporte/traslados_pdf', $data));
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $dompdf->stream("traslados_internos_".date('d-m-Y_His').".pdf", ["Attachment" => false]);
        exit();
    }

    //Valida el rango de fechas (formato Y-m-d, fechas reales y Desde <= Hasta). Devuelve los errores por campo.
    private function validarRangoFechas($desde, $hasta){
        $valida = function($f){
            if( !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) ) return false;
            list($y, $m, $d) = explode('-', $f);
            return checkdate((int)$m, (int)$d, (int)$y);
        };

        $errores = [];
        if( !$valida($desde) ) $errores['desde'] = '* La fecha Desde no es válida.';
        if( !$valida($hasta) ) $errores['hasta'] = '* La fecha Hasta no es válida.';

        if( count($errores) == 0 && $desde > $hasta ){
            $errores['hasta'] = '* La fecha Hasta no puede ser menor a la fecha Desde.';
        }

        return $errores;
    }

    //Arma el reporte de traslados. Una fila con la misma pieza y la misma guia que otra (entrada y retorno de mantenimiento) se marca como par.
    private function armarReporteTraslados($desde, $hasta){
        $filas = $this->modeloReporte->getTrasladosReporte($desde, $hasta);

        //Lead time de los retornos (Mantenimiento a Operativo), por linea de traslado
        $leadPorLinea = $this->leadTimePorLinea();

        $conteo = [];
        foreach( $filas as $r ){
            if( $r['idguia'] !== null ){
                $k = $r['idpieza'].'-'.$r['idguia'];
                $conteo[$k] = (isset($conteo[$k]) ? $conteo[$k] : 0) + 1;
            }
        }

        $data     = [];
        $unidades = 0;

        foreach( $filas as $r ){
            $par = false;
            if( $r['idguia'] !== null ){
                $par = ($conteo[$r['idpieza'].'-'.$r['idguia']] > 1);
            }

            $unidades += (int)$r['trd_cantidad'];

            //Solo los retornos de Mantenimiento a Operativo llevan lead time. Si no se pudo emparejar con una entrada, va un guion.
            $lead = '';
            if( $r['origen'] == 'MANTENIMIENTO' && $r['destino'] == 'OPERATIVO' ){
                $lead = isset($leadPorLinea[(int)$r['idtraslado_det']]) ? $leadPorLinea[(int)$r['idtraslado_det']] : '—';
            }

            $data[] = [
                'fecha'      => date('d/m/Y', strtotime($r['tra_fecha'])),
                'origen'     => $r['origen'],
                'destino'    => $r['destino'],
                'codigo'     => $r['pie_codigo'],
                'desc'       => $r['pie_desc'],
                'cant'       => (int)$r['trd_cantidad'],
                'propiedad'  => 'ANDAR',
                'marca'      => $r['marca'],
                'referencia' => ($r['trd_interno'] == 1) ? 'INTERNO' : 'GR '.$r['trd_guia_nro'],
                'motivo'     => mb_strtoupper($r['mtr_nombre'], 'UTF-8'),
                'par'        => $par,
                'lead'       => $lead,
            ];
        }

        return [
            'desde_f'  => date('d/m/Y', strtotime($desde)),
            'hasta_f'  => date('d/m/Y', strtotime($hasta)),
            'data'     => $data,
            'unidades' => $unidades,
        ];
    }

    // ----------------------------------------------------------------------------------
    // LEAD TIME DE MANTENIMIENTO
    // Cuantos dias pasa una pieza en Mantenimiento: desde que entra (traslado de Operativo) hasta que sale.
    // Se calcula con los traslados registrados (los anulados no cuentan). No usa tablas nuevas.
    // ----------------------------------------------------------------------------------
    public function leadTime(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']              = "Lead Time de Mantenimiento | ".help_nombreWeb();
        $data['leadTimeLinkActive'] = 1;
        $data['diasEstancado']      = self::DIAS_ESTANCADO;

        return view('sistema/reporte/leadtime', $data);
    }

    public function generarLeadTime(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $desde = trim($this->request->getVar('desde'));
            $hasta = trim($this->request->getVar('hasta'));

            $errores = $this->validarRangoFechas($desde, $hasta);
            if( count($errores) > 0 ){
                return $this->response->setJson(['status' => 'error', 'errors' => $errores]);
            }

            return $this->response->setJson(['status' => 'ok', 'reporte' => $this->armarLeadTime($desde, $hasta)]);
        }
    }

    public function leadTimeExcel(){
        if( !session('idusuario') ) return redirect()->to('/');

        $desde = trim($this->request->getVar('desde'));
        $hasta = trim($this->request->getVar('hasta'));

        if( count($this->validarRangoFechas($desde, $hasta)) > 0 ) return redirect()->to('reportes-leadtime');

        $r = $this->armarLeadTime($desde, $hasta);

        $e = function($t){ return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
        $metodos = ['GUIA' => 'GUÍA', 'ANTIGUEDAD' => 'ANTIGÜEDAD', 'SIN ENTRADA' => 'SIN ENTRADA'];
        $titulo = 'style="font-weight:bold;color:#1F3864"';
        $cab    = 'style="font-weight:bold;color:#1F3864;text-align:center"';

        $tabla = '<meta charset="utf-8">
        <table>
            <tr><td colspan="12" '.$titulo.'>ANDAMIOS ANDAR</td></tr>
            <tr><td colspan="12" '.$titulo.'>LEAD TIME DE MANTENIMIENTO</td></tr>
            <tr><td colspan="12" '.$titulo.'>Retornos del '.$r['desde_f'].' al '.$r['hasta_f'].' | Estancada: '.self::DIAS_ESTANCADO.' dias o mas</td></tr>
            <tr><td colspan="12"></td></tr>

            <tr><td colspan="12" '.$titulo.'>PROMEDIO POR FAMILIA</td></tr>
            <tr '.$cab.'><th border="1">FAMILIA</th><th border="1">UNID. RECUPERADAS</th><th border="1">LEAD TIME PROMEDIO (DIAS)</th><th border="1">MINIMO</th><th border="1">MAXIMO</th><th border="1">EN MANTENIMIENTO</th><th border="1">ESTANCADAS</th></tr>';

        foreach( $r['familias'] as $f ){
            $tabla .= '<tr><td border="1">'.$e($f['familia']).'</td><td border="1" align="right">'.$f['unidades'].'</td><td border="1" align="right">'.($f['promedio'] === null ? '' : $f['promedio']).'</td><td border="1" align="right">'.($f['min'] === null ? '' : $f['min']).'</td><td border="1" align="right">'.($f['max'] === null ? '' : $f['max']).'</td><td border="1" align="right">'.$f['pendientes'].'</td><td border="1" align="right">'.$f['estancadas'].'</td></tr>';
        }

        $tabla .= '<tr><td colspan="12"></td></tr>
            <tr><td colspan="12" '.$titulo.'>DETALLE POR RETORNO</td></tr>
            <tr '.$cab.'><th border="1">RETORNO</th><th border="1">N° TRASLADO</th><th border="1">CODIGO</th><th border="1">PRODUCTO</th><th border="1">FAMILIA</th><th border="1">CANT</th><th border="1">ENTRADA</th><th border="1">N° TRASLADO ENTRADA</th><th border="1">REFERENCIA ENTRADA</th><th border="1">DIAS</th><th border="1">METODO</th><th border="1">RESULTADO</th></tr>';

        foreach( $r['detalle'] as $d ){
            $tabla .= '<tr><td border="1">'.$d['fecha_ret'].'</td><td border="1">'.$e($d['num_ret']).'</td><td border="1" style="mso-number-format:\'\@\'">'.$e($d['codigo']).'</td><td border="1">'.$e($d['desc']).'</td><td border="1">'.$e($d['familia']).'</td><td border="1" align="right">'.$d['cant'].'</td><td border="1">'.$d['fecha_ent'].'</td><td border="1">'.$e($d['num_ent']).'</td><td border="1">'.$e($d['ref_ent']).'</td><td border="1" align="right">'.($d['dias'] === null ? '' : $d['dias']).'</td><td border="1">'.$e(isset($metodos[$d['metodo']]) ? $metodos[$d['metodo']] : $d['metodo']).'</td><td border="1">'.$e($d['resultado']).'</td></tr>';
        }

        $tabla .= '<tr><td colspan="12"></td></tr>
            <tr><td colspan="12" '.$titulo.'>EN MANTENIMIENTO AHORA (al '.date('d/m/Y').')</td></tr>
            <tr '.$cab.'><th border="1">CODIGO</th><th border="1">PRODUCTO</th><th border="1">FAMILIA</th><th border="1">ENTRADA</th><th border="1">N° TRASLADO</th><th border="1">REFERENCIA</th><th border="1">CANT PENDIENTE</th><th border="1">DIAS EN MANTENIMIENTO</th><th border="1">ALERTA</th></tr>';

        foreach( $r['pendientes'] as $p ){
            $tabla .= '<tr><td border="1" style="mso-number-format:\'\@\'">'.$e($p['codigo']).'</td><td border="1">'.$e($p['desc']).'</td><td border="1">'.$e($p['familia']).'</td><td border="1">'.$p['fecha_ent'].'</td><td border="1">'.$e($p['num_ent']).'</td><td border="1">'.$e($p['ref']).'</td><td border="1" align="right">'.$p['cant'].'</td><td border="1" align="right">'.$p['dias'].'</td><td border="1"'.($p['estancado'] ? ' style="background:#F4CCCC"' : '').'>'.($p['estancado'] ? 'ESTANCADO' : '').'</td></tr>';
        }

        $tabla .= '<tr><td colspan="12"></td></tr>
            <tr><td colspan="12" '.$titulo.'>DESCUADRES (stock en Mantenimiento distinto de lo pendiente segun traslados)</td></tr>
            <tr '.$cab.'><th border="1">CODIGO</th><th border="1">PRODUCTO</th><th border="1">STOCK EN MANTENIMIENTO</th><th border="1">PENDIENTE SEGUN TRASLADOS</th></tr>';

        foreach( $r['descuadres'] as $d ){
            $tabla .= '<tr><td border="1" style="mso-number-format:\'\@\'">'.$e($d['codigo']).'</td><td border="1">'.$e($d['desc']).'</td><td border="1" align="right">'.$d['stock_mant'].'</td><td border="1" align="right">'.$d['pendiente'].'</td></tr>';
        }

        $tabla .= '</table>';

        $filename = 'lead_time_mantenimiento_'.date('d-m-Y_His').'.xls';
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=$filename");

        echo $tabla;

        exit();
    }

    //Dias completos entre dos fechas (Y-m-d)
    private function diasEntre($desde, $hasta){
        $d = (new \DateTime($desde))->diff(new \DateTime($hasta));

        return (int)$d->days;
    }

    //Una unidad consumida de un lote de entrada por una salida de Mantenimiento
    private function consumoLeadTime($r, $lote, $unidades, $resultado, $metodo){
        return [
            'idtraslado_det' => (int)$r['idtraslado_det'],
            'fecha_ret'      => $r['tra_fecha'],
            'num_ret'        => $r['numero'],
            'codigo'         => $r['pie_codigo'],
            'desc'           => $r['pie_desc'],
            'familia'        => $r['familia'],
            'cant'           => $unidades,
            'fecha_ent'      => $lote['fecha'],
            'num_ent'        => $lote['num'],
            'ref_ent'        => $lote['ref'],
            'dias'           => $this->diasEntre($lote['fecha'], $r['tra_fecha']),
            'metodo'         => $metodo,
            'resultado'      => $resultado,
        ];
    }

    /* Recorre los traslados de Mantenimiento en orden cronologico.
       - Cada linea que ENTRA a Mantenimiento crea un lote (pieza, cantidad, fecha, guia).
       - Cada linea que SALE consume lotes de esa pieza: primero los de la misma guia y luego los mas antiguos.
         Resultado RECUPERADO si vuelve a Operativo, BAJA si va a Baja (la baja no cuenta como reparada).
       - Si una salida no encuentra lote que consumir, queda como SIN ENTRADA.
       - Lo que sobra al final son los lotes pendientes (en Mantenimiento ahora). */
    private function calcularLeadTime(){
        $mant = \App\Models\PiezaModel::BODEGA_MANTENIMIENTO;
        $oper = \App\Models\PiezaModel::BODEGA_OPERATIVO;

        $lotes    = [];
        $consumos = [];
        $info     = [];

        foreach( $this->modeloReporte->getMovimientosMantenimiento() as $r ){
            $idp  = (int)$r['idpieza'];
            $cant = (int)$r['trd_cantidad'];
            $ref  = ($r['trd_interno'] == 1) ? 'INTERNO' : 'GR '.$r['trd_guia_nro'];

            $info[$idp] = ['codigo' => $r['pie_codigo'], 'desc' => $r['pie_desc']];

            //Entrada a Mantenimiento
            if( (int)$r['idbodega_destino'] === $mant ){
                $lotes[$idp][] = [
                    'fecha'   => $r['tra_fecha'],
                    'cant'    => $cant,
                    'idguia'  => $r['idguia'],
                    'num'     => $r['numero'],
                    'ref'     => $ref,
                    'codigo'  => $r['pie_codigo'],
                    'desc'    => $r['pie_desc'],
                    'familia' => $r['familia'],
                ];
                continue;
            }

            //Salida de Mantenimiento
            $resultado = ((int)$r['idbodega_destino'] === $oper) ? 'RECUPERADO' : 'BAJA';
            $restante  = $cant;

            if( isset($lotes[$idp]) ){
                //1) lotes de la misma guia
                if( $r['idguia'] !== null ){
                    foreach( array_keys($lotes[$idp]) as $k ){
                        if( $restante <= 0 ) break;
                        if( $lotes[$idp][$k]['idguia'] === null || (int)$lotes[$idp][$k]['idguia'] !== (int)$r['idguia'] ) continue;

                        $u = min($restante, $lotes[$idp][$k]['cant']);
                        if( $u <= 0 ) continue;

                        $consumos[] = $this->consumoLeadTime($r, $lotes[$idp][$k], $u, $resultado, 'GUIA');
                        $lotes[$idp][$k]['cant'] -= $u;
                        $restante -= $u;
                    }
                }

                //2) los lotes mas antiguos
                foreach( array_keys($lotes[$idp]) as $k ){
                    if( $restante <= 0 ) break;

                    $u = min($restante, $lotes[$idp][$k]['cant']);
                    if( $u <= 0 ) continue;

                    $consumos[] = $this->consumoLeadTime($r, $lotes[$idp][$k], $u, $resultado, 'ANTIGUEDAD');
                    $lotes[$idp][$k]['cant'] -= $u;
                    $restante -= $u;
                }

                $vivos = [];
                foreach( $lotes[$idp] as $l ){
                    if( $l['cant'] > 0 ) $vivos[] = $l;
                }
                $lotes[$idp] = $vivos;
            }

            //Salio mas de lo que habia entrado por traslados (por ejemplo stock cargado con un ajuste)
            if( $restante > 0 ){
                $consumos[] = [
                    'idtraslado_det' => (int)$r['idtraslado_det'],
                    'fecha_ret'      => $r['tra_fecha'],
                    'num_ret'        => $r['numero'],
                    'codigo'         => $r['pie_codigo'],
                    'desc'           => $r['pie_desc'],
                    'familia'        => $r['familia'],
                    'cant'           => $restante,
                    'fecha_ent'      => null,
                    'num_ent'        => '',
                    'ref_ent'        => '',
                    'dias'           => null,
                    'metodo'         => 'SIN ENTRADA',
                    'resultado'      => $resultado,
                ];
            }
        }

        //Lotes que siguen en Mantenimiento
        $hoy          = date('Y-m-d');
        $pendientes   = [];
        $pendPorPieza = [];

        foreach( $lotes as $idp => $lista ){
            foreach( $lista as $l ){
                if( $l['cant'] <= 0 ) continue;

                $dias = $this->diasEntre($l['fecha'], $hoy);

                $pendientes[] = [
                    'codigo'    => $l['codigo'],
                    'desc'      => $l['desc'],
                    'familia'   => $l['familia'],
                    'fecha_ent' => $l['fecha'],
                    'num_ent'   => $l['num'],
                    'ref'       => $l['ref'],
                    'cant'      => $l['cant'],
                    'dias'      => $dias,
                    'estancado' => ($dias >= self::DIAS_ESTANCADO),
                ];

                $pendPorPieza[$idp] = (isset($pendPorPieza[$idp]) ? $pendPorPieza[$idp] : 0) + $l['cant'];
            }
        }

        usort($pendientes, function($a, $b){ return $b['dias'] - $a['dias']; });

        //Descuadres: el stock real de Mantenimiento debe coincidir con lo pendiente segun traslados
        $stock = [];
        foreach( $this->modeloReporte->getStockMantenimiento() as $s ){
            $stock[(int)$s['idpieza']] = $s;
        }

        $descuadres = [];
        foreach( array_unique(array_merge(array_keys($pendPorPieza), array_keys($stock))) as $idp ){
            $pend = isset($pendPorPieza[$idp]) ? $pendPorPieza[$idp] : 0;
            $real = isset($stock[$idp]) ? (int)$stock[$idp]['stock'] : 0;

            if( $pend != $real ){
                $descuadres[] = [
                    'codigo'     => isset($stock[$idp]) ? $stock[$idp]['pie_codigo'] : $info[$idp]['codigo'],
                    'desc'       => isset($stock[$idp]) ? $stock[$idp]['pie_desc'] : $info[$idp]['desc'],
                    'stock_mant' => $real,
                    'pendiente'  => $pend,
                ];
            }
        }

        usort($descuadres, function($a, $b){ return strcmp($a['codigo'], $b['codigo']); });

        return ['consumos' => $consumos, 'pendientes' => $pendientes, 'descuadres' => $descuadres];
    }

    //Lead time de cada linea de retorno [idtraslado_det => dias promedio ponderado] (para el reporte de traslados)
    private function leadTimePorLinea(){
        $lt = $this->calcularLeadTime();

        $acum = [];
        foreach( $lt['consumos'] as $c ){
            if( $c['resultado'] != 'RECUPERADO' || $c['dias'] === null ) continue;

            $id = $c['idtraslado_det'];
            if( !isset($acum[$id]) ) $acum[$id] = ['suma' => 0, 'cant' => 0];

            $acum[$id]['suma'] += $c['dias'] * $c['cant'];
            $acum[$id]['cant'] += $c['cant'];
        }

        $res = [];
        foreach( $acum as $id => $a ){
            $prom = round($a['suma'] / $a['cant'], 1);
            $res[$id] = rtrim(rtrim(number_format($prom, 1, '.', ''), '0'), '.');
        }

        return $res;
    }

    //Arma el reporte: promedio por familia y detalle (filtrados por fecha de retorno) + pendientes y descuadres (a hoy)
    private function armarLeadTime($desde, $hasta){
        $lt = $this->calcularLeadTime();

        $nuevaFamilia = function($nombre){
            return ['familia' => $nombre, 'unidades' => 0, 'suma' => 0, 'min' => null, 'max' => null, 'pendientes' => 0, 'estancadas' => 0];
        };

        $detalle = [];
        $fam     = [];
        $sumGen  = 0;
        $unidGen = 0;

        foreach( $lt['consumos'] as $c ){
            if( $c['fecha_ret'] < $desde || $c['fecha_ret'] > $hasta ) continue;

            $detalle[] = [
                'fecha_ret' => date('d/m/Y', strtotime($c['fecha_ret'])),
                'num_ret'   => $c['num_ret'],
                'codigo'    => $c['codigo'],
                'desc'      => $c['desc'],
                'familia'   => $c['familia'],
                'cant'      => $c['cant'],
                'fecha_ent' => $c['fecha_ent'] ? date('d/m/Y', strtotime($c['fecha_ent'])) : '',
                'num_ent'   => $c['num_ent'],
                'ref_ent'   => $c['ref_ent'],
                'dias'      => $c['dias'],
                'metodo'    => $c['metodo'],
                'resultado' => $c['resultado'],
            ];

            //Solo cuentan para el promedio las unidades recuperadas con una entrada identificada
            if( $c['resultado'] == 'RECUPERADO' && $c['dias'] !== null ){
                $f = $c['familia'];
                if( !isset($fam[$f]) ) $fam[$f] = $nuevaFamilia($f);

                $fam[$f]['unidades'] += $c['cant'];
                $fam[$f]['suma']     += $c['dias'] * $c['cant'];
                $fam[$f]['min']       = ($fam[$f]['min'] === null) ? $c['dias'] : min($fam[$f]['min'], $c['dias']);
                $fam[$f]['max']       = ($fam[$f]['max'] === null) ? $c['dias'] : max($fam[$f]['max'], $c['dias']);

                $sumGen  += $c['dias'] * $c['cant'];
                $unidGen += $c['cant'];
            }
        }

        //Lo que sigue en Mantenimiento
        $pendUnid = 0;
        $estUnid  = 0;
        $pendientes = [];

        foreach( $lt['pendientes'] as $p ){
            $f = $p['familia'];
            if( !isset($fam[$f]) ) $fam[$f] = $nuevaFamilia($f);

            $fam[$f]['pendientes'] += $p['cant'];
            $pendUnid += $p['cant'];

            if( $p['estancado'] ){
                $fam[$f]['estancadas'] += $p['cant'];
                $estUnid += $p['cant'];
            }

            $p['fecha_ent'] = date('d/m/Y', strtotime($p['fecha_ent']));
            $pendientes[]   = $p;
        }

        ksort($fam);

        $familias = [];
        foreach( $fam as $f ){
            $f['promedio'] = $f['unidades'] > 0 ? round($f['suma'] / $f['unidades'], 1) : null;
            unset($f['suma']);
            $familias[] = $f;
        }

        return [
            'desde_f'    => date('d/m/Y', strtotime($desde)),
            'hasta_f'    => date('d/m/Y', strtotime($hasta)),
            'resumen'    => [
                'pendientes_unid'     => $pendUnid,
                'estancadas_unid'     => $estUnid,
                'promedio_general'    => $unidGen > 0 ? round($sumGen / $unidGen, 1) : null,
                'unidades_recuperadas' => $unidGen,
            ],
            'familias'   => $familias,
            'detalle'    => array_reverse($detalle),
            'pendientes' => $pendientes,
            'descuadres' => $lt['descuadres'],
        ];
    }

    //Arma el kardex (saldo inicial + movimientos con saldo acumulado). Lo usan la pantalla y el Excel.
    private function armarKardex($idpieza, $desde, $hasta, $idbodega = \App\Models\PiezaModel::BODEGA_OPERATIVO){
        $pieza = $this->modeloReporte->getPiezaKardex($idpieza);
        if( !$pieza ) return null;

        $bodega = $this->modeloReporte->getBodegaKardex($idbodega);
        if( !$bodega ) return null;

        //Saldo inicial = stock base (pie_cant, solo existe en Operativo) + ingresos - salidas, anteriores a "Desde"
        $stockBase    = ((int)$idbodega === \App\Models\PiezaModel::BODEGA_OPERATIVO) ? (int)$pieza['pie_cant'] : 0;
        $antes        = $this->modeloReporte->getMovimientosAntes($idpieza, $desde, $idbodega);
        $saldoInicial = $stockBase + (int)$antes['ingresos'] - (int)$antes['salidas'];

        $saldo        = $saldoInicial;
        $totalIngreso = 0;
        $totalSalida  = 0;
        $movimientos  = [];

        //Como se llamaba la pieza en cada presupuesto (por si su codigo o descripcion cambiaron despues)
        $historico = $this->modeloReporte->getHistoricoPiezaPresupuestos($idpieza);
        $norm      = function($s){ return mb_strtolower(preg_replace('/\s+/', ' ', trim((string)$s)), 'UTF-8'); };

        foreach( $this->modeloReporte->getMovimientosKardex($idpieza, $desde, $hasta, $idbodega) as $m ){
            $ingreso = (int)$m['ingreso'];
            $salida  = (int)$m['salida'];

            $saldo        += $ingreso - $salida;
            $totalIngreso += $ingreso;
            $totalSalida  += $salida;

            if( $m['transaccion'] == 'ALQUILER' || $m['transaccion'] == 'DEVOLUCION' ){
                $referencia = 'GR '.$m['gui_nro'].' '.$m['cliente'];
                if( $m['ticket'] != '' ) $referencia .= ' ('.$m['ticket'].')';
            }else{
                //movimientos manuales (AJUSTE, TRASLADO, COMPRA, BAJA): la observacion ya trae el numero del documento
                $referencia = $m['ref_manual'] != '' ? $m['ref_manual'] : $m['gui_nro'];
            }

            //Si el codigo o la descripcion eran otros cuando se hizo el presupuesto de esa guia, se informa como figuraba
            $nombreAnt = '';
            $idpre     = isset($m['idpresupuesto']) ? (int)$m['idpresupuesto'] : 0;
            if( $idpre > 0 && isset($historico[$idpre]) ){
                $h       = $historico[$idpre];
                $difCod  = $norm($h['cod'])  != $norm($pieza['pie_codigo']);
                $difDesc = $norm($h['desc']) != $norm($pieza['pie_desc']);

                if( $difCod && $difDesc )  $nombreAnt = 'Antes: '.$h['cod'].' - '.$h['desc'];
                elseif( $difCod )          $nombreAnt = 'Código anterior: '.$h['cod'];
                elseif( $difDesc )         $nombreAnt = 'Descripción anterior: '.$h['desc'];
            }

            $movimientos[] = [
                'fecha'       => date('d/m/Y', strtotime($m['fecha'])),
                'transaccion' => $m['transaccion'],
                'referencia'  => $referencia,
                'antes'       => $nombreAnt,
                'ingreso'     => $ingreso,
                'salida'      => $salida,
                'saldo'       => $saldo,
            ];
        }

        return [
            'idpieza'       => $pieza['idpieza'],
            'bodega'        => $bodega['bod_nombre'],
            'codigo'        => $pieza['pie_codigo'],
            'desc'          => $pieza['pie_desc'],
            'linea'         => $pieza['linea'],
            'familia'       => $pieza['familia'],
            'desde_f'       => date('d/m/Y', strtotime($desde)),
            'hasta_f'       => date('d/m/Y', strtotime($hasta)),
            'saldo_inicial' => $saldoInicial,
            'movimientos'   => $movimientos,
            'total_ingreso' => $totalIngreso,
            'total_salida'  => $totalSalida,
            'saldo_final'   => $saldo,
        ];
    }

}