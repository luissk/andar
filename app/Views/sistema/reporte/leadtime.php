<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Reporte: Lead Time de Mantenimiento</h4>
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
                                <input type="date" id="txtDesde" class="form-control" value="<?=date('Y-m-d', strtotime('-90 days'))?>">
                                <small class="text-danger" id="err_desde"></small>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Hasta</label>
                                <input type="date" id="txtHasta" class="form-control" value="<?=date('Y-m-d')?>">
                                <small class="text-danger" id="err_hasta"></small>
                            </div>
                            <div class="col-md-8">
                                <button type="button" class="btn btn-primary" id="btnGenerar"><i class="fa-solid fa-magnifying-glass"></i> Generar</button>
                                <button type="button" class="btn btn-success" id="btnExcel" disabled><i class="fa-solid fa-file-excel"></i> Exportar a Excel</button>
                                <a class="btn btn-outline-secondary" role="button" href="traslados"><i class="fa-solid fa-arrow-left"></i> Traslados</a>
                            </div>
                            <div class="col-md-12">
                                <small class="text-muted">
                                    El rango de fechas filtra los retornos (promedios y detalle). Lo que está en Mantenimiento ahora se calcula siempre a la fecha de hoy.
                                    Se considera estancada una pieza con <?=(int)$diasEstancado?> días o más en Mantenimiento.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="divResultado" style="display:none">

                    <div class="row g-3 mb-3">
                        <div class="col-md-3"><div class="card h-100"><div class="card-body py-2">
                            <div class="text-muted small">En mantenimiento ahora</div>
                            <div class="fs-4 fw-bold" id="kpiPend">0</div><div class="small text-muted">unidades</div>
                        </div></div></div>
                        <div class="col-md-3"><div class="card h-100"><div class="card-body py-2">
                            <div class="text-muted small">Estancadas (<?=(int)$diasEstancado?> días o más)</div>
                            <div class="fs-4 fw-bold" id="kpiEst">0</div><div class="small text-muted">unidades</div>
                        </div></div></div>
                        <div class="col-md-3"><div class="card h-100"><div class="card-body py-2">
                            <div class="text-muted small">Lead time promedio del rango</div>
                            <div class="fs-4 fw-bold" id="kpiProm">—</div><div class="small text-muted">días por unidad recuperada</div>
                        </div></div></div>
                        <div class="col-md-3"><div class="card h-100"><div class="card-body py-2">
                            <div class="text-muted small">Unidades recuperadas en el rango</div>
                            <div class="fs-4 fw-bold" id="kpiRec">0</div><div class="small text-muted">con entrada identificada</div>
                        </div></div></div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary btn-tab active" data-tab="tabFamilias">Promedio por familia</button>
                                <button type="button" class="btn btn-outline-primary btn-tab" data-tab="tabDetalle">Detalle por retorno</button>
                                <button type="button" class="btn btn-outline-primary btn-tab" data-tab="tabPendientes">En mantenimiento ahora</button>
                                <button type="button" class="btn btn-outline-primary btn-tab" data-tab="tabDescuadres">Descuadres <span class="badge bg-secondary" id="badgeDesc">0</span></button>
                            </div>
                            <strong class="ms-3" id="tituloRango"></strong>
                        </div>
                        <div class="card-body table-responsive">
                            <div class="panel-tab" id="tabFamilias"></div>
                            <div class="panel-tab" id="tabDetalle" style="display:none"></div>
                            <div class="panel-tab" id="tabPendientes" style="display:none"></div>
                            <div class="panel-tab" id="tabDescuadres" style="display:none"></div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection();?>

<?php echo $this->section('scripts');?>
<script>
const METODOS = { 'GUIA': 'GUÍA', 'ANTIGUEDAD': 'ANTIGÜEDAD', 'SIN ENTRADA': 'SIN ENTRADA' };

function esc(t){
    return $('<div>').text(t == null ? '' : t).html();
}

