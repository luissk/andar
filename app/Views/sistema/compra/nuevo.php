<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('css');?>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<?php echo $this->endSection();?>

<?php echo $this->section('contenido');?>
<?php
    $existe = !empty($compra);
    if( $existe ){
        $claseEst = ($compra['com_estado'] == 'REGISTRADO') ? 'bg-success' : 'bg-secondary';
        $tipoNom  = isset($tiposDoc[$compra['com_tipodoc']]) ? $tiposDoc[$compra['com_tipodoc']] : '';
    }
?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-7">
                <h4 class="mb-0">
                    <?php if( $existe ){ ?>
                        Compra <?=esc($compra['codigo'])?>
                        <span class="badge <?=$claseEst?>"><?=$compra['com_estado']?></span>
                    <?php }else{ ?>
                        Registro de Ingresos
                    <?php } ?>
                </h4>
            </div>
            <div class="col-sm-5 text-end">
                <a href="<?=base_url('compras')?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Volver</a>
                <?php if( $existe && $puedeVincular ){ ?>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalFactura"><i class="fa-solid fa-link"></i> Vincular factura</button>
                <?php } ?>
                <?php if( $existe && $puedePrecio ){ ?>
                    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalPrecios"><i class="fa-solid fa-tags"></i> Registrar precios</button>
                <?php } ?>
                <?php if( $existe && $puedeAnular ){ ?>
                    <button type="button" class="btn btn-danger" onclick="anular(<?=(int)$compra['idcompra']?>, '<?=esc($compra['codigo'])?>')"><i class="fa-solid fa-ban"></i> Anular</button>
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

                <?php if( $compra['com_estado'] == 'ANULADO' ){ ?>
                    <div class="alert alert-secondary">
                        <strong>Anulada</strong> el <?=date('d/m/Y H:i', strtotime($compra['com_fechaanu']))?> por <?=esc($compra['anulador'])?>.
                        Motivo: <?=esc($compra['com_motivoanu'])?>
                    </div>
                <?php } ?>

                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-2"><label class="form-label fw-semibold">Fecha del documento</label><div><?=date('d/m/Y', strtotime($compra['com_fecha']))?></div></div>
                            <div class="col-md-2"><label class="form-label fw-semibold">Tipo de documento</label><div><?=$compra['com_tipodoc'].' '.esc($tipoNom)?></div></div>
                            <div class="col-md-2"><label class="form-label fw-semibold">Serie - Número</label><div><?=esc($compra['com_serie'].'-'.$compra['com_numero'])?></div></div>
                            <div class="col-md-4"><label class="form-label fw-semibold">Proveedor</label><div><?=esc($compra['pro_razon'])?> <span class="text-muted">(RUC <?=esc($compra['pro_ruc'])?>)</span></div></div>
                            <div class="col-md-2"><label class="form-label fw-semibold">Origen</label><div><?=esc($compra['com_origen'])?></div></div>
                            <div class="col-md-2"><label class="form-label fw-semibold">Almacén</label><div><?=esc($compra['bod_codigo'])?></div></div>
                            <div class="col-md-10"><label class="form-label fw-semibold">Observación</label><div><?=esc($compra['com_obs'])?></div></div>
                            <div class="col-md-12">
                                <small class="text-muted">Registrado por <?=esc($compra['creador'])?> el <?=date('d/m/Y H:i', strtotime($compra['com_fechareg']))?></small>
                                <?php if( $esAdmin && $compra['idusuario_pre'] ){ ?>
                                    <br><small class="text-muted">Precios registrados por <?=esc($compra['preciador'])?> el <?=date('d/m/Y H:i', strtotime($compra['com_fechapre']))?></small>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if( $compra['com_fac_serie'] !== null ){ ?>
                    <div class="alert alert-info">
                        <i class="fa-solid fa-link"></i> <strong>Factura vinculada:</strong>
                        <?=esc($compra['com_fac_serie'].'-'.$compra['com_fac_numero'])?>
                        del <?=date('d/m/Y', strtotime($compra['com_fac_fecha']))?>
                        (vinculada por <?=esc($compra['vinculador'])?> el <?=date('d/m/Y H:i', strtotime($compra['com_fac_fechareg']))?>)
                    </div>
                <?php }elseif( $compra['com_tipodoc'] == '09' && $compra['com_estado'] == 'REGISTRADO' ){ ?>
                    <div class="alert alert-warning mb-3">Ingreso por guía de remisión sin factura vinculada.</div>
                <?php } ?>

                <div class="card">
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width:40px">#</th><th>CÓDIGO</th><th>PRODUCTO</th><th>LÍNEA</th><th>FAMILIA</th><th>MARCA</th><th>CANT</th>
                                    <?php if( $esAdmin ){ ?>
                                        <th>PRECIO UNIT. C/IGV</th><th>PRECIO UNIT. S/IGV</th><th>TOTAL C/IGV</th><th>PRECIO DE LISTA</th>
                                    <?php } ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $totUn  = 0;
                                $totIgv = 0;
                                foreach( $detalle as $i => $d ){
                                    $totUn += (int)$d['cmd_cantidad'];
                                    $tot    = $d['cmd_precio'] !== null ? (int)$d['cmd_cantidad'] * (float)$d['cmd_precio'] : null;
                                    if( $tot !== null ) $totIgv += $tot;
                                ?>
                                    <tr>
                                        <td class="text-center"><?=$i + 1?></td>
                                        <td><?=esc($d['pie_codigo'])?></td>
                                        <td><?=esc($d['pie_desc'])?></td>
                                        <td><?=esc($d['linea'])?></td>
                                        <td><?=esc($d['familia'])?></td>
                                        <td><?=esc($d['marca'])?></td>
                                        <td class="text-end"><?=(int)$d['cmd_cantidad']?></td>
                                        <?php if( $esAdmin ){ ?>
                                            <td class="text-end"><?=$d['cmd_precio'] !== null ? number_format((float)$d['cmd_precio'], 2, '.', '') : '—'?></td>
                                            <td class="text-end"><?=$d['cmd_precio_sin_igv'] !== null ? number_format((float)$d['cmd_precio_sin_igv'], 2, '.', '') : '—'?></td>
                                            <td class="text-end"><?=$tot !== null ? number_format($tot, 2, '.', '') : '—'?></td>
                                            <td class="text-center">
                                                <?php if( (int)$d['cmd_actualizo'] === 1 ){ ?>
                                                    <span class="badge bg-success">Actualizado</span>
                                                    <div class="small text-muted">antes <?=number_format((float)$d['cmd_precio_ant'], 2, '.', '')?></div>
                                                <?php }elseif( $d['cmd_precio'] !== null ){ ?>
                                                    <span class="text-muted small"><?=((int)$d['cmd_actualiza'] === 1 && $compra['com_actualiza_precio'] == 1) ? 'sin cambio' : 'no seleccionado'?></span>
                                                <?php } ?>
                                            </td>
                                        <?php } ?>
                                    </tr>
                                <?php } ?>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold table-light">
                                    <td colspan="6" class="text-end">TOTALES</td>
                                    <td class="text-end"><?=$totUn?></td>
                                    <?php if( $esAdmin ){ ?>
                                        <td colspan="2"></td>
                                        <td class="text-end"><?=number_format($totIgv, 2, '.', '')?></td>
                                        <td></td>
                                    <?php } ?>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

<?php }else{ ?>

                <div class="card">
                    <div class="card-header"><strong>Datos del documento de ingreso</strong></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Fecha del documento</label>
                                <input type="date" id="txtFecha" class="form-control" max="<?=date('Y-m-d')?>" value="<?=date('Y-m-d')?>">
                                <small class="text-danger" id="err_fecha"></small>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Tipo de documento</label>
                                <select id="selTipoDoc" class="form-select">
                                    <option value="">-- Seleccione --</option>
                                    <?php foreach( $tiposDoc as $cod => $nom ){ ?>
                                        <option value="<?=$cod?>"><?=$cod.' '.esc($nom)?></option>
                                    <?php } ?>
                                </select>
                                <small class="text-danger" id="err_tipodoc"></small>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Serie</label>
                                <input type="text" id="txtSerie" class="form-control text-uppercase" maxlength="10" autocomplete="off">
                                <small class="text-danger" id="err_serie"></small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Número de documento</label>
                                <input type="text" id="txtNumero" class="form-control text-uppercase" maxlength="20" autocomplete="off">
                                <small class="text-danger" id="err_numero"></small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Almacén</label>
                                <input type="text" class="form-control" value="OPERATIVO" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Proveedor</label>
                                <select id="selProveedor" class="form-select" style="width:100%"></select>
                                <small class="text-danger" id="err_idproveedor"></small>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Origen</label>
                                <select id="selOrigen" class="form-select">
                                    <option value="">-- Seleccione --</option>
                                    <?php foreach( $origenes as $o ){ ?>
                                        <option value="<?=$o?>"><?=$o?></option>
                                    <?php } ?>
                                </select>
                                <small class="text-danger" id="err_origen"></small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Observación</label>
                                <input type="text" id="txtObs" class="form-control" maxlength="255">
                                <small class="text-danger" id="err_obs"></small>
                            </div>
                            <?php if( $esAdmin ){ ?>
                                <div class="col-md-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="chkActualiza" checked>
                                        <label class="form-check-label" for="chkActualiza">
                                            Actualizar el precio de lista de las piezas con el precio sin IGV (precio ÷ <?=number_format(1 + $igv, 2, '.', '')?>).
                                            Solo se actualiza si esta es la compra más reciente de cada pieza.
                                            Con esta casilla marcada, elija en cada fila cuáles piezas se actualizan.
                                        </label>
                                    </div>
                                </div>
                            <?php }else{ ?>
                                <div class="col-md-12"><small class="text-muted">Los precios los registra la jefatura después, desde la ficha de la compra.</small></div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-7"><strong>Piezas que ingresan</strong> <span class="text-muted ms-2" id="lblTotal"></span></div>
                            <div class="col-md-5">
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
                                    <th>LÍNEA</th>
                                    <th>FAMILIA</th>
                                    <th>MARCA</th>
                                    <th>CANT</th>
                                    <?php if( $esAdmin ){ ?>
                                        <th>PRECIO UNIT. C/IGV</th>
                                        <th>PRECIO UNIT. S/IGV</th>
                                        <th>TOTAL C/IGV</th>
                                        <th>ACTUALIZAR LISTA</th>
                                    <?php } ?>
                                    <th style="width:40px"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                        <small class="text-danger" id="err_items" style="white-space:pre-line"></small>
                    </div>
                    <div class="card-footer text-end">
                        <a href="<?=base_url('compras')?>" class="btn btn-secondary">Cancelar</a>
                        <button type="button" class="btn btn-primary" id="btnGuardar"><i class="fa-solid fa-floppy-disk"></i> Guardar ingreso</button>
                    </div>
                </div>

<?php } ?>

            </div>
        </div>
    </div>
</div>

<?php if( $existe && $puedeVincular ){ ?>
<div class="modal fade" id="modalFactura" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h1 class="modal-title fs-5">Vincular factura a <?=esc($compra['codigo'])?></h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">No vuelve a ingresar stock: solo relaciona la factura del proveedor con este ingreso por guía. Una factura puede vincularse a varias guías del mismo proveedor.</p>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Serie</label>
                        <input type="text" id="fSerie" class="form-control text-uppercase" maxlength="10" autocomplete="off">
                        <small class="text-danger" id="err_fserie"></small>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Número de factura</label>
                        <input type="text" id="fNumero" class="form-control text-uppercase" maxlength="20" autocomplete="off">
                        <small class="text-danger" id="err_fnumero"></small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Fecha de la factura</label>
                        <input type="date" id="fFecha" class="form-control" max="<?=date('Y-m-d')?>" value="<?=date('Y-m-d')?>">
                        <small class="text-danger" id="err_ffecha"></small>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnVincular">Vincular</button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<?php if( $existe && $puedePrecio ){ ?>
<div class="modal fade" id="modalPrecios" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h1 class="modal-title fs-5">Precios de <?=esc($compra['codigo'])?></h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Digite el precio unitario con IGV. El precio sin IGV se calcula dividiendo entre <?=number_format(1 + $igv, 2, '.', '')?>. Puede dejar vacía una pieza que no tenga precio todavía.</p>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light text-center">
                            <tr><th>CÓDIGO</th><th>PRODUCTO</th><th>CANT</th><th>PRECIO DE LISTA ACTUAL</th><th style="width:170px">PRECIO UNIT. C/IGV</th><th>PRECIO UNIT. S/IGV</th><th>ACTUALIZAR LISTA</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach( $detalle as $d ){ ?>
                                <tr>
                                    <td><?=esc($d['pie_codigo'])?></td>
                                    <td><?=esc($d['pie_desc'])?></td>
                                    <td class="text-end"><?=(int)$d['cmd_cantidad']?></td>
                                    <td class="text-end"><?=number_format((float)$d['pie_precio'], 2, '.', '')?></td>
                                    <td><input type="number" min="0" step="0.01" class="form-control form-control-sm text-end inp-precio-m" data-iddet="<?=(int)$d['idcompra_det']?>" value="<?=$d['cmd_precio'] !== null ? number_format((float)$d['cmd_precio'], 2, '.', '') : ''?>"></td>
                                    <td class="text-end td-sin-m"></td>
                                    <td class="text-center"><input type="checkbox" class="form-check-input chk-fila-m" <?=(int)$d['cmd_actualiza'] === 1 ? 'checked' : ''?> <?=$compra['com_actualiza_precio'] == 1 ? '' : 'disabled'?>></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="chkActualizaM" <?=$compra['com_actualiza_precio'] == 1 ? 'checked' : ''?>>
                    <label class="form-check-label" for="chkActualizaM">
                        Actualizar el precio de lista con el precio sin IGV. Solo se actualiza si esta es la compra más reciente de cada pieza. Con esta casilla marcada, elija en cada fila cuáles piezas se actualizan.
                    </label>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnGuardarPrecios">Guardar precios</button>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<?php echo $this->endSection();?>

<?php echo $this->section('scripts');?>
<?php if( !$existe ){ ?>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<?php } ?>

<script>
const IGV = <?=(float)$igv?>;

function esc(t){
    return $('<div>').text(t == null ? '' : t).html();
}

function sinIgv(p){
    return Math.round((p / (1 + IGV)) * 100) / 100;
}

//Mensajes del servidor con saltos de linea
function msjHtml(t){
    return esc(t).replace(/\n/g, '<br>');
}

function anular(id, codigo){
    Swal.fire({
        title: 'Anular ' + codigo,
        text: 'Se descontará el stock que ingresó a Operativo. Solo es posible si esas unidades siguen ahí.',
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

        $.post('anular-compra', { idcompra: id, motivo: r.value }, function(res){
            if( res.status == 'ok' ){
                Swal.fire({ title: res.message, icon: 'success' }).then(function(){ window.location.href = 'compras'; });
            }else{
                Swal.fire({ title: 'No se pudo anular', html: msjHtml(res.message), icon: 'error' });
            }
        }, 'json').fail(function(){
            Swal.fire({ title: 'No se pudo anular la compra', icon: 'error' });
        });
    });
}

<?php if( $existe ){ ?>
$(function(){

<?php if( $puedeVincular ){ ?>
    $("#btnVincular").on('click', function(){
        $("#err_fserie,#err_fnumero,#err_ffecha").text('');

        let btn = $(this);
        btn.prop('disabled', true);

        $.post('vincular-factura', {
            idcompra: <?=(int)$compra['idcompra']?>,
            serie: $("#fSerie").val(),
            numero: $("#fNumero").val(),
            fecha: $("#fFecha").val()
        }, function(res){
            btn.prop('disabled', false);
            if( res.status == 'ok' ){
                Swal.fire({ title: res.message, icon: 'success' }).then(function(){ window.location.reload(); });
            }else if( res.errors ){
                $.each(res.errors, function(campo, msg){ $("#err_" + campo).text(msg); });
            }else{
                Swal.fire({ title: 'No se pudo vincular', html: msjHtml(res.message), icon: 'error' });
            }
        }, 'json').fail(function(){
            btn.prop('disabled', false);
            Swal.fire({ title: 'No se pudo vincular la factura', icon: 'error' });
        });
    });
<?php } ?>

<?php if( $puedePrecio ){ ?>
    function calcSinM(inp){
        let p = parseFloat(inp.val());
        inp.closest('tr').find('.td-sin-m').text( (isNaN(p) || p <= 0) ? '' : sinIgv(p).toFixed(2) );
    }

    $(".inp-precio-m").each(function(){ calcSinM($(this)); });
    $(".inp-precio-m").on('input', function(){ calcSinM($(this)); });

    //La casilla principal habilita o deshabilita las casillas de cada fila (conservan su marca)
    $("#chkActualizaM").on('change', function(){
        $('.chk-fila-m').prop('disabled', !$(this).is(':checked'));
    });

    $("#btnGuardarPrecios").on('click', function(){
        let items = [];
        $(".inp-precio-m").each(function(){
            items.push({
                iddet: $(this).data('iddet'),
                precio: $(this).val(),
                actualiza: $(this).closest('tr').find('.chk-fila-m').is(':checked') ? 1 : 0
            });
        });

        let btn = $(this);
        btn.prop('disabled', true);

        $.post('registrar-precios-compra', {
            idcompra: <?=(int)$compra['idcompra']?>,
            actualiza: $("#chkActualizaM").is(':checked') ? 1 : 0,
            items: items
        }, function(res){
            btn.prop('disabled', false);
            if( res.status == 'ok' ){
                Swal.fire({ title: 'Precios guardados', html: msjHtml(res.message), icon: 'success' }).then(function(){ window.location.reload(); });
            }else{
                Swal.fire({ title: 'No se pudieron guardar los precios', html: msjHtml(res.message), icon: 'error' });
            }
        }, 'json').fail(function(){
            btn.prop('disabled', false);
            Swal.fire({ title: 'No se pudieron guardar los precios', icon: 'error' });
        });
    });
<?php } ?>

});
<?php }else{ ?>
const ES_ADMIN = <?=$esAdmin ? 'true' : 'false'?>;

function limpiarErrores(){
    $("#err_fecha,#err_tipodoc,#err_serie,#err_numero,#err_idproveedor,#err_origen,#err_obs,#err_items").text('');
}

function renumerar(){
    $('#tblItems tbody tr').each(function(i){
        $(this).find('.nro').text(i + 1);
    });
}

function resumen(){
    if( !ES_ADMIN ) return;

    let total = 0, unidades = 0;
    $('#tblItems tbody tr').each(function(){
        unidades += parseInt($(this).find('.inp-cant').val()) || 0;
        total    += parseFloat($(this).find('.td-total').text()) || 0;
    });

    $("#lblTotal").text(unidades + ' unidades | Total con IGV: S/ ' + total.toFixed(2));
}

function recalcFila(tr){
    if( !ES_ADMIN ) return;

    let cant = parseInt(tr.find('.inp-cant').val()) || 0;
    let p    = parseFloat(tr.find('.inp-precio').val());

    if( isNaN(p) || p <= 0 ){
        tr.find('.td-sin').text('');
        tr.find('.td-total').text('');
    }else{
        tr.find('.td-sin').text(sinIgv(p).toFixed(2));
        tr.find('.td-total').text((cant * p).toFixed(2));
    }

    resumen();
}

function agregarFila(d){
    if( $('#fila_' + d.id).length ) return false;

    let tr = $('<tr id="fila_' + d.id + '">').data('idpieza', d.id);

    tr.append('<td class="text-center nro"></td>');
    tr.append('<td>' + esc(d.codigo) + '</td>');
    tr.append('<td>' + esc(d.desc) + '</td>');
    tr.append('<td>' + esc(d.linea) + '</td>');
    tr.append('<td>' + esc(d.familia) + '</td>');
    tr.append('<td>' + esc(d.marca) + '</td>');
    tr.append('<td style="width:100px"><input type="number" min="1" step="1" class="form-control form-control-sm text-end inp-cant"></td>');

    if( ES_ADMIN ){
        tr.append('<td style="width:140px"><input type="number" min="0" step="0.01" class="form-control form-control-sm text-end inp-precio"></td>');
        tr.append('<td class="text-end td-sin"></td>');
        tr.append('<td class="text-end td-total"></td>');
        tr.append('<td class="text-center"><input type="checkbox" class="form-check-input chk-fila" checked' + ($("#chkActualiza").is(':checked') ? '' : ' disabled') + '></td>');
    }

    tr.append('<td class="text-center"><button type="button" class="btn btn-sm text-danger btn-quitar" title="Quitar fila"><i class="fas fa-trash"></i></button></td>');

    $('#tblItems tbody').append(tr);
    renumerar();

    return tr;
}

function enviar(items){
    let btn = $("#btnGuardar");
    btn.prop('disabled', true);

    $.post('registro-compra', {
        fecha: $("#txtFecha").val(),
        tipodoc: $("#selTipoDoc").val(),
        serie: $("#txtSerie").val(),
        numero: $("#txtNumero").val(),
        idproveedor: $("#selProveedor").val(),
        origen: $("#selOrigen").val(),
        obs: $("#txtObs").val(),
        actualiza: (ES_ADMIN && $("#chkActualiza").is(':checked')) ? 1 : 0,
        items: items
    }, function(res){
        btn.prop('disabled', false);

        if( res.status == 'ok' ){
            Swal.fire({ title: 'Ingreso registrado', html: msjHtml(res.message), icon: 'success' }).then(function(){
                window.location.href = 'ver-compra-' + res.idcompra;
            });
        }else if( res.errors ){
            $.each(res.errors, function(campo, msg){
                $("#err_" + campo).text(msg);
            });
        }else{
            Swal.fire({ title: 'No se pudo guardar', html: msjHtml(res.message), icon: 'error' });
        }
    }, 'json').fail(function(){
        btn.prop('disabled', false);
        Swal.fire({ title: 'No se pudo guardar el ingreso', icon: 'error' });
    });
}

$(function(){

    $('#tblItems tbody').on('input', '.inp-cant,.inp-precio', function(){
        recalcFila($(this).closest('tr'));
    });

    //La casilla principal habilita o deshabilita las casillas de cada fila (conservan su marca)
    $("#chkActualiza").on('change', function(){
        $('#tblItems .chk-fila').prop('disabled', !$(this).is(':checked'));
    });

    $('#tblItems tbody').on('click', '.btn-quitar', function(){
        $(this).closest('tr').remove();
        renumerar();
        resumen();
    });

    $("#selProveedor").select2({
        theme: 'bootstrap-5',
        placeholder: 'Buscar proveedor (razón social o RUC)...',
        allowClear: true,
        minimumInputLength: 2,
        language: {
            inputTooShort: function(){ return 'Escriba al menos 2 caracteres'; },
            noResults: function(){ return 'Sin resultados'; },
            searching: function(){ return 'Buscando...'; }
        },
        ajax: {
            url: 'compra-buscar-proveedor',
            dataType: 'json',
            delay: 300,
            data: function(params){ return { search: params.term }; },
            processResults: function(data){ return { results: data }; }
        }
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
            url: 'compra-buscar-pieza',
            dataType: 'json',
            delay: 300,
            data: function(params){ return { search: params.term }; },
            processResults: function(data){ return { results: data }; }
        }
    });

    $("#selPieza").on('select2:select', function(e){
        let tr = agregarFila(e.params.data);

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
                precio: ES_ADMIN ? tr.find('.inp-precio').val() : '',
                actualiza: (ES_ADMIN && tr.find('.chk-fila').is(':checked')) ? 1 : 0
            });
        });

        let conPrecio = items.filter(function(i){ return i.precio !== '' && i.precio != null && i.actualiza == 1; }).length;

        if( ES_ADMIN && conPrecio > 0 && $("#chkActualiza").is(':checked') ){
            Swal.fire({
                title: 'Actualizar precio de lista',
                text: 'Se intentará actualizar el precio de lista de ' + conPrecio + ' pieza(s) con su precio sin IGV. Solo se actualiza si esta es la compra más reciente de cada pieza.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, guardar',
                cancelButtonText: 'Cancelar'
            }).then(function(r){
                if( r.isConfirmed ) enviar(items);
            });
        }else{
            enviar(items);
        }
    });

});
<?php } ?>
</script>
<?php echo $this->endSection();?>