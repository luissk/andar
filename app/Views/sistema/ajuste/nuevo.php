<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('css');?>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<?php echo $this->endSection();?>

<?php echo $this->section('contenido');?>
<?php
    $existe   = !empty($ajuste);
    $estado   = $existe ? $ajuste['aju_estado'] : 'BORRADOR';
    $claseEst = ($estado == 'APLICADO') ? 'bg-success' : (($estado == 'ANULADO') ? 'bg-secondary' : 'bg-warning text-dark');
    $dis      = $soloLectura ? 'disabled' : '';
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-8">
                <h4 class="mb-0">
                    <?php if( $existe ){ ?>
                        Ajuste de Inventario <?=esc($ajuste['numero'])?>
                        <span class="badge <?=$claseEst?>"><?=$estado?></span>
                    <?php }else{ ?>
                        Nuevo Ajuste de Inventario
                    <?php } ?>
                </h4>
            </div>
            <div class="col-sm-4 text-end">
                <a href="<?=base_url('ajustes')?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Volver</a>
                <?php if( $existe && $permisos['aplicar'] ){ ?>
                    <button type="button" class="btn btn-success" onclick="aplicar(<?=(int)$ajuste['idajuste']?>, '<?=esc($ajuste['numero'])?>')"><i class="fa-solid fa-check"></i> Aplicar</button>
                <?php } ?>
                <?php if( $existe && $permisos['anular'] ){ ?>
                    <button type="button" class="btn btn-danger" onclick="anular(<?=(int)$ajuste['idajuste']?>, '<?=esc($ajuste['numero'])?>')"><i class="fa-solid fa-ban"></i> Anular</button>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">

                <?php if( $estado == 'ANULADO' ){ ?>
                    <div class="alert alert-secondary">
                        <strong>Anulado</strong> el <?=date('d/m/Y H:i', strtotime($ajuste['aju_fechaanu']))?> por <?=esc($ajuste['anulador'])?>.
                        Motivo: <?=esc($ajuste['aju_motivoanu'])?>
                    </div>
                <?php }elseif( $estado == 'APLICADO' ){ ?>
                    <div class="alert alert-success">
                        <strong>Aplicado</strong> el <?=date('d/m/Y H:i', strtotime($ajuste['aju_fechaapl']))?> por <?=esc($ajuste['aplicador'])?>.
                        Este ajuste ya modificó el stock; para corregirlo debe anularlo.
                    </div>
                <?php }elseif( $soloLectura ){ ?>
                    <div class="alert alert-info">Este ajuste está en borrador. Solo puede editarlo quien lo registró o un Administrador.</div>
                <?php }else{ ?>
                    <div class="alert alert-info mb-3">
                        El stock del sistema se calcula de nuevo al guardar y otra vez al aplicar.
                        Si cambia por guías o devoluciones entre el conteo y la aplicación, deberá volver a contar esa pieza.
                        Las piezas sin conteo no se guardan.
                    </div>
                <?php } ?>

                <div class="card">
                    <div class="card-header"><strong>Datos del ajuste</strong></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Fecha del conteo</label>
                                <input type="date" id="txtFecha" class="form-control" max="<?=date('Y-m-d')?>" value="<?=$existe ? $ajuste['aju_fecha'] : date('Y-m-d')?>" <?=$dis?>>
                                <small class="text-danger" id="err_fecha"></small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Bodega</label>
                                <select id="selBodega" class="form-select" <?=($soloLectura || $existe) ? 'disabled' : ''?>>
                                    <?php foreach( $bodegas as $b ){ ?>
                                        <option value="<?=$b['idbodega']?>" <?=($existe && $ajuste['idbodega'] == $b['idbodega']) ? 'selected' : ''?>><?=esc($b['bod_nombre'])?></option>
                                    <?php } ?>
                                </select>
                                <small class="text-danger" id="err_idbodega"></small>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Alcance</label>
                                <select id="selAlcance" class="form-select" <?=$dis?>>
                                    <?php foreach( $alcances as $a ){ ?>
                                        <option value="<?=$a?>" <?=($existe && $ajuste['aju_alcance'] == $a) ? 'selected' : ''?>><?=$a?></option>
                                    <?php } ?>
                                </select>
                                <small class="text-danger" id="err_alcance"></small>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Modalidad</label>
                                <select id="selModalidad" class="form-select" <?=$dis?>>
                                    <?php foreach( $modalidades as $m ){ ?>
                                        <option value="<?=$m?>" <?=($existe && $ajuste['aju_modalidad'] == $m) ? 'selected' : ''?>><?=$m?></option>
                                    <?php } ?>
                                </select>
                                <small class="text-danger" id="err_modalidad"></small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Observación</label>
                                <input type="text" id="txtObs" class="form-control" maxlength="255" value="<?=$existe ? esc($ajuste['aju_obs']) : ''?>" <?=$dis?>>
                                <small class="text-danger" id="err_obs"></small>
                            </div>
                            <?php if( $existe ){ ?>
                                <div class="col-md-12">
                                    <small class="text-muted">Registrado por <?=esc($ajuste['creador'])?> el <?=date('d/m/Y H:i', strtotime($ajuste['aju_fechareg']))?></small>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <strong>Detalle del conteo</strong>
                                <span class="text-muted ms-2" id="lblResumen"></span>
                            </div>
                            <?php if( !$soloLectura ){ ?>
                                <div class="col-md-4">
                                    <select id="selPieza" class="form-select" style="width:100%"></select>
                                </div>
                                <div class="col-md-2 text-end">
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnTodas" title="Agrega todas las piezas del sistema para contarlas"><i class="fa-solid fa-list"></i> Cargar todas</button>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-sm align-middle" id="tblItems">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width:40px">#</th>
                                    <th>CÓDIGO</th>
                                    <th>DESCRIPCIÓN</th>
                                    <th>STOCK SISTEMA</th>
                                    <th>CONTEO</th>
                                    <th>DIF.</th>
                                    <th>ESTADO</th>
                                    <th>MOTIVO</th>
                                    <th>OBSERVACIÓN</th>
                                    <th style="width:40px"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                        <small class="text-danger" id="err_items" style="white-space:pre-line"></small>
                    </div>
                    <?php if( !$soloLectura ){ ?>
                        <div class="card-footer text-end">
                            <a href="<?=base_url('ajustes')?>" class="btn btn-secondary">Cancelar</a>
                            <button type="button" class="btn btn-primary" id="btnGuardar"><i class="fa-solid fa-floppy-disk"></i> Guardar borrador</button>
                        </div>
                    <?php } ?>
                </div>

            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection();?>

<?php echo $this->section('scripts');?>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
const IDAJUSTE    = <?=$existe ? (int)$ajuste['idajuste'] : 0?>;
const SOLO_LECT   = <?=$soloLectura ? 'true' : 'false'?>;
const MOTIVOS     = <?=json_encode($motivos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?>;
const FILAS_INI   = <?=json_encode($filas, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?>;

function esc(t){
    return $('<div>').text(t == null ? '' : t).html();
}

function escAttr(t){
    return String(t == null ? '' : t).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function limpiarErrores(){
    $("#err_fecha,#err_idbodega,#err_alcance,#err_modalidad,#err_obs,#err_items").text('');
}

//Opciones de motivo segun el signo de la diferencia
function opcionesMotivo(dif, sel){
    let h = '<option value="">-- Motivo --</option>';
    MOTIVOS.forEach(function(m){
        if( dif < 0 && m.mot_signo == 'POSITIVO' ) return;
        if( dif > 0 && m.mot_signo == 'NEGATIVO' ) return;
        h += '<option value="' + m.idmotivo + '"' + (String(m.idmotivo) == String(sel) ? ' selected' : '') + '>' + esc(m.mot_nombre) + '</option>';
    });
    return h;
}

function renumerar(){
    $('#tblItems tbody tr').each(function(i){
        $(this).find('.nro').text(i + 1);
    });
}

function resumen(){
    let total = 0, conDif = 0, sinContar = 0;
    $('#tblItems tbody tr').each(function(){
        total++;
        let c = $(this).find('.inp-conteo').val();
        if( c === '' ){
            sinContar++;
        }else if( parseInt(c) != parseInt($(this).data('stock')) ){
            conDif++;
        }
    });
    $("#lblResumen").text(total + ' piezas | ' + sinContar + ' sin contar | ' + conDif + ' con diferencia');
}

function recalcFila(tr){
    let stock = parseInt(tr.data('stock'));
    let c     = tr.find('.inp-conteo').val();
    let selM  = tr.find('.sel-motivo');

    if( c === '' || isNaN(parseInt(c)) ){
        tr.find('.td-dif').text('');
        tr.find('.td-estado').html('');
        selM.html('<option value="">--</option>').prop('disabled', true);
        tr.removeClass('table-warning');
        resumen();
        return;
    }

    let dif = parseInt(c) - stock;

    if( dif == 0 ){
        tr.find('.td-dif').text('0').removeClass('text-danger text-primary');
        tr.find('.td-estado').html('<span class="badge bg-success">CONFORME</span>');
        selM.html('<option value="">--</option>').prop('disabled', true);
        tr.removeClass('table-warning');
    }else{
        let actual = selM.val() || tr.data('idmotivo') || '';
        tr.find('.td-dif').text(dif > 0 ? '+' + dif : dif).toggleClass('text-danger', dif < 0).toggleClass('text-primary', dif > 0);
        tr.find('.td-estado').html(dif < 0 ? '<span class="badge bg-danger">FALTANTE</span>' : '<span class="badge bg-primary">SOBRANTE</span>');
        selM.html(opcionesMotivo(dif, actual)).prop('disabled', SOLO_LECT);
        tr.data('idmotivo', selM.val() || '');
        tr.addClass('table-warning');
    }

    resumen();
}

function agregarFila(f){
    if( $('#fila_' + f.idpieza).length ) return false;

    let dis = SOLO_LECT ? ' disabled' : '';
    let quitar = SOLO_LECT ? '' : '<button type="button" class="btn btn-sm text-danger btn-quitar" title="Quitar"><i class="fas fa-trash"></i></button>';

    let tr = $('<tr id="fila_' + f.idpieza + '">').data('idpieza', f.idpieza).data('stock', f.stock).data('idmotivo', f.idmotivo || '');

    tr.append('<td class="text-center nro"></td>');
    tr.append('<td>' + esc(f.codigo) + '</td>');
    tr.append('<td>' + esc(f.desc) + '</td>');
    tr.append('<td class="text-end">' + f.stock + '</td>');
    tr.append('<td style="width:110px"><input type="number" min="0" step="1" class="form-control form-control-sm text-end inp-conteo" value="' + (f.conteo === null || f.conteo === undefined ? '' : f.conteo) + '"' + dis + '></td>');
    tr.append('<td class="text-end fw-bold td-dif"></td>');
    tr.append('<td class="text-center td-estado"></td>');
    tr.append('<td style="min-width:190px"><select class="form-select form-select-sm sel-motivo" disabled></select></td>');
    tr.append('<td style="min-width:200px"><input type="text" maxlength="255" class="form-control form-control-sm inp-obs" value="' + escAttr(f.obs) + '"' + dis + '></td>');
    tr.append('<td class="text-center">' + quitar + '</td>');

    $('#tblItems tbody').append(tr);

    recalcFila(tr);
    renumerar();
    return tr;
}

function aplicar(id, numero){
    Swal.fire({
        title: 'Aplicar ' + numero,
        text: 'Se modificará el stock del sistema con las diferencias de este ajuste. Esta acción no se puede editar; solo se corrige anulándola.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, aplicar',
        cancelButtonText: 'Cancelar'
    }).then(function(r){
        if( !r.isConfirmed ) return;

        $.post('aplicar-ajuste', { idajuste: id }, function(res){
            if( res.status == 'ok' ){
                Swal.fire({ title: res.message, icon: 'success' }).then(function(){ window.location.href = 'ajustes'; });
            }else{
                Swal.fire({ title: 'No se pudo aplicar', text: res.message, icon: 'error' });
            }
        }, 'json').fail(function(){
            Swal.fire({ title: 'No se pudo aplicar el ajuste', icon: 'error' });
        });
    });
}

function anular(id, numero){
    Swal.fire({
        title: 'Anular ' + numero,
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

        $.post('anular-ajuste', { idajuste: id, motivo: r.value }, function(res){
            if( res.status == 'ok' ){
                Swal.fire({ title: res.message, icon: 'success' }).then(function(){ window.location.href = 'ajustes'; });
            }else{
                Swal.fire({ title: 'No se pudo anular', text: res.message, icon: 'error' });
            }
        }, 'json').fail(function(){
            Swal.fire({ title: 'No se pudo anular el ajuste', icon: 'error' });
        });
    });
}

$(function(){

    //Filas ya guardadas (edicion o solo lectura)
    FILAS_INI.forEach(function(f){ agregarFila(f); });
    resumen();

    //Eventos de la tabla
    $('#tblItems tbody').on('input', '.inp-conteo', function(){
        recalcFila($(this).closest('tr'));
    });

    $('#tblItems tbody').on('change', '.sel-motivo', function(){
        $(this).closest('tr').data('idmotivo', $(this).val() || '');
    });

    $('#tblItems tbody').on('click', '.btn-quitar', function(){
        $(this).closest('tr').remove();
        renumerar();
        resumen();
    });

    if( SOLO_LECT ) return;

    //Si cambia la bodega, el stock de las filas ya no sirve: se quitan para volver a cargarlas
    let bodegaPrev = $("#selBodega").val();
    $("#selBodega").on('change', function(){
        let nueva = $(this).val();

        if( $('#tblItems tbody tr').length == 0 ){
            bodegaPrev = nueva;
            return;
        }

        Swal.fire({
            title: 'Cambiar bodega',
            text: 'Se quitarán las piezas ya agregadas, porque el stock depende de la bodega.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, cambiar',
            cancelButtonText: 'Cancelar'
        }).then(function(r){
            if( r.isConfirmed ){
                $('#tblItems tbody').empty();
                bodegaPrev = nueva;
                resumen();
            }else{
                $("#selBodega").val(bodegaPrev);
            }
        });
    });

    //Agregar pieza por codigo o descripcion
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
            url: 'ajuste-buscar-pieza',
            dataType: 'json',
            delay: 300,
            data: function(params){ return { search: params.term, idbodega: $("#selBodega").val() }; },
            processResults: function(data){ return { results: data }; }
        }
    });

    $("#selPieza").on('select2:select', function(e){
        let d = e.params.data;
        let tr = agregarFila({ idpieza: d.id, codigo: d.codigo, desc: d.desc, stock: d.stock, conteo: null, idmotivo: '', obs: '' });

        $("#selPieza").val(null).trigger('change');

        if( tr === false ){
            Swal.fire({ title: 'La pieza ya está en la lista', icon: 'info', timer: 1500, showConfirmButton: false });
        }else{
            tr.find('.inp-conteo').focus();
        }
    });

    //Cargar todas las piezas (inventario general)
    $("#btnTodas").on('click', function(){
        let btn = $(this);
        btn.prop('disabled', true);

        $.post('ajuste-todas-piezas', { idbodega: $("#selBodega").val() }, function(res){
            btn.prop('disabled', false);
            if( res.status == 'ok' ){
                res.data.forEach(function(p){
                    agregarFila({ idpieza: p.idpieza, codigo: p.codigo, desc: p.desc, stock: p.stock, conteo: null, idmotivo: '', obs: '' });
                });
                renumerar();
                resumen();
            }
        }, 'json').fail(function(){
            btn.prop('disabled', false);
            Swal.fire({ title: 'No se pudieron cargar las piezas', icon: 'error' });
        });
    });

    //Guardar borrador
    $("#btnGuardar").on('click', function(){
        limpiarErrores();

        let items = [];
        $('#tblItems tbody tr').each(function(){
            let tr = $(this);
            let c  = tr.find('.inp-conteo').val();
            if( c === '' ) return;//sin conteo no se guarda

            items.push({
                idpieza: tr.data('idpieza'),
                conteo: c,
                idmotivo: tr.find('.sel-motivo').val() || '',
                obs: tr.find('.inp-obs').val()
            });
        });

        let btn = $(this);
        btn.prop('disabled', true);

        $.post('registro-ajuste', {
            idajuste: IDAJUSTE,
            fecha: $("#txtFecha").val(),
            idbodega: $("#selBodega").val(),
            alcance: $("#selAlcance").val(),
            modalidad: $("#selModalidad").val(),
            obs: $("#txtObs").val(),
            items: items
        }, function(res){
            btn.prop('disabled', false);

            if( res.status == 'ok' ){
                Swal.fire({ title: res.message, icon: 'success' }).then(function(){
                    window.location.href = 'ajustes';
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
            Swal.fire({ title: 'No se pudo guardar el ajuste', icon: 'error' });
        });
    });

});
</script>
<?php echo $this->endSection();?>