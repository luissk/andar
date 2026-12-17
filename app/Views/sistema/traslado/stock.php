<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Reporte: Stock por Bodega</h4>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold mb-0">Buscar pieza</label>
                                <input type="text" id="txtBuscar" class="form-control" placeholder="Código o descripción">
                            </div>
                            <div class="col-md-8 text-end">
                                <button type="button" class="btn btn-success" id="btnExcel"><i class="fa-solid fa-file-excel"></i> Exportar a Excel</button>
                                <a class="btn btn-outline-secondary" role="button" href="traslados"><i class="fa-solid fa-arrow-left"></i> Traslados</a>
                            </div>
                            <div class="col-md-12">
                                <small class="text-muted">
                                    Total propio = Operativo + Mantenimiento + Obra + Baja. Proveedores son piezas de terceros que hoy están en obra y no suman al total propio.
                                    La bodega Reserva aparecerá cuando existan las guías internas.
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body table-responsive" id="divListar"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection();?>

<?php echo $this->section('scripts');?>
<script>
let miTabla = null;
let timerBuscar = null;

function esc(t){
    return $('<div>').text(t == null ? '' : t).html();
}

function pintarStock(res){
    if( miTabla ){
        miTabla.destroy();
        miTabla = null;
    }

    let html = '<table class="table table-bordered table-sm table-hover align-middle w-100" id="tblStock">' +
        '<thead class="table-light text-center"><tr>' +
        '<th>CÓDIGO</th><th>PRODUCTO</th><th>LÍNEA</th><th>FAMILIA</th><th>MARCA</th><th>PESO UNIT. (KG)</th>' +
        '<th>OPERATIVO</th><th>MANTENIMIENTO</th><th>OBRA</th><th>BAJA</th><th>TOTAL PROPIO</th><th>PROVEEDORES</th>' +
        '</tr></thead><tbody>';

    res.data.forEach(function(f){
        html += '<tr>' +
            '<td>' + esc(f.codigo) + '</td>' +
            '<td>' + esc(f.desc) + '</td>' +
            '<td>' + esc(f.linea) + '</td>' +
            '<td>' + esc(f.familia) + '</td>' +
            '<td>' + esc(f.marca) + '</td>' +
            '<td class="text-end">' + f.peso + '</td>' +
            '<td class="text-end' + (f.operativo < 0 ? ' text-danger fw-bold' : '') + '">' + f.operativo + '</td>' +
            '<td class="text-end">' + f.mantenimiento + '</td>' +
            '<td class="text-end">' + f.obra + '</td>' +
            '<td class="text-end">' + f.baja + '</td>' +
            '<td class="text-end fw-bold">' + f.total + '</td>' +
            '<td class="text-end">' + f.proveedores + '</td>' +
            '</tr>';
    });

    let t = res.totales;
    html += '</tbody><tfoot><tr class="fw-bold table-light">' +
        '<td colspan="6" class="text-end">TOTALES</td>' +
        '<td class="text-end">' + t.operativo + '</td>' +
        '<td class="text-end">' + t.mantenimiento + '</td>' +
        '<td class="text-end">' + t.obra + '</td>' +
        '<td class="text-end">' + t.baja + '</td>' +
        '<td class="text-end">' + t.total + '</td>' +
        '<td class="text-end">' + t.proveedores + '</td>' +
        '</tr></tfoot></table>';

    $("#divListar").html(html);

    miTabla = $('#tblStock').DataTable({
        pageLength: 50,
        order: [[0, 'asc']],
        language: {
            search: 'Filtrar:',
            lengthMenu: 'Mostrar _MENU_',
            info: 'Mostrando _START_ a _END_ de _TOTAL_',
            infoEmpty: 'Sin registros',
            zeroRecords: 'No hay piezas con ese criterio',
            paginate: { previous: 'Anterior', next: 'Siguiente' }
        }
    });
}

function listar(){
    $("#divListar").html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> CARGANDO DATOS');

    $.post('listar-stock-bodegas', { cri: $("#txtBuscar").val() }, function(res){
        if( res.status == 'ok' ){
            pintarStock(res);
        }
    }, 'json').fail(function(){
        $("#divListar").html('<span class="text-danger">No se pudo cargar el stock.</span>');
    });
}

$(function(){

    listar();

    //Buscador con debounce de 600 ms
    $("#txtBuscar").on('keyup', function(){
        clearTimeout(timerBuscar);
        timerBuscar = setTimeout(listar, 600);
    });

    $("#btnExcel").on('click', function(){
        window.location.href = 'stock-bodegas-a-excel?' + $.param({ cri: $("#txtBuscar").val() });
    });

});
</script>
<?php echo $this->endSection();?>