<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('css');?>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<?php echo $this->endSection();?>

<?php echo $this->section('contenido');?>
<?php
    $existe  = !empty($traslado);
    $bajaId  = \App\Models\PiezaModel::BODEGA_BAJA;
    if( $existe ){
        $claseEst = ($traslado['tra_estado'] == 'REGISTRADO') ? 'bg-success' : 'bg-secondary';
    }
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-8">
                <h4 class="mb-0">
                    <?php if( $existe ){ ?>
                        Traslado Interno <?=esc($traslado['numero'])?>
                        <span class="badge <?=$claseEst?>"><?=$traslado['tra_estado']?></span>
                    <?php }else{ ?>
                        Registro de Traslados Internos
                    <?php } ?>
                </h4>
            </div>
            <div class="col-sm-4 text-end">
                <a href="<?=base_url('traslados')?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Volver</a>
                <?php if( $existe && $puedeAnular ){ ?>
                    <button type="button" class="btn btn-danger" onclick="anular(<?=(int)$traslado['idtraslado']?>, '<?=esc($traslado['numero'])?>')"><i class="fa-solid fa-ban"></i> Anular</button>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">

<?php if( $existe ){ ?>

                <?php if( $traslado['tra_estado'] == 'ANULADO' ){ ?>
                    <div class="alert alert-secondary">
                        <strong>Anulado</strong> el <?=date('d/m/Y H:i', strtotime($traslado['tra_fechaanu']))?> por <?=esc($traslado['anulador'])?>.
                        Motivo: <?=esc($traslado['tra_motivoanu'])?>
                    </div>
                <?php } ?>

                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-2"><label class="form-label fw-semibold">Fecha</label><div><?=date('d/m/Y', strtotime($traslado['tra_fecha']))?></div></div>
                            <div class="col-md-3"><label class="form-label fw-semibold">Bodega salida</label><div><?=esc($traslado['bodega_origen'])?></div></div>
                            <div class="col-md-3"><label class="form-label fw-semibold">Bodega ingreso</label><div><?=esc($traslado['bodega_destino'])?></div></div>
                            <div class="col-md-4"><label class="form-label fw-semibold">Observación</label><div><?=esc($traslado['tra_obs'])?></div></div>
                            <div class="col-md-12"><small class="text-muted">Registrado por <?=esc($traslado['creador'])?> el <?=date('d/m/Y H:i', strtotime($traslado['tra_fechareg']))?></small></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width:40px">#</th><th>CÓDIGO</th><th>PRODUCTO</th><th>CANT</th>
                                    <th>PROPIEDAD</th><th>MARCA</th><th>REFERENCIA</th><th>MOTIVO</th><th>OBSERVACIÓN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach( $detalle as $i => $d ){ ?>
                                    <tr>
                                        <td class="text-center"><?=$i + 1?></td>
                                        <td><?=esc($d['pie_codigo'])?></td>
                                        <td><?=esc($d['pie_desc'])?></td>
                                        <td class="text-end"><?=(int)$d['trd_cantidad']?></td>
                                        <td class="text-center">ANDAR</td>
                                        <td><?=esc($d['marca'])?></td>
                                        <td><?=$d['trd_interno'] == 1 ? 'INTERNO' : 'GR '.esc($d['trd_guia_nro'])?></td>
                                        <td><?=esc($d['mtr_nombre'])?></td>
                                        <td><?=esc($d['trd_obs'])?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

<?php }else{ ?>

                <div class="card">
                    <div class="card-header"><strong>Datos del traslado</strong></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Fecha</label>
                                <input type="text" class="form-control" value="<?=date('d/m/Y')?>" disabled>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Bodega salida</label>
                                <select id="selOrigen" class="form-select">
                                    <?php foreach( $bodegas as $b ){ if( $b['idbodega'] == $bajaId ) continue; ?>
                                        <option value="<?=$b['idbodega']?>"><?=esc($b['bod_nombre'])?></option>
                                    <?php } ?>
                                </select>
                                <small class="text-danger" id="err_idbodega_origen"></small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Bodega ingreso</label>
                                <select id="selDestino" class="form-select">
                                    <?php foreach( $bodegas as $b ){ ?>
                                        <option value="<?=$b['idbodega']?>"><?=esc($b['bod_nombre'])?></option>
                                    <?php } ?>
                                </select>
                                <small class="text-danger" id="err_idbodega_destino"></small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Observación</label>
                                <input type="text" id="txtObs" class="form-control" maxlength="255">
                                <small class="text-danger" id="err_obs"></small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-8"><strong>Piezas a trasladar</strong></div>
                            <div class="col-md-4">
                                <select id="selPieza" class="form-select" style="width:100%"></select>
                            </div>
                        </div>
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-sm align-middle" id="tblItems">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width:40px">#</th>
                                    <th>CÓDIGO</th>
                                    <th>PRODUCTO</th>
                                    <th>STOCK SALIDA</th>
                                    <th>CANT</th>
                                    <th>PROPIEDAD</th>
                                    <th>MARCA</th>
                                    <th>REFERENCIA</th>
                                    <th>MOTIVO</th>
                                    <th>OBSERVACIÓN</th>
                                    <th style="width:40px"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                        <small class="text-danger" id="err_items" style="white-space:pre-line"></small>
                    </div>
                    <div class="card-footer text-end">
                        <a href="<?=base_url('traslados')?>" class="btn btn-secondary">Cancelar</a>
                        <button type="button" class="btn btn-primary" id="btnGuardar"><i class="fa-solid fa-floppy-disk"></i> Guardar traslado</button>
                    </div>
                </div>

<?php } ?>

            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection();?>

<?php echo $this->section('scripts');?>
<?php if( !$existe ){ ?>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<?php } ?>

<script>
function esc(t){
    return $('<div>').text(t == null ? '' : t).html();
}

function anular(id, numero){
    Swal.fire({
        title: 'Anular ' + numero,
        text: 'Las piezas volverán a la bodega de salida. Solo es posible si siguen en la bodega de ingreso.',
        input: 'text',
        inputLabel: 'Motivo de la anulación',
        inputAttributes: { maxlength: 255 },
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Anular',
        cancelButtonText: 'Cancelar',
        inputValidator: function(v){
            if( !v || v.trim().length < 5 ) return 'Ingrese un motivo (mínimo 5 caracteres)';
        }
    }).then(function(r){
        if( !r.isConfirmed ) return;

        $.post('anular-traslado', { idtraslado: id, motivo: r.value }, function(res){
            if( res.status == 'ok' ){
                Swal.fire({ title: res.message, icon: 'success' }).then(function(){ window.location.href = 'traslados'; });
            }else{
                Swal.fire({ title: 'No se pudo anular', text: res.message, icon: 'error' });
            }
        }, 'json').fail(function(){
            Swal.fire({ title: 'No se pudo anular el traslado', icon: 'error' });
        });
    });
}

<?php if( !$existe ){ ?>
const ES_ADMIN    = <?=$esAdmin ? 'true' : 'false'?>;
const BODEGA_BAJA = <?=(int)$bajaId?>;
const PROPIEDAD   = 'ANDAR';
const MOTIVOS     = <?=json_encode($motivos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?>;

let origenPrev  = null;
let destinoPrev = null;

function limpiarErrores(){
    $("#err_idbodega_origen,#err_idbodega_destino,#err_obs,#err_items").text('');
}

function renumerar(){
    $('#tblItems tbody tr').each(function(i){
        $(this).find('.nro').text(i + 1);
    });
}

//El destino no puede ser igual al origen, y Baja solo para el Administrador
function ajustarDestino(){
    let o = $('#selOrigen').val();

    $('#selDestino option').each(function(){
        let v = $(this).val();
        $(this).prop('disabled', v == o || (v == BODEGA_BAJA && !ES_ADMIN));
    });

    if( $('#selDestino option:selected').prop('disabled') ){
        $('#selDestino option:not(:disabled)').first().prop('selected', true);
    }
}

function guardarPrevios(){
    origenPrev  = $('#selOrigen').val();
    destinoPrev = $('#selDestino').val();
}

//Motivos validos para la ruta origen>destino actual
function opcionesMotivo(sel){
    let ruta = $('#selOrigen').val() + '>' + $('#selDestino').val();
    let validos = MOTIVOS.filter(function(m){ return m.rutas.indexOf(ruta) !== -1; });

    if( !sel && validos.length == 1 ) sel = validos[0].idmotivo_tra;

    let h = '<option value="">-- Motivo --</option>';
    validos.forEach(function(m){
        h += '<option value="' + m.idmotivo_tra + '"' + (String(m.idmotivo_tra) == String(sel) ? ' selected' : '') + '>' + esc(m.mtr_nombre) + '</option>';
    });
    return h;
}

function iniciarReferencia(sel){
    sel.append(new Option('INTERNO', 'INTERNO', true, true));

    sel.select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Referencia',
        minimumInputLength: 0,
        language: {
            noResults: function(){ return 'Sin resultados'; },
            searching: function(){ return 'Buscando...'; }
        },
        ajax: {
            url: 'traslado-buscar-guia',
            dataType: 'json',
            delay: 300,
            data: function(params){ return { search: params.term || '' }; },
            processResults: function(data){ return { results: data }; }
        }
    });
}

function agregarFila(d){
    if( $('#fila_' + d.id).length ) return false;

    let tr = $('<tr id="fila_' + d.id + '">').data('idpieza', d.id);

    tr.append('<td class="text-center nro"></td>');
    tr.append('<td>' + esc(d.codigo) + '</td>');
    tr.append('<td>' + esc(d.desc) + '</td>');
    tr.append('<td class="text-end">' + d.stock + '</td>');
    tr.append('<td style="width:100px"><input type="number" min="1" max="' + d.stock + '" step="1" class="form-control form-control-sm text-end inp-cant"></td>');
    tr.append('<td class="text-center">' + PROPIEDAD + '</td>');
    tr.append('<td>' + esc(d.marca) + '</td>');
    tr.append('<td style="min-width:240px"><select class="sel-ref" style="width:100%"></select></td>');
    tr.append('<td style="min-width:150px"><select class="form-select form-select-sm sel-motivo">' + opcionesMotivo('') + '</select></td>');
    tr.append('<td style="min-width:160px"><input type="text" maxlength="255" class="form-control form-control-sm inp-obs"></td>');
    tr.append('<td class="text-center"><button type="button" class="btn btn-sm text-danger btn-quitar" title="Quitar fila"><i class="fas fa-trash"></i></button></td>');

    $('#tblItems tbody').append(tr);

    iniciarReferencia(tr.find('.sel-ref'));
    renumerar();

    return tr;
}

//Si cambian las bodegas, el stock y los motivos de las filas ya no sirven
function cambioBodegas(){
    if( $('#tblItems tbody tr').length == 0 ){
        ajustarDestino();
        guardarPrevios();
        return;
    }

    Swal.fire({
        title: 'Cambiar bodegas',
        text: 'Se quitarán las piezas ya agregadas, porque el stock y los motivos dependen de las bodegas.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, cambiar',
        cancelButtonText: 'Cancelar'
    }).then(function(r){
        if( r.isConfirmed ){
            $('#tblItems tbody').empty();
            ajustarDestino();
            guardarPrevios();
        }else{
            $('#selOrigen').val(origenPrev);
            ajustarDestino();
            $('#selDestino').val(destinoPrev);
        }
    });
}

$(function(){

    ajustarDestino();
    guardarPrevios();

    $('#selOrigen,#selDestino').on('change', cambioBodegas);

    $('#tblItems tbody').on('click', '.btn-quitar', function(){
        $(this).closest('tr').remove();
        renumerar();
    });

    $("#selPieza").select2({
        theme: 'bootstrap-5',
        placeholder: 'Agregar pieza (código o descripción)...',
        allowClear: true,
        minimumInputLength: 2,
        language: {
            inputTooShort: function(){ return 'Escriba al menos 2 caracteres'; },
            noResults: function(){ return 'Sin resultados'; },
            searching: function(){ return 'Buscando...'; }
        },
        ajax: {
            url: 'traslado-buscar-pieza',
            dataType: 'json',
            delay: 300,
            data: function(params){ return { search: params.term, origen: $('#selOrigen').val() }; },
            processResults: function(data){ return { results: data }; }
        }
    });

    $("#selPieza").on('select2:select', function(e){
        let d  = e.params.data;
        let tr = agregarFila(d);

        $("#selPieza").val(null).trigger('change');

        if( tr === false ){
            Swal.fire({ title: 'La pieza ya está en la lista', icon: 'info', timer: 1500, showConfirmButton: false });
        }else{
            tr.find('.inp-cant').focus();
        }
    });

    $("#btnGuardar").on('click', function(){
        limpiarErrores();

        let items = [];
        $('#tblItems tbody tr').each(function(){
            let tr = $(this);
            items.push({
                idpieza: tr.data('idpieza'),
                cantidad: tr.find('.inp-cant').val(),
                idmotivo: tr.find('.sel-motivo').val() || '',
                ref: tr.find('.sel-ref').val() || '',
                obs: tr.find('.inp-obs').val()
            });
        });

        let btn = $(this);
        btn.prop('disabled', true);

        $.post('registro-traslado', {
            idbodega_origen: $("#selOrigen").val(),
            idbodega_destino: $("#selDestino").val(),
            obs: $("#txtObs").val(),
            items: items
        }, function(res){
            btn.prop('disabled', false);

            if( res.status == 'ok' ){
                Swal.fire({ title: res.message, icon: 'success' }).then(function(){
                    window.location.href = 'traslados';
                });
            }else if( res.errors ){
                $.each(res.errors, function(campo, msg){
                    $("#err_" + campo).text(msg);
                });
            }else{
                Swal.fire({ title: 'No se pudo guardar', text: res.message, icon: 'error' });
            }
        }, 'json').fail(function(){
            btn.prop('disabled', false);
            Swal.fire({ title: 'No se pudo guardar el traslado', icon: 'error' });
        });
    });

});
<?php } ?>
</script>
<?php echo $this->endSection();?>