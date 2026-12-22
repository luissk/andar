<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Inicio::index');
$routes->post('/', 'Inicio::index');
$routes->get('salir', 'Inicio::salir');
$routes->get('sistema', 'Inicio::sistema');

$routes->get('parametros', 'Parametros::index');
$routes->post('modificar-parametros', 'Parametros::modificarParametros');
$routes->post('eliminar-imagen', 'Parametros::eliminarImagen');
$routes->get('perfiles', 'Parametros::perfiles');

$routes->get('usuarios', 'Usuario::index');
$routes->get('mis-datos', 'Usuario::misDatos');
$routes->post('cambiar-password', 'Usuario::cambiarPassword');
$routes->post('listar-usuarios', 'Usuario::listarUsuarios');
$routes->post('registro-usuario', 'Usuario::registrarUsuario');
$routes->post('eliminar-usuario', 'Usuario::eliminarUsuario');

$routes->get('transportistas', 'Transportista::index');
$routes->post('listar-transportistas', 'Transportista::listarTransportistas');
$routes->post('registro-transportista', 'Transportista::registrarTransportista');
$routes->post('eliminar-transportista', 'Transportista::eliminarTransportista');

$routes->get('clientes', 'Cliente::index');
$routes->post('listar-clientes', 'Cliente::listarClientes');
$routes->post('registro-cliente', 'Cliente::registrarCliente');
$routes->post('eliminar-cliente', 'Cliente::eliminarCliente');

$routes->get('piezas', 'Pieza::index');
$routes->get('listar-piezas', 'Pieza::listarPiezas');
$routes->post('registro-pieza', 'Pieza::registrarPieza');
$routes->post('eliminar-pieza', 'Pieza::eliminarPieza');
$routes->get('piezas-a-excel', 'Pieza::reporteExcel');

$routes->get('linea-familia-marca', 'Pieza::lineasFamiliaMarca');
$routes->get('listar-lineas', 'Pieza::ListarLineas');
$routes->post('registrar-linea', 'Pieza::registrarLinea');
$routes->post('eliminar-linea', 'Pieza::eliminarLinea');

$routes->get('listar-familias', 'Pieza::ListarFamilias');
$routes->post('registrar-familia', 'Pieza::registrarFamilia');
$routes->post('eliminar-familia', 'Pieza::eliminarFamilia');

$routes->get('listar-marcas', 'Pieza::ListarMarcas');
$routes->post('registrar-marca', 'Pieza::registrarMarca');
$routes->post('eliminar-marca', 'Pieza::eliminarMarca');

$routes->post('correlativo-auto', 'Pieza::obtenerCorrelativo');

$routes->get('torres', 'Torre::index');
$routes->get('piezas-select-ajax', 'Torre::listarPiezasAjaxSelect2');
$routes->post('torres-ajax', 'Torre::listarTorresAjax');
$routes->post('detalle-torre-ajax', 'Torre::listarDetalleTorreAjax');
$routes->post('listar-torres', 'Torre::listarTorres');
$routes->post('registro-torre', 'Torre::registrarTorre');
$routes->post('eliminar-torre', 'Torre::eliminarTorre');
$routes->post('eliminar-plano', 'Torre::eliminarPlano');
$routes->post('detalle-torre-modal', 'Torre::modalDetalleTorre');
$routes->get('torre-a-excel-(:num)', 'Torre::reporteExcelTorre/$1');

$routes->get('presupuestos', 'Presupuesto::index');
$routes->post('listar-presupuestos', 'Presupuesto::listarPresupuestos');
$routes->get('nuevo-presupuesto', 'Presupuesto::nuevoPresupuesto');
$routes->get('clientes-select-ajax', 'Presupuesto::listarClientesAjaxSelect2');
$routes->get('torres-select-ajax', 'Presupuesto::listarTorresAjaxSelect2');
$routes->post('registro-presu', 'Presupuesto::registrarPresupuesto');
$routes->post('detalle-presu-modal', 'Presupuesto::modalDetallePresu');
$routes->get('editar-presupuesto-(:num)', 'Presupuesto::nuevoPresupuesto/$1');
$routes->get('pdf-presupuesto-(:num)', 'Presupuesto::pdfPresu/$1');
$routes->post('eliminar-presupuesto', 'Presupuesto::eliminarPresu');

$routes->get('word-presupuesto-(:num)', 'Presupuesto::wordPresu/$1');

$routes->get('guias', 'Guia::index');
$routes->post('listar-guias', 'Guia::listarGuias');
$routes->post('listar-presu', 'Guia::listarPresu');
$routes->get('nueva-guia-(:any)-(:num)', 'Guia::nuevaGuia/$1/$2');
$routes->get('editar-guia-(:any)-(:num)', 'Guia::nuevaGuia/$1/$2');
$routes->post('listar-provincias', 'Guia::listarProvincias');
$routes->post('listar-distritos', 'Guia::listarDistritos');
$routes->post('generar-guia', 'Guia::generarGuia');
$routes->post('eliminar-guia', 'Guia::eliminarGuia');
$routes->get('pdf-guia-(:num)-(:num)', 'Guia::pdfGuia/$1/$2');