function num(v){
    return (v === null || v === undefined) ? '—' : v;
}

function limpiarErrores(){
    $("#err_desde,#err_hasta").text('');
}

function tabla(cabeceras, filas, vacio){
    let h = '<table class="table table-bordered table-sm table-hover align-middle"><thead class="table-light text-center"><tr>';
    cabeceras.forEach(function(c){ h += '<th>' + c + '</th>'; });
    h += '</tr></thead><tbody>';
    if( filas.length == 0 ){
        h += '<tr><td colspan="' + cabeceras.length + '" class="text-center text-muted">' + vacio + '</td></tr>';
    }else{
        h += filas.join('');
    }
    return h + '</tbody></table>';
}

function pintarFamilias(r){
    let filas = r.familias.map(function(f){
        return '<tr>' +
            '<td>' + esc(f.familia) + '</td>' +
            '<td class="text-end">' + f.unidades + '</td>' +
            '<td class="text-end fw-bold">' + num(f.promedio) + '</td>' +
            '<td class="text-end">' + num(f.min) + '</td>' +
            '<td class="text-end">' + num(f.max) + '</td>' +
            '<td class="text-end">' + f.pendientes + '</td>' +
            '<td class="text-end' + (f.estancadas > 0 ? ' text-danger fw-bold' : '') + '">' + f.estancadas + '</td>' +
            '</tr>';
    });

    $("#tabFamilias").html(tabla(
        ['FAMILIA', 'UNID. RECUPERADAS', 'LEAD TIME PROMEDIO (DÍAS)', 'MÍNIMO', 'MÁXIMO', 'EN MANTENIMIENTO', 'ESTANCADAS'],
        filas, 'No hay datos de familias en el rango.'
    ));
}

function pintarDetalle(r){
    let filas = r.detalle.map(function(d){
        let clase = d.resultado == 'BAJA' ? ' class="table-secondary"' : '';
        return '<tr' + clase + '>' +
            '<td>' + d.fecha_ret + '</td>' +
            '<td>' + esc(d.num_ret) + '</td>' +
            '<td>' + esc(d.codigo) + '</td>' +
            '<td>' + esc(d.desc) + '</td>' +
            '<td>' + esc(d.familia) + '</td>' +
            '<td class="text-end">' + d.cant + '</td>' +
            '<td>' + (d.fecha_ent || '—') + '</td>' +
            '<td>' + esc(d.num_ent) + '</td>' +
            '<td>' + esc(d.ref_ent) + '</td>' +
            '<td class="text-end fw-bold">' + num(d.dias) + '</td>' +
            '<td class="text-center">' + (METODOS[d.metodo] || d.metodo) + '</td>' +
            '<td class="text-center">' + d.resultado + '</td>' +
            '</tr>';
    });

    $("#tabDetalle").html(
        '<div class="small text-muted mb-2">Las filas en gris son piezas que salieron de Mantenimiento hacia Baja: no cuentan en los promedios.</div>' +
        tabla(['RETORNO', 'N° TRASLADO', 'CÓDIGO', 'PRODUCTO', 'FAMILIA', 'CANT', 'ENTRADA', 'N° TRASLADO ENTRADA', 'REFERENCIA ENTRADA', 'DÍAS', 'MÉTODO', 'RESULTADO'],
              filas, 'No hay retornos en el rango.')
    );
}

