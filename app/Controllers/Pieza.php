<?php

namespace App\Controllers;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Pieza extends BaseController
{
    protected $modeloUsuario;
    protected $modeloPieza;
    protected $modeloPresupuesto;
    protected $helpers = ['funciones'];

    public function __construct(){
        $this->modeloUsuario     = model('UsuarioModel');
        $this->modeloPieza       = model('PiezaModel');
        $this->modeloPresupuesto = model('PresupuestoModel');
        $this->session;
    }

    public function index()
    {
        if( !session('idusuario') ){
            return redirect()->to('/');
        }

        $data['lineas']   = $this->modeloPieza->getLineas();
        $data['familias'] = $this->modeloPieza->getFamilias();
        $data['marcas']   = $this->modeloPieza->getMarcas();
        
        $data['title']           = "Piezas del Sistema | ".help_nombreWeb();
        $data['piezasLinkActive'] = 1;        

        return view('sistema/piezas/index', $data);
    }

    public function listarPiezas(){
        if ($this->request->isAJAX()) {
            if (!session('idusuario')) {
                exit();
            }

            // Llamamos al método del modelo que tiene la consulta con los 3 stocks
            $piezas = $this->modeloPieza->getPiezasAjax();
            
            $data = [];

            foreach ($piezas as $row) {
                $data[] = [
                    "id"           => $row['idpieza'],
                    "codigo"       => $row['pie_codigo'],
                    "descripcion"  => $row['pie_desc'],
                    "peso"         => $row['pie_peso'],
                    "precio"       => $row['pie_precio'],
                    "inicial"      => $row['stock_inicial'],      // Total histórico
                    "alquilado"    => $row['stock_alquilado_externo'],    // Lo que está en obra
                    "stock_actual" => $row['stock_actual_real'],   // Lo que tienes en almacén
                    "idlinea"             => $row['idlinea'],
                    "idfamilia"           => $row['idfamilia'],
                    "idmarca"             => $row['idmarca'],
                    "pie_largo"           => $row['pie_largo'],
                    "pie_ancho"           => $row['pie_ancho'],
                    "pie_alto"            => $row['pie_alto'],
                    "pie_espesor"         => $row['pie_espesor'],
                    "pie_material"        => $row['pie_material'],
                    "pie_certificacion"   => $row['pie_certificacion'],
                    "pie_organismo"       => $row['pie_organismo'],
                    "pie_procedencia"     => $row['pie_procedencia'],
                    "pie_um"              => $row['pie_um'],
                    "pie_codbar"          => $row['pie_codbar'],
                    "pie_imagen"          => $row['pie_imagen'],
                    "pie_estado"          => $row['pie_estado'],
                    "pie_fechaupd"        => $row['pie_fechaupd'],
                    "idusuario_upd"       => $row['idusuario_upd'],
                    "pie_correlativo"     => $row['pie_correlativo'],
                    "pie_producto"        => $row['pie_producto'],
                    "pie_caract"          => $row['pie_caract'],
                    "pie_medida"          => $row['pie_medida'],
                    "pie_tipocorrelativo" => $row['pie_tipocorrelativo'],
                    'pie_codproveedor'    => $row['pie_codproveedor'],
                    'creador'             => $row['creador'],
                    'fechareg'            => $row['pie_fechareg'],
                    'modificador'         => $row['modificador'],
                    'fechaupd'            => $row['pie_fechaupd'],
                ];
            }

            echo json_encode(["data" => $data]);
        }
    }

    public function obtenerCorrelativo(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')){
                exit();
            }
            
            $idlinea   = $this->request->getVar('idlinea');
            $idfamilia = $this->request->getVar('idfamilia');

            $correlativo = $this->modeloPieza->obtenerCorrelativoPorGrupo($idlinea, $idfamilia);

