<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('css');?>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<?php echo $this->endSection();?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Reporte: Kardex Detallado por Producto</h4>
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
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Buscar producto (código o descripción)</label>
                                <select id="selPieza" class="form-select" style="width:100%"></select>
                                <small class="text-danger" id="err_idpieza"></small>
                            </div>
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
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Bodega</label>
                                <select id="selBodega" class="form-select">
                                    <?php foreach( $bodegas as $b ){ ?>
                                        <option value="<?=$b['idbodega']?>"><?=esc($b['bod_nombre'])?></option>
                                    <?php } ?>
                                </select>
                                <small class="text-danger" id="err_idbodega"></small>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Código</label>
                                <input type="text" id="txtCodigo" class="form-control" readonly>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Línea</label>
                                <input type="text" id="txtLinea" class="form-control" readonly>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Familia</label>
                                <input type="text" id="txtFamilia" class="form-control" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Producto</label>
                                <input type="text" id="txtProducto" class="form-control" readonly>
                            </div>

                            <div class="col-md-12">
                                <button type="button" class="btn btn-primary" id="btnGenerar"><i class="fa-solid fa-magnifying-glass"></i> Generar</button>
                                <button type="button" class="btn btn-success" id="btnExcel" disabled><i class="fa-solid fa-file-excel"></i> Exportar a Excel</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card" id="cardResultado" style="display:none">
                    <div class="card-header">
                        <strong id="tituloKardex"></strong>
                    </div>
                    <div class="card-body table-responsive" id="divListar"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection();?>

<?php echo $this->section('scripts');?>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
function esc(t){
    return $('<div>').text(t == null ? '' : t).html();
}

function limpiarErrores(){
    $("#err_idpieza,#err_desde,#err_hasta,#err_idbodega").text('');
}

function limpiarDatosPieza(){
    $("#txtCodigo,#txtLinea,#txtFamilia,#txtProducto").val('');
    $("#btnExcel").prop('disabled', true);
    $("#cardResultado").hide();
}

function pintarKardex(k){
    $("#tituloKardex").text(k.bodega + ' | Del ' + k.desde_f + ' al ' + k.hasta_f + ' | ' + k.codigo + ' - ' + k.desc);

    let html = '<table class="table table-bordered table-sm table-hover align-middle">' +
        '<thead class="table-light text-center"><tr>' +
        '<th>FECHA</th><th>TRANSACCIÓN</th><th>REFERENCIA</th>' +
        '<th>SALDO INICIAL</th><th>INGRESO</th><th>SALIDA</th><th>SALDO</th>' +
        '</tr></thead><tbody>';

    html += '<tr class="table-secondary"><td>' + k.desde_f + '</td><td>SALDO INICIAL</td><td></td>' +
            '<td class="text-end">' + k.saldo_inicial + '</td><td></td><td></td>' +
            '<td class="text-end fw-bold">' + k.saldo_inicial + '</td></tr>';

    if( k.movimientos.length == 0 ){
        html += '<tr><td colspan="7" class="text-center text-muted">No hay movimientos en el rango de fechas.</td></tr>';
    }

    k.movimientos.forEach(function(m){
        html += '<tr>' +
            '<td>' + m.fecha + '</td>' +
            '<td>' + esc(m.transaccion) + '</td>' +
            '<td>' + esc(m.referencia) + (m.antes ? '<div class="text-muted" style="font-size:.72em">' + esc(m.antes) + '</div>' : '') + '</td>' +
            '<td></td>' +
            '<td class="text-end">' + (m.ingreso > 0 ? m.ingreso : '') + '</td>' +
            '<td class="text-end">' + (m.salida > 0 ? m.salida : '') + '</td>' +
            '<td class="text-end fw-bold">' + m.saldo + '</td>' +
            '</tr>';
    });

    html += '</tbody><tfoot><tr class="fw-bold table-light"><td colspan="4" class="text-end">TOTALES</td>' +
            '<td class="text-end">' + k.total_ingreso + '</td><td class="text-end">' + k.total_salida + '</td>' +
            '<td class="text-end">' + k.saldo_final + '</td></tr></tfoot></table>';

    $("#divListar").html(html);
    $("#cardResultado").show();
}

$(function(){

    $("#selPieza").select2({
        theme: 'bootstrap-5',
        placeholder: 'Escriba código o descripción...',
        allowClear: true,
        minimumInputLength: 2,
        language: {
            inputTooShort: function(){ return 'Escriba al menos 2 caracteres'; },
            noResults: function(){ return 'Sin resultados'; },
            searching: function(){ return 'Buscando...'; }
        },
        ajax: {
            url: 'kardex-buscar-pieza',
            dataType: 'json',
            delay: 300,
            data: function(params){ return { search: params.term }; },
            processResults: function(data){ return { results: data }; }
        }
    });

    //Al elegir producto (por código o descripción) se llenan los demás campos
    $("#selPieza").on('select2:select', function(e){
        let d = e.params.data;
        $("#txtCodigo").val(d.codigo);
        $("#txtLinea").val(d.linea);
        $("#txtFamilia").val(d.familia);
        $("#txtProducto").val(d.desc);
        $("#btnExcel").prop('disabled', true);
        $("#cardResultado").hide();
        $("#err_idpieza").text('');
    });

    $("#selPieza").on('select2:clear', limpiarDatosPieza);

    //Al cambiar de bodega el kardex mostrado ya no corresponde
    $("#selBodega").on('change', function(){
        $("#btnExcel").prop('disabled', true);
        $("#cardResultado").hide();
    });

    $("#btnGenerar").on('click', function(){
        limpiarErrores();
        let btn = $(this);
        btn.prop('disabled', true);
        $("#btnExcel").prop('disabled', true);
        $("#divListar").html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> CARGANDO DATOS');
        $("#cardResultado").show();

        $.post('kardex-generar', {
            idbodega: $("#selBodega").val(),
            idpieza: $("#selPieza").val(),
            desde: $("#txtDesde").val(),
            hasta: $("#txtHasta").val()
        }, function(res){
            btn.prop('disabled', false);
            if( res.status == 'ok' ){
                pintarKardex(res.kardex);
                $("#btnExcel").prop('disabled', false);
            }else{
                $("#cardResultado").hide();
                $.each(res.errors, function(campo, msg){
                    $("#err_" + campo).text(msg);
                });
            }
        }, 'json').fail(function(){
            btn.prop('disabled', false);
            $("#cardResultado").hide();
            Swal.fire({ title: "No se pudo generar el kardex", icon: "error" });
        });
    });

    $("#btnExcel").on('click', function(){
        let q = $.param({
            idbodega: $("#selBodega").val(),
            idpieza: $("#selPieza").val(),
            desde: $("#txtDesde").val(),
            hasta: $("#txtHasta").val()
        });
        window.location.href = 'kardex-a-excel?' + q;
    });

});
</script>
<?php echo $this->endSection();?>