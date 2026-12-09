<?php

namespace App\Controllers;

class Reporte extends BaseController
{
    protected $modeloReporte;
    protected $helpers = ['funciones'];

    public function __construct(){
        $this->modeloReporte = model('ReporteModel');
    }

    //KARDEX DETALLADO POR PRODUCTO
    public function index(){
        if( !session('idusuario') ) return redirect()->to('/');

        $data['title']            = "Kardex por Producto | ".help_nombreWeb();
        $data['kardexLinkActive'] = 1;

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

            $kardex = $this->armarKardex($idpieza, $desde, $hasta);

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

        $fechaOk = '/^\d{4}-\d{2}-\d{2}$/';
        if( !ctype_digit((string)$idpieza) || !preg_match($fechaOk, $desde) || !preg_match($fechaOk, $hasta) || $desde > $hasta ){
            return redirect()->to('reportes-kardex');
        }

        $k = $this->armarKardex($idpieza, $desde, $hasta);
        if( !$k ) return redirect()->to('reportes-kardex');

        $e = function($t){ return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };

        $tabla = '<meta charset="utf-8">
        <table>
            <tr><td colspan="7" style="font-weight:bold;color:#1F3864">ANDAMIOS ANDAR</td></tr>
            <tr><td colspan="7" style="font-weight:bold;color:#1F3864">KARDEX DETALLADO POR PRODUCTO</td></tr>
            <tr><td colspan="7" style="font-weight:bold;color:#1F3864">Del '.$k['desde_f'].' al '.$k['hasta_f'].'</td></tr>
            <tr><td colspan="7"></td></tr>
            <tr><td style="font-weight:bold;color:#1F3864">BODEGA</td><td colspan="2">STOCK OPERATIVO</td><td style="font-weight:bold;color:#1F3864">LINEA</td><td colspan="3">'.$e($k['linea']).'</td></tr>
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
                <td border="1">'.$e($m['referencia']).'</td>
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

    //Arma el kardex (saldo inicial + movimientos con saldo acumulado). Lo usan la pantalla y el Excel.
    private function armarKardex($idpieza, $desde, $hasta){
        $pieza = $this->modeloReporte->getPiezaKardex($idpieza);
        if( !$pieza ) return null;

        //Saldo inicial = stock base (pie_cant) + ingresos - salidas, anteriores a "Desde"
        $antes        = $this->modeloReporte->getMovimientosAntes($idpieza, $desde);
        $saldoInicial = (int)$pieza['pie_cant'] + (int)$antes['ingresos'] - (int)$antes['salidas'];

        $saldo        = $saldoInicial;
        $totalIngreso = 0;
        $totalSalida  = 0;
        $movimientos  = [];

        foreach( $this->modeloReporte->getMovimientosKardex($idpieza, $desde, $hasta) as $m ){
            $ingreso = (int)$m['ingreso'];
            $salida  = (int)$m['salida'];

            $saldo        += $ingreso - $salida;
            $totalIngreso += $ingreso;
            $totalSalida  += $salida;

            $referencia = 'GR '.$m['gui_nro'].' '.$m['cliente'];
            if( $m['ticket'] != '' ) $referencia .= ' ('.$m['ticket'].')';

            $movimientos[] = [
                'fecha'       => date('d/m/Y', strtotime($m['fecha'])),
                'transaccion' => $m['transaccion'],
                'referencia'  => $referencia,
                'ingreso'     => $ingreso,
                'salida'      => $salida,
                'saldo'       => $saldo,
            ];
        }

        return [
            'idpieza'       => $pieza['idpieza'],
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