            return $this->response->setJson(['correlativo' => $correlativo]);
        }
    }

    public function registrarPieza(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')){
                exit();
            }

            //print_r($this->modeloPieza->obtenerCorrelativoPorGrupo($this->request->getVar('linea'), $this->request->getVar('familia')));
            //print_r($this->modeloPieza->generarCodigoGeneral($this->request->getVar('linea'), $this->request->getVar('familia'), $this->request->getVar('correlativo')));
            /* echo "<pre>";
            print_r($_POST);print_r($_FILES);exit();
            echo "</pre>"; */
            
            $desc     = trim($this->request->getVar('desc'));
            $codigo   = trim($this->request->getVar('codigo'));
            $peso     = $this->request->getVar('peso');
            $precio   = $this->request->getVar('precio');
            $cantidad = $this->request->getVar('cantidad');

            $linea         = $this->request->getVar('linea');
            $familia       = $this->request->getVar('familia');
            $marca         = $this->request->getVar('marca');
            $correlativo   = trim($this->request->getVar('correlativo'));
            $tcorrelativo  = $this->request->getVar('tcorrelativo');
            $producto      = trim($this->request->getVar('producto'));
            $caract        = trim($this->request->getVar('caract'));
            $medida        = trim($this->request->getVar('medida'));
            $umedida       = trim($this->request->getVar('umedida'));
            $largo         = trim($this->request->getVar('largo'));
            $ancho         = trim($this->request->getVar('ancho'));
            $alto          = trim($this->request->getVar('alto'));
            $espesor       = trim($this->request->getVar('espesor'));
            $material      = trim($this->request->getVar('material'));
            $certificacion = trim($this->request->getVar('certificacion'));
            $organismo     = trim($this->request->getVar('organismo'));
            $procedencia   = trim($this->request->getVar('procedencia'));
            $codbarra      = trim($this->request->getVar('codbarra'));
            $estado        = $this->request->getVar('estado');
            $imagen        = $this->request->getFile('imagen');
            $codproveedor  = trim($this->request->getVar('codproveedor'));

            $idpieza  = $this->request->getVar('id_piezae');//para editar

            $validation = \Config\Services::validation();

            $data = [
                'desc'     => $desc,
                'codigo'   => $codigo,
                'peso'     => $peso,
                'precio'   => $precio,
                'cantidad' => $cantidad,
                'linea'         => $linea,
                'familia'       => $familia,
                'marca'         => $marca,
                'correlativo'   => $correlativo,
                'tcorrelativo'  => $tcorrelativo,
                'producto'      => $producto,
                'caract'        => $caract,
                'medida'        => $medida,
                'umedida'       => $umedida,
                'largo'         => $largo,
                'ancho'         => $ancho,
                'alto'          => $alto,
                'espesor'       => $espesor,
                'material'      => $material,
                'certificacion' => $certificacion,
                'organismo'     => $organismo,
                'procedencia'   => $procedencia,
                'codbarra'      => $codbarra,
                'estado'        => $estado,
                'codproveedor'  => $codproveedor

            ];

            $rules = [
                'desc' => [
                    'label' => 'Descripción', 
                    //'rules' => 'required|regex_match[/^[a-zA-ZñÑáéíóúÁÉÍÓÚ.\-\",\/ 0-9]+$/]|max_length[200]',
                    'rules' => 'required|max_length[200]',
                    'errors' => [
                        'required'    => '* La {field} es requerida.',
                        //'regex_match' => '* La {field} no es válida.',
                        'max_length'  => '* La {field} debe contener máximo 200 caracteres.'
                    ]
                ],
                'codigo' => [
                    'label' => 'Código', 
                    'rules' => 'required|regex_match[/^[0-9]+$/]|max_length[12]',
                    'errors' => [
                        'required'    => '* El {field} es requerido.',
                        'max_length'  => '* El {field} 12 número máximo.',
                        'regex_match' => '* El {field} sólo contiene números.'
                    ]
                ],
                'peso' => [
                    'label' => 'Nombre', 
                    'rules' => 'required|decimal|max_length[8]',
                    'errors' => [
                        'required'   => '* El {field} es requerido.',
                        'decimal'    => '* El {field} sólo contiene números y punto decimal',
                        'max_length' => '* El {field} debe contener máximo 8 caracteres.'
                    ]
                ],
                'precio' => [
                    'label' => 'Precio', 
                    'rules' => 'required|decimal|max_length[10]',
                    'errors' => [
                        'required'   => '* El {field} es requerido.',
                        'decimal'          => '* El {field} sólo contiene números y punto decimal',
                        'max_length'       => '* El {field} debe contener máximo 10 caracteres.'
                    ]
                ],
                'cantidad' => [
                    'label' => 'Cantidad', 
                    'rules' => 'required|regex_match[/^[0-9]+$/]|max_length[8]',
                    'errors' => [
                        'required'    => '* La {field} es requerido.',
                        'regex_match' => '* La {field} sólo contiene números.',
                        'max_length'  => '* La {field} debe contener máximo 8 caracteres.'
                    ]
                ],

                'linea' => [
                    'label' => 'Linea', 
                    'rules' => 'required|integer|max_length[2]',
                    'errors' => [
                        'required'   => '* {field} es requerido.',
                        'integer'    => '* {field} no es válido.',
                        'max_length' => '* {field} debe contener máximo 2 caracteres.'
                    ]
                ],
                'familia' => [
                    'label' => 'Familia', 
                    'rules' => 'required|integer|max_length[3]',
                    'errors' => [
                        'required'   => '* {field} es requerido.',
                        'integer'    => '* {field} no es válido.',
                        'max_length' => '* {field} debe contener máximo 3 caracteres.'
                    ]
                ],
                'marca' => [
                    'label' => 'Marca', 
                    'rules' => 'required|integer',
                    'errors' => [
                        'required'   => '* {field} es requerido.',
                        'integer'    => '* {field} no es válido.',
                    ]
                ],
                'correlativo' => [
                    'label' => 'Correlativo', 
                    'rules' => 'required|integer|max_length[3]',
                    'errors' => [
                        'required'   => '* {field} es requerido.',
                        'integer'    => '* {field} no es válido.',
                        'max_length' => '* {field} máximo 3 caracteres.'
                    ]
                ],
                'producto' => [
                    'label' => 'Producto', 
                    'rules' => 'required|max_length[100]',
                    'errors' => [
                        'required'   => '* {field} es requerido.',
                        'max_length' => '* {field} máximo 100 caracteres.'
                    ]
                ],
                'largo' => [
                    'label' => 'Largo', 
                    'rules' => 'permit_empty|decimal|max_length[8]',
                    'errors' => [
                        'decimal'          => '* {field} sólo contiene números y punto decimal',
                        'max_length'       => '* {field} debe contener máximo 8 caracteres.'
                    ]
                ],
                'ancho' => [
                    'label' => 'Ancho', 
                    'rules' => 'permit_empty|decimal|max_length[8]',
                    'errors' => [
                        'decimal'          => '* {field} sólo contiene números y punto decimal',
                        'max_length'       => '* {field} debe contener máximo 8 caracteres.'
                    ]
                ],
                'alto' => [
                    'label' => 'Alto', 
                    'rules' => 'permit_empty|decimal|max_length[8]',
                    'errors' => [
                        'decimal'          => '* {field} sólo contiene números y punto decimal',
                        'max_length'       => '* {field} debe contener máximo 8 caracteres.'
                    ]
                ],
                'espesor' => [
                    'label' => 'Espesor', 
                    'rules' => 'permit_empty|decimal|max_length[8]',
                    'errors' => [
                        'decimal'          => '* {field} sólo contiene números y punto decimal',
                        'max_length'       => '* {field} debe contener máximo 8 caracteres.'
                    ]
                ],
                'codbarra' => [
                    'label' => 'Cod Barra', 
                    'rules' => 'permit_empty|integer|max_length[13]',
                    'errors' => [
                        //'required'   => '* {field} es requerido.',
                        'integer'    => '* {field} no es válido.',
                        'max_length' => '* {field} máximo 13 caracteres.'
                    ]
                ],
                'estado' => [
                    'label' => 'Estado', 
                    'rules' => 'required',
                    'errors' => [
                        'required'   => '* {field} es requerido.',
                    ]
                ],
                'imagen' => [
                    'label' => 'Imagen', 
                    'rules' => 'permit_empty|uploaded[imagen]|max_size[imagen,1024]|mime_in[imagen,image/jpg,image/jpeg]',
                    'errors' => [
                        //'uploaded' => '* Debe seleccionar al menos 1 imagen.',
                        'max_size' => '* La imagen no deber ser mayor a 1 MB.',
                        'mime_in'  => '* La extensión es inválida.',
                    ]
                ],
                'codproveedor' => [
                    'label' => 'Cod Proveedor', 
                    'rules' => 'permit_empty|max_length[100]',
                    'errors' => [
                        //'required'   => '* {field} es requerido.',
                        'max_length' => '* {field} máximo 100 caracteres.'
                    ]
                ],
            ];

            $pieza_bd = $this->modeloPieza->getPieza($idpieza);

            $validation->setRules($rules);

            if (!$validation->run($data)) {
                return $this->response->setJson(['errors' => $validation->getErrors()]);
            }

            //echo "PASOOO";EXIT();

            if( $pieza_bd ){
                //MODIFICAR
                //print_r($_POST);
                $cod_bd = $pieza_bd['pie_codigo'];
                if( $codigo != $cod_bd ){
                    if( $this->modeloPieza->getPiezaPorCodigo($codigo) ){
                        echo '<script>
                            Swal.fire({
                                title: "Ya existe el código de pieza",
                                icon: "error"
                            });
                        </script>';
                        exit();
                    }
                }
                //El stock inicial (pie_cant) NO se edita si la pieza ya tiene movimientos: se corrige con un Ajuste de Inventario
                if( intval($cantidad) != intval($pieza_bd['pie_cant']) && $this->modeloPieza->verificarPiezaTieneMovimientos($idpieza) ){
                    echo '<script>
                        Swal.fire({
                            title: "No se puede modificar la cantidad inicial",
                            text: "La pieza ya tiene movimientos. Para corregir su stock use un Ajuste de Inventario.",
                            icon: "error"
                        });
                    </script>';
                    exit();
                }

                if( $this->modeloPieza->modificarPieza(
                    $codigo,$desc,$peso,$precio,$cantidad,$idpieza, $linea,$familia,$marca,
                    $correlativo,$tcorrelativo,$producto,$caract,$medida,$umedida,$largo,$ancho,$alto,$espesor,
                    $material,$certificacion,$organismo,$procedencia,$codbarra,$estado,$codproveedor,session('idusuario')
                    ) 
                ){
                    $ruta_imagen = '';
                    if( $imagen->getError() === 0 ){

                        if( $pieza_bd['pie_imagen'] != '' ){
                            unlink($pieza_bd['pie_imagen']);
                            $this->modeloPieza->updateRutaImagenPieza('', $idpieza);
                        }

                        $img        = $imagen;
                        $img_ext    = $img->getClientExtension();
                        $img_nombre = $idpieza.'.'.$img_ext;
                        $img_folder = "public/uploads/images/";

                        $img->move($img_folder, $img_nombre, true);

                        $ruta_imagen = $img_folder.$img_nombre;

                        $this->modeloPieza->updateRutaImagenPieza($ruta_imagen, $idpieza);
                    }

                    echo '<script>
                        Swal.fire({
                            title: "Pieza Modificada",
                            text: "",
                            icon: "success",
                            showConfirmButton: true,
                        });
                        miTabla.ajax.reload(null, false);
                        limpiarCampos();
                        $("#modalPieza").modal("hide");
                    </script>';
                }

            }else{
                //INSERTAR
                if( $this->modeloPieza->getPiezaPorCodigo($codigo) ){
                    echo '<script>
                        Swal.fire({
                            title: "Ya existe el código de pieza",
                            icon: "error"
                        });
                    </script>';
                    exit();
                }

                if( $last_id = $this->modeloPieza->insertarPieza(
                    $codigo,$desc,$peso,$precio,$cantidad,session('idusuario'),$linea,$familia,$marca,
                    $correlativo,$tcorrelativo,$producto,$caract,$medida,$umedida,$largo,$ancho,$alto,$espesor,
                    $material,$certificacion,$organismo,$procedencia,$codbarra,$estado,$codproveedor
                    ) 
                ){

                    $ruta_imagen = '';
                    if( $imagen->getError() === 0 ){
                        $img        = $imagen;
                        $img_ext    = $img->getClientExtension();
                        $img_nombre = $last_id.'.'.$img_ext;
                        $img_folder = "public/uploads/images/";

                        $img->move($img_folder, $img_nombre, true);

                        $ruta_imagen = $img_folder.$img_nombre;

                        $this->modeloPieza->updateRutaImagenPieza($ruta_imagen, $last_id);
                    }

                    echo '<script>
                        Swal.fire({
                            title: "Pieza Registrada",
                            text: "",
                            icon: "success",
                            showConfirmButton: true,
                        });
                        miTabla.ajax.reload(null, false);
                        limpiarCampos();
                        $("#modalPieza").modal("hide");
                    </script>';
                }
            }

        }
    }

    public function eliminarPieza(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            $idpieza = $this->request->getVar('id');

            $eliminar = FALSE;
            $mensaje = "";

            $tablas = ['detalle_torre','detalle_presupuesto_piezas','guia_salida_detalle','guia_devolucion_detalle','movimiento_stock','ajuste_inventario_detalle','traslado_detalle','compra_detalle'];
            foreach( $tablas as $t ){
                $total = $this->modeloPieza->verificarPieTieneRegEnTablas($idpieza,$t)['total'];
                if( $total > 0 ){
                    $mensaje .= "<div class='text-start'>La pieza tiene $total registros en la tabla '$t'.</div>";
                    $eliminar = TRUE;
                }
            }

            if( $eliminar ){
                echo '<script>
                    Swal.fire({
                        title: "La pieza no puede ser eliminada",
                        html: "'.$mensaje.'",
                        icon: "warning",
                    });
                </script>';
                exit();
            }

            $pieza_bd = $this->modeloPieza->getPieza($idpieza);
            if( $pieza_bd['pie_imagen'] != '' ){
                unlink($pieza_bd['pie_imagen']);
                $this->modeloPieza->updateRutaImagenPieza('', $idpieza);
            }

            if( $this->modeloPieza->eliminarPieza($idpieza) ){
                
                echo '<script>
                    Swal.fire({
                        title: "Pieza Eliminada",
                        text: "",
                        icon: "success",
                        showConfirmButton: true,
                    });
                    miTabla.ajax.reload(null, false);
                </script>';
            }
        }
    }

    /*
    public function reporteExcel(){
        if(!session('idusuario')){
            return redirect()->to('/');
        }
        $piezas = $this->modeloPieza->getPiezas(0, 200);        

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'NRO');
        $sheet->setCellValue('B1', 'CODIGO');
        $sheet->setCellValue('C1', 'PIEZA');
        $sheet->setCellValue('D1', 'PESO');
        $sheet->setCellValue('E1', 'PRECIO');
        $sheet->setCellValue('F1', 'STOCK INI');
        $sheet->setCellValue('G1', 'STOCK ACT');
        
        $cont = 0;
        $rows = 2;
        foreach($piezas as $p){
            $cont++;
            $idpieza  = $p['idpieza'];
            $codigo   = $p['pie_codigo'];
            $desc     = $p['pie_desc'];
            $fecha    = $p['pie_fechareg'];
            $peso     = $p['pie_peso'];
            $precio   = $p['pie_precio'];
            $stockIni = $p['pie_cant'];
            $stockAct = $p['stockActual'];

            $sheet->setCellValue('A'.$rows, $cont);
            $sheet->setCellValue('B'.$rows, $codigo);
            //$sheet->getCell('B'.$rows, $codigo)->getStyle()->getNumberFormat()->setFormatCode('#');
            $sheet->setCellValue('C'.$rows, $desc);
            $sheet->setCellValue('D'.$rows, $peso);
            $sheet->setCellValue('E'.$rows, $precio);
            $sheet->setCellValue('F'.$rows, $stockIni);
            $sheet->setCellValue('G'.$rows, $stockAct);
            $rows++;
        }
        foreach (range('A','G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="piezas.xls"');
        header('Cache-Control: max-age=0');

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xls');
        $writer->save('php://output');
        
    }
    */

    public function reporteExcel(){ //MODIFICAR MAS ADELANTE
        if(!session('idusuario')){
            return redirect()->to('/');
        }
        $piezas = $this->modeloPieza->getPiezasAjax();

        $tabla = '
        <table border="1">
            <tr>
                <th>NRO</th>
                <th>CODIGO</th>
                <th>PIEZA</th>
                <th>PESO</th>
                <th>PRECIO</th>
                <th>STOCK INI</th>
                <th>STOCK ACT</th>
                <th>STOCK ALQUILADO</th>
            </tr>
        ';

        $cont = 0;
        $peso_cantidad = 0;
        $peso_stockact = 0;
        foreach($piezas as $p){
            $cont++;
            $idpieza  = $p['idpieza'];
            $codigo   = $p['pie_codigo'];
            $desc     = $p['pie_desc'];
            $fecha    = $p['pie_fechareg'];
            $peso     = $p['pie_peso'];
            $precio   = $p['pie_precio'];
            $stockIni = $p['cantidad_inicial'];
            $stockAct = $p['stock_actual_real'];
            $stockAlq = $p['stock_alquilado_externo'];

            $peso_cantidad += $stockIni * $peso;
            $peso_stockact += $stockAct * $peso;

            $tabla .= "
            <tr>
                <td>$cont</td>
                <td>$codigo</td>
                <td>$desc</td>
                <td>$peso</td>
                <td>$precio</td>
                <td>$stockIni</td>
                <td>$stockAct</td>
                <td>$stockAlq</td>
            </tr>
            ";
        }

        $peso_cantidad = number_format($peso_cantidad / 1000, 2, ".", "");
        $peso_stockact = number_format($peso_stockact / 1000, 2, ".", "");

        $tabla .= "
        <tr>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td>$peso_cantidad Tn</td>
            <td>$peso_stockact Tn</td>
        </tr>
        ";
        $tabla .= "</table>";
        
        $filename = 'piezas_'.date('d-m-Y h:i:s').'.xls';
        header ( "Content-Type: application/vnd.ms-excel" ); 
        header ( "Content-Disposition: attachment; filename=$filename" ); 
        
        // Representar datos de Excel 
        echo  $tabla; 

        exit();

    }


    //LINEA FAMILIA MARCA
    public function lineasFamiliaMarca()
    {
        if( !session('idusuario') ){
            return redirect()->to('/');
        }
        
        $data['title']           = "Linea Familia Marca del Sistema | ".help_nombreWeb();
        $data['lineaFamMarLinkActive'] = 1;        

        return view('sistema/piezas/lineaFamMarca', $data);
    }

    //LINEAS
    function ListarLineas(){
        if ($this->request->isAJAX()) {
            if (!session('idusuario')) {
                exit();
            }

            $lineas = $this->modeloPieza->getLineas();
            
            $data = [];

            foreach ($lineas as $row) {
                $data[] = [
                    "id"          => $row['idlinea'],
                    "linea"       => $row['linea'],
                    "descripcion" => $row['lineadesc'],
                    "idusuario"   => $row['idusuario2'],
                ];
            }

            echo json_encode(["data" => $data]);
        }
    }

    public function registrarLinea(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')){
                exit();
            }
            //print_r($_POST);exit();
            $linea       = trim($this->request->getVar('linea'));
            $descripcion = trim($this->request->getVar('desclinea'));
            $idlinea = $this->request->getVar('idlinea_e');//para editar

            $validation = \Config\Services::validation();

            $data = [
                'linea'     => $linea,
                'desclinea' => $descripcion,
            ];

            $regla_linea = 'required|regex_match[/^[0-9]+$/]|greater_than_equal_to[10]|less_than_equal_to[99]|is_unique[piezalinea.linea]';
            if( !empty($idlinea) ){
                $regla_linea = "required|regex_match[/^[0-9]+$/]|greater_than_equal_to[10]|less_than_equal_to[99]|is_unique[piezalinea.linea,idlinea,$idlinea]";
            }

            $rules = [
                'desclinea' => [
                    'label' => 'Descripción', 
                    'rules' => 'required|max_length[100]',
                    'errors' => [
                        'required'    => '* La {field} es requerida.',
                        'max_length'  => '* La {field} debe contener máximo 100 caracteres.'
                    ]
                ],
                'linea' => [
                    'label' => 'Linea', 
                    'rules' => $regla_linea,
                    'errors' => [
                        'required'              => '* La {field} es requerida.',
                        'greater_than_equal_to' => '* {field} min 10',
                        'less_than_equal_to'    => '* {field} max 99',
                        'regex_match'           => '* La {field} es numérico.',
                        'is_unique'             => '* La {field} es único.'
                    ]
                ],
            ];

            $validation->setRules($rules);

            if (!$validation->run($data)) {
                return $this->response->setJson(['status' => 'error', 'errors' => $validation->getErrors()]);
            }

            $linea_bd = $this->modeloPieza->getLinea($idlinea);

            $data['idusuario'] = session('idusuario');

            if( $linea_bd ){
                if( $this->modeloPieza->modificarLinea($data, $idlinea) ){
                    return $this->response->setJson(['status' => 'ok', 'message' => 'Linea Modificada']);
                }
            }else{
                if( $this->modeloPieza->insertarLinea($data) ){
                    return $this->response->setJson(['status' => 'ok', 'message' => 'Linea Registrada']);
                }
            }
        }

    }

    public function eliminarLinea(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            exit();// POR EL MOMENTO NO DEBE ELIMINAR
            $idlinea = $this->request->getVar('id');

            $eliminar = FALSE;
            $mensaje = "";

            $tablas = ['pieza'];
            foreach( $tablas as $t ){
                $total = $this->modeloPieza->verificarLineaTieneRegEnTablas($idlinea,$t)['total'];
                if( $total > 0 ){
                    $mensaje .= "<div class='text-start'>La linea tiene $total registros en la tabla '$t'.</div>";
                    $eliminar = TRUE;
                }
            }
            
            if( $eliminar ){
                return $this->response->setJson(['status' => 'error', 'message' => $mensaje]);
            }

            if( $this->modeloPieza->eliminarLinea($idlinea) ){
                return $this->response->setJson(['status' => 'ok', 'message' => 'Linea Eliminada.']);
            }

        }
    }

    //FAMILIAS
    function ListarFamilias(){
        if ($this->request->isAJAX()) {
            if (!session('idusuario')) {
                exit();
            }

            $familias = $this->modeloPieza->getFamilias();
            
            $data = [];

            foreach ($familias as $row) {
                $data[] = [
                    "id"          => $row['idfamilia'],
                    "familia"     => $row['familia'],
                    "descripcion" => $row['familiadesc'],
                    "idusuario"   => $row['idusuario2'],
                ];
            }

            echo json_encode(["data" => $data]);
        }
    }

    public function registrarFamilia(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')){
                exit();
            }
            //print_r($_POST);exit();
            $familia     = trim($this->request->getVar('familia'));
            $descripcion = trim($this->request->getVar('descfamilia'));
            $idfamilia   = $this->request->getVar('idfamilia_e');//para editar

            $validation = \Config\Services::validation();

            $data = [
                'familia'     => $familia,
                'descfamilia' => $descripcion,
            ];

            $regla_familia = 'required|regex_match[/^[0-9]+$/]|greater_than_equal_to[100]|less_than_equal_to[999]|is_unique[piezafamilia.familia]';
            if( !empty($idfamilia) ){
                $regla_familia = "required|regex_match[/^[0-9]+$/]|greater_than_equal_to[100]|less_than_equal_to[999]|is_unique[piezafamilia.familia,idfamilia,$idfamilia]";
            }

            $rules = [
                'descfamilia' => [
                    'label' => 'Descripción', 
                    'rules' => 'required|max_length[200]',
                    'errors' => [
                        'required'    => '* La {field} es requerida.',
                        'max_length'  => '* La {field} debe contener máximo 200 caracteres.'
                    ]
                ],
                'familia' => [
                    'label' => 'Familia', 
                    'rules' => $regla_familia,
                    'errors' => [
                        'required'              => '* La {field} es requerida.',
                        'greater_than_equal_to' => '* {field} min 100',
                        'less_than_equal_to'    => '* {field} max 999',
                        'regex_match'           => '* La {field} es numérico.',
                        'is_unique'             => '* La {field} es único.'
                    ]
                ],
            ];

            $validation->setRules($rules);

            if (!$validation->run($data)) {
                return $this->response->setJson(['status' => 'error', 'errors' => $validation->getErrors()]);
            }

            $familia_bd = $this->modeloPieza->getFamilia($idfamilia);

            $data['idusuario'] = session('idusuario');

            if( $familia_bd ){
                if( $this->modeloPieza->modificarFamilia($data, $idfamilia) ){
                    return $this->response->setJson(['status' => 'ok', 'message' => 'Familia Modificada']);
                }
            }else{
                if( $this->modeloPieza->insertarFamilia($data) ){
                    return $this->response->setJson(['status' => 'ok', 'message' => 'Familia Registrada']);
                }
            }
        }

    }

    public function eliminarFamilia(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();
            
            exit();// POR EL MOMENTO NO DEBE ELIMINAR
            $idfamilia = $this->request->getVar('id');

            $eliminar = FALSE;
            $mensaje = "";

            $tablas = ['pieza'];
            foreach( $tablas as $t ){
                $total = $this->modeloPieza->verificarFamiliaTieneRegEnTablas($idfamilia,$t)['total'];
                if( $total > 0 ){
                    $mensaje .= "<div class='text-start'>La familia tiene $total registros en la tabla '$t'.</div>";
                    $eliminar = TRUE;
                }
            }

            if( $eliminar ){
                return $this->response->setJson(['status' => 'error', 'message' => $mensaje]);
            }

            if( $this->modeloPieza->eliminarFamilia($idfamilia) ){
                return $this->response->setJson(['status' => 'ok', 'message' => 'Familia Eliminada.']);
            }

        }
    }

    //MARCAS
    function ListarMarcas(){
        if ($this->request->isAJAX()) {
            if (!session('idusuario')) {
                exit();
            }

            $marcas = $this->modeloPieza->getMarcas();
            
            $data = [];

            foreach ($marcas as $row) {
                $data[] = [
                    "id"          => $row['idmarca'],
                    "marca"       => $row['marca'],
                    "abreviatura" => $row['abrev'],
                    "idusuario"   => $row['idusuario2'],
                ];
            }

            echo json_encode(["data" => $data]);
        }
    }

    public function registrarMarca(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')){
                exit();
            }
            //print_r($_POST);exit();
            $marca   = trim($this->request->getVar('marca'));
            $abrev   = trim($this->request->getVar('abrev'));
            $idmarca = $this->request->getVar('idmarca_e');//para editar

            $validation = \Config\Services::validation();

            $data = [
                'marca' => $marca,
                'abrev' => $abrev,
            ];

            $regla_marca = 'required|max_length[50]|min_length[1]|is_unique[piezamarca.marca]';
            if( !empty($idmarca) ){
                $regla_marca = "required|max_length[50]|min_length[1]|is_unique[piezamarca.marca,idmarca,$idmarca]";
            }

            $rules = [
                'marca' => [
                    'label' => 'Marca', 
                    'rules' => $regla_marca,
                    'errors' => [
                        'required'    => '* La {field} es requerida.',
                        'max_length'  => '* {field} max 50',
                        'min_length'  => '* {field} min 1',
                        'is_unique'   => '* La {field} es único.'
                    ]
                ],
                'abrev' => [
                    'label' => 'Abreviatura', 
                    'rules' => 'required|max_length[10]',
                    'errors' => [
                        'required'    => '* La {field} es requerida.',
                        'max_length'  => '* {field} max 10',
                    ]
                ],
            ];

            $validation->setRules($rules);

            if (!$validation->run($data)) {
                return $this->response->setJson(['status' => 'error', 'errors' => $validation->getErrors()]);
            }

            $marca_bd = $this->modeloPieza->getMarca($idmarca);

            $data['idusuario'] = session('idusuario');

            if( $marca_bd ){
                if( $this->modeloPieza->modificarMarca($data, $idmarca) ){
                    return $this->response->setJson(['status' => 'ok', 'message' => 'Marca Modificada']);
                }
            }else{
                if( $this->modeloPieza->insertarMarca($data) ){
                    return $this->response->setJson(['status' => 'ok', 'message' => 'Marca Registrada']);
                }
            }
        }

    }

    public function eliminarMarca(){
        if( $this->request->isAJAX() ){
            if(!session('idusuario')) exit();

            exit();// POR EL MOMENTO NO DEBE ELIMINAR
            $idmarca = $this->request->getVar('id');

            $eliminar = FALSE;
            $mensaje = "";

            $tablas = ['pieza'];
            foreach( $tablas as $t ){
                $total = $this->modeloPieza->verificarMarcaTieneRegEnTablas($idmarca,$t)['total'];
                if( $total > 0 ){
                    $mensaje .= "<div class='text-start'>La marca tiene $total registros en la tabla '$t'.</div>";
                    $eliminar = TRUE;
                }
            }

            if( $eliminar ){
                return $this->response->setJson(['status' => 'error', 'message' => $mensaje]);
            }

            if( $this->modeloPieza->eliminarMarca($idmarca) ){
                return $this->response->setJson(['status' => 'ok', 'message' => 'Marca Eliminada.']);
            }

        }
    }



}