function pintarPendientes(r){
    let filas = r.pendientes.map(function(p){
        return '<tr' + (p.estancado ? ' class="table-danger"' : '') + '>' +
            '<td>' + esc(p.codigo) + '</td>' +
            '<td>' + esc(p.desc) + '</td>' +
            '<td>' + esc(p.familia) + '</td>' +
            '<td>' + p.fecha_ent + '</td>' +
            '<td>' + esc(p.num_ent) + '</td>' +
            '<td>' + esc(p.ref) + '</td>' +
            '<td class="text-end">' + p.cant + '</td>' +
            '<td class="text-end fw-bold">' + p.dias + '</td>' +
            '<td class="text-center">' + (p.estancado ? '<span class="badge bg-danger">ESTANCADO</span>' : '') + '</td>' +
            '</tr>';
    });

    $("#tabPendientes").html(tabla(
        ['CÓDIGO', 'PRODUCTO', 'FAMILIA', 'ENTRADA', 'N° TRASLADO', 'REFERENCIA', 'CANT PENDIENTE', 'DÍAS EN MANTENIMIENTO', 'ALERTA'],
        filas, 'No hay piezas pendientes en Mantenimiento.'
    ));
}

function pintarDescuadres(r){
    let filas = r.descuadres.map(function(d){
        return '<tr>' +
            '<td>' + esc(d.codigo) + '</td>' +
            '<td>' + esc(d.desc) + '</td>' +
            '<td class="text-end">' + d.stock_mant + '</td>' +
            '<td class="text-end">' + d.pendiente + '</td>' +
            '</tr>';
    });

    $("#tabDescuadres").html(
        '<div class="small text-muted mb-2">El stock de Mantenimiento debería coincidir con lo pendiente según los traslados. Una diferencia suele venir de un ajuste hecho en Mantenimiento o de un retorno sin entrada registrada.</div>' +
        tabla(['CÓDIGO', 'PRODUCTO', 'STOCK EN MANTENIMIENTO', 'PENDIENTE SEGÚN TRASLADOS'], filas, 'Sin descuadres.')
    );
}

function pintarLeadTime(r){
    $("#tituloRango").text('Del ' + r.desde_f + ' al ' + r.hasta_f);

    $("#kpiPend").text(r.resumen.pendientes_unid);
    $("#kpiEst").text(r.resumen.estancadas_unid).toggleClass('text-danger', r.resumen.estancadas_unid > 0);
    $("#kpiProm").text(num(r.resumen.promedio_general));
    $("#kpiRec").text(r.resumen.unidades_recuperadas);
    $("#badgeDesc").text(r.descuadres.length).toggleClass('bg-warning text-dark', r.descuadres.length > 0).toggleClass('bg-secondary', r.descuadres.length == 0);

    pintarFamilias(r);
    pintarDetalle(r);
    pintarPendientes(r);
    pintarDescuadres(r);

    $("#divResultado").show();
}

function parametros(){
    return $.param({ desde: $("#txtDesde").val(), hasta: $("#txtHasta").val() });
}

function generar(){
    limpiarErrores();

    let btn = $("#btnGenerar");
    btn.prop('disabled', true);
    $("#btnExcel").prop('disabled', true);

    $.post('leadtime-generar', {
        desde: $("#txtDesde").val(),
        hasta: $("#txtHasta").val()
    }, function(res){
        btn.prop('disabled', false);
        if( res.status == 'ok' ){
            pintarLeadTime(res.reporte);
            $("#btnExcel").prop('disabled', false);
        }else{
            $("#divResultado").hide();
            $.each(res.errors, function(campo, msg){
                $("#err_" + campo).text(msg);
            });
        }
    }, 'json').fail(function(){
        btn.prop('disabled', false);
        Swal.fire({ title: "No se pudo generar el reporte", icon: "error" });
    });
}

$(function(){

    generar();

    $("#btnGenerar").on('click', generar);

    $("#txtDesde,#txtHasta").on('change', function(){
        $("#btnExcel").prop('disabled', true);
    });

    $("#btnExcel").on('click', function(){
        window.location.href = 'leadtime-a-excel?' + parametros();
    });

    //Pestañas
    $(".btn-tab").on('click', function(){
        $(".btn-tab").removeClass('active');
        $(this).addClass('active');
        $(".panel-tab").hide();
        $("#" + $(this).data('tab')).show();
    });

});
</script>
<?php echo $this->endSection();?>