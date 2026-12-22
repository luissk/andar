<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Reporte: Ingresos por Compra</h4>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Desde</label>
                                <input type="date" id="txtDesde" class="form-control" value="<?=date('Y-m-01')?>">
                                <small class="text-danger" id="err_desde"></small>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Hasta</label>
                                <input type="date" id="txtHasta" class="form-control" value="<?=date('Y-m-d')?>">
                                <small class="text-danger" id="err_hasta"></small>
                            </div>
                            <div class="col-md-8">
                                <button type="button" class="btn btn-primary" id="btnGenerar"><i class="fa-solid fa-magnifying-glass"></i> Generar</button>
                                <button type="button" class="btn btn-success" id="btnExcel" disabled><i class="fa-solid fa-file-excel"></i> Excel</button>
                                <button type="button" class="btn btn-danger" id="btnPdf" disabled><i class="fa-solid fa-file-pdf"></i> PDF (A4)</button>
                                <a class="btn btn-outline-secondary" role="button" href="compras"><i class="fa-solid fa-arrow-left"></i> Ingresos</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card" id="cardResultado" style="display:none">
                    <div class="card-header">
                        <strong id="tituloReporte"></strong>
                        <span class="text-muted ms-2" id="lblResumen"></span>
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
function esc(t){
    return $('<div>').text(t == null ? '' : t).html();
}

function limpiarErrores(){
    $("#err_desde,#err_hasta").text('');
}

function pintarReporte(r){
    $("#tituloReporte").text('Del ' + r.desde_f + ' al ' + r.hasta_f);
    $("#lblResumen").text(r.data.length + ' líneas | ' + r.unidades + ' unidades' + (r.conPrecio ? ' | Total con IGV: S/ ' + r.total_igv : ''));

    let cols = r.conPrecio ? 18 : 15;

    let html = '<table class="table table-bordered table-sm table-hover align-middle">' +
        '<thead class="table-light text-center"><tr>' +
        '<th>FECHA</th><th>TIPO DE DOCUMENTO</th><th>DOCUMENTO</th><th>SERIE</th><th>NÚMERO DE DOCUMENTO</th><th>FACTURA VINCULADA</th>' +
        '<th>ALMACÉN</th><th>CÓDIGO</th><th>PRODUCTO</th><th>CANTIDAD</th><th>LÍNEA</th><th>FAMILIA</th><th>MARCA</th><th>PROVEEDOR</th><th>ORIGEN</th>' +
        (r.conPrecio ? '<th>PRECIO UNIT. C/IGV</th><th>PRECIO UNIT. S/IGV</th><th>TOTAL C/IGV</th>' : '') +
        '</tr></thead><tbody>';

    if( r.data.length == 0 ){
        html += '<tr><td colspan="' + cols + '" class="text-center text-muted">No hay ingresos en el rango de fechas.</td></tr>';
    }

    r.data.forEach(function(f){
        html += '<tr>' +
            '<td>' + f.fecha + '</td>' +
            '<td class="text-center">' + esc(f.tipodoc) + '</td>' +
            '<td>' + esc(f.documento) + '</td>' +
            '<td>' + esc(f.serie) + '</td>' +
            '<td>' + esc(f.numero) + '</td>' +
            '<td>' + esc(f.factura) + '</td>' +
            '<td class="text-center">' + esc(f.almacen) + '</td>' +
            '<td>' + esc(f.codigo) + '</td>' +
            '<td>' + esc(f.producto) + '</td>' +
            '<td class="text-end">' + f.cantidad + '</td>' +
            '<td>' + esc(f.linea) + '</td>' +
            '<td>' + esc(f.familia) + '</td>' +
            '<td>' + esc(f.marca) + '</td>' +
            '<td>' + esc(f.proveedor) + '</td>' +
            '<td class="text-center">' + esc(f.origen) + '</td>' +
            (r.conPrecio ? '<td class="text-end">' + f.precio_igv + '</td><td class="text-end">' + f.precio_sin + '</td><td class="text-end">' + f.total_igv + '</td>' : '') +
            '</tr>';
    });

    html += '</tbody><tfoot><tr class="fw-bold table-light"><td colspan="9" class="text-end">TOTALES</td>' +
        '<td class="text-end">' + r.unidades + '</td><td colspan="5"></td>' +
        (r.conPrecio ? '<td colspan="2"></td><td class="text-end">' + r.total_igv + '</td>' : '') +
        '</tr></tfoot></table>';

    $("#divListar").html(html);
    $("#cardResultado").show();
}

function parametros(){
    return $.param({ desde: $("#txtDesde").val(), hasta: $("#txtHasta").val() });
}

function generar(){
    limpiarErrores();

    let btn = $("#btnGenerar");
    btn.prop('disabled', true);
    $("#btnExcel,#btnPdf").prop('disabled', true);
    $("#divListar").html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> CARGANDO DATOS');
    $("#cardResultado").show();

    $.post('ingresos-reporte-generar', {
        desde: $("#txtDesde").val(),
        hasta: $("#txtHasta").val()
    }, function(res){
        btn.prop('disabled', false);
        if( res.status == 'ok' ){
            pintarReporte(res.reporte);
            $("#btnExcel,#btnPdf").prop('disabled', false);
        }else{
            $("#cardResultado").hide();
            $.each(res.errors, function(campo, msg){
                $("#err_" + campo).text(msg);
            });
        }
    }, 'json').fail(function(){
        btn.prop('disabled', false);
        $("#cardResultado").hide();
        Swal.fire({ title: "No se pudo generar el reporte", icon: "error" });
    });
}

$(function(){

    generar();

    $("#btnGenerar").on('click', generar);

    $("#txtDesde,#txtHasta").on('change', function(){
        $("#btnExcel,#btnPdf").prop('disabled', true);
    });

    $("#btnExcel").on('click', function(){
        window.location.href = 'ingresos-reporte-excel?' + parametros();
    });

    $("#btnPdf").on('click', function(){
        window.open('ingresos-reporte-pdf?' + parametros(), '_blank');
    });

});
</script>
<?php echo $this->endSection();?>