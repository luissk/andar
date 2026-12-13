<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Reporte: Traslados Internos entre Bodegas</h4>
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
                                <a class="btn btn-outline-secondary" role="button" href="traslados"><i class="fa-solid fa-arrow-left"></i> Traslados</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card" id="cardResultado" style="display:none">
                    <div class="card-header">
                        <strong id="tituloReporte"></strong>
                        <span class="text-muted ms-2" id="lblResumen"></span>
                        <div><small class="text-muted">Las referencias en rosado comparten pieza y guía: es la entrada y el retorno de una misma pieza. El lead time aparece solo en los retornos de Mantenimiento a Operativo.</small></div>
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
    $("#lblResumen").text(r.data.length + ' movimientos | ' + r.unidades + ' unidades');

    let html = '<table class="table table-bordered table-sm table-hover align-middle">' +
        '<thead class="table-light text-center"><tr>' +
        '<th>FECHA</th><th>BODEGA SALIDA</th><th>BODEGA INGRESO</th><th>CÓDIGO</th><th>PRODUCTO</th>' +
        '<th>CANT</th><th>PROPIEDAD</th><th>MARCA</th><th>REFERENCIA</th><th>MOTIVO</th><th>LEAD TIME (DÍAS)</th>' +
        '</tr></thead><tbody>';

    if( r.data.length == 0 ){
        html += '<tr><td colspan="11" class="text-center text-muted">No hay traslados en el rango de fechas.</td></tr>';
    }

    r.data.forEach(function(f){
        html += '<tr>' +
            '<td>' + f.fecha + '</td>' +
            '<td class="text-center">' + esc(f.origen) + '</td>' +
            '<td class="text-center">' + esc(f.destino) + '</td>' +
            '<td>' + esc(f.codigo) + '</td>' +
            '<td>' + esc(f.desc) + '</td>' +
            '<td class="text-end">' + f.cant + '</td>' +
            '<td class="text-center">' + esc(f.propiedad) + '</td>' +
            '<td class="text-center">' + esc(f.marca) + '</td>' +
            '<td class="text-center"' + (f.par ? ' style="background:#f4cccc"' : '') + '>' + esc(f.referencia) + '</td>' +
            '<td class="text-center">' + esc(f.motivo) + '</td>' +
            '<td class="text-center fw-bold">' + esc(f.lead) + '</td>' +
            '</tr>';
    });

    html += '</tbody></table>';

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

    $.post('traslados-reporte-generar', {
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
        window.location.href = 'traslados-reporte-excel?' + parametros();
    });

    $("#btnPdf").on('click', function(){
        window.open('traslados-reporte-pdf?' + parametros(), '_blank');
    });

});
</script>
<?php echo $this->endSection();?>