//$routes->post('cambiar-estado', 'Guia::cambiarEstado');

$routes->get('devoluciones', 'Guia::devoluciones');
$routes->post('listar-guias-devo', 'Guia::listarGuiasDevo');
$routes->get('devolver-(:num)', 'Guia::Devolver/$1');
//$routes->post('generar-devolucion', 'Guia::generarDevolucion');
$routes->get('pdf-guia-ingreso-(:num)', 'Guia::imprimir_guia_devolucion/$1');
$routes->post('eliminar-devolucion', 'Guia::eliminarDevolucion');



$routes->post('guardar-devolucion', 'Guia::guardar_devolucion');
$routes->post('eliminar_devolucion_item', 'Guia::eliminar_devolucion_item');



$routes->get('proveedores', 'Proveedor::index');
$routes->get('listar-proveedores', 'Proveedor::listarProveedores');
$routes->post('registro-proveedor', 'Proveedor::registrarProveedor');
$routes->post('eliminar-proveedor', 'Proveedor::eliminarProveedor');


$routes->get('reportes-kardex', 'Reporte::index');
$routes->get('kardex-buscar-pieza', 'Reporte::buscarPiezas');
$routes->post('kardex-generar', 'Reporte::generarKardex');
$routes->get('kardex-a-excel', 'Reporte::kardexExcel');


$routes->get('ajustes', 'Ajuste::index');
$routes->post('listar-ajustes', 'Ajuste::listarAjustes');
$routes->get('nuevo-ajuste', 'Ajuste::nuevoAjuste');
$routes->get('editar-ajuste-(:num)', 'Ajuste::nuevoAjuste/$1');
$routes->get('ver-ajuste-(:num)', 'Ajuste::nuevoAjuste/$1');
$routes->get('ajuste-buscar-pieza', 'Ajuste::buscarPiezas');
$routes->post('ajuste-todas-piezas', 'Ajuste::todasPiezas');
$routes->post('registro-ajuste', 'Ajuste::registrarAjuste');
$routes->post('aplicar-ajuste', 'Ajuste::aplicarAjuste');
$routes->post('anular-ajuste', 'Ajuste::anularAjuste');
$routes->get('ajustes-a-excel', 'Ajuste::ajustesExcel');


$routes->get('traslados', 'Traslado::index');
$routes->post('listar-traslados', 'Traslado::listarTraslados');
$routes->get('nuevo-traslado', 'Traslado::nuevoTraslado');
$routes->get('ver-traslado-(:num)', 'Traslado::nuevoTraslado/$1');
$routes->get('traslado-buscar-pieza', 'Traslado::buscarPiezas');
$routes->get('traslado-buscar-guia', 'Traslado::buscarGuias');
$routes->post('registro-traslado', 'Traslado::registrarTraslado');
$routes->post('anular-traslado', 'Traslado::anularTraslado');
 
$routes->get('stock-bodegas', 'Traslado::stockBodegas');
$routes->post('listar-stock-bodegas', 'Traslado::listarStockBodegas');
$routes->get('stock-bodegas-a-excel', 'Traslado::stockBodegasExcel');


$routes->get('reportes-traslados', 'Reporte::trasladosReporte');
$routes->post('traslados-reporte-generar', 'Reporte::generarTrasladosReporte');
$routes->get('traslados-reporte-excel', 'Reporte::trasladosReporteExcel');
$routes->get('traslados-reporte-pdf', 'Reporte::trasladosReportePdf');


$routes->get('reportes-leadtime', 'Reporte::leadTime');
$routes->post('leadtime-generar', 'Reporte::generarLeadTime');
$routes->get('leadtime-a-excel', 'Reporte::leadTimeExcel');


$routes->get('compras', 'Compra::index');
$routes->post('listar-compras', 'Compra::listarCompras');
$routes->get('nueva-compra', 'Compra::nuevaCompra');
$routes->get('ver-compra-(:num)', 'Compra::nuevaCompra/$1');
$routes->get('compra-buscar-pieza', 'Compra::buscarPiezas');
$routes->get('compra-buscar-proveedor', 'Compra::buscarProveedores');
$routes->post('registro-compra', 'Compra::registrarCompra');
$routes->post('vincular-factura', 'Compra::vincularFactura');
$routes->post('registrar-precios-compra', 'Compra::registrarPrecios');
$routes->post('anular-compra', 'Compra::anularCompra');
 
$routes->get('reportes-ingresos', 'Compra::reporteIngresos');
$routes->post('ingresos-reporte-generar', 'Compra::generarReporteIngresos');
$routes->get('ingresos-reporte-excel', 'Compra::reporteIngresosExcel');
$routes->get('ingresos-reporte-pdf', 'Compra::reporteIngresosPdf');