<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Traslados Internos</h4>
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
                            <div class="col-md-2">
                                <label class="form-label fw-semibold mb-0">Desde</label>
                                <input type="date" id="txtDesde" class="form-control" value="<?=date('Y-m-01')?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold mb-0">Hasta</label>
                                <input type="date" id="txtHasta" class="form-control" value="<?=date('Y-m-d')?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold mb-0">Bodega salida</label>
                                <select id="selOrigen" class="form-select">
                                    <option value="0">TODAS</option>
                                    <?php foreach( $bodegas as $b ){ ?>
                                        <option value="<?=$b['idbodega']?>"><?=esc($b['bod_nombre'])?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold mb-0">Bodega ingreso</label>
                                <select id="selDestino" class="form-select">
                                    <option value="0">TODAS</option>
                                    <?php foreach( $bodegas as $b ){ ?>
                                        <option value="<?=$b['idbodega']?>"><?=esc($b['bod_nombre'])?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold mb-0">Estado</label>
                                <select id="selEstado" class="form-select">
                                    <option value="">TODOS</option>
                                    <option value="REGISTRADO">REGISTRADO</option>
                                    <option value="ANULADO">ANULADO</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold mb-0">Buscar</label>
                                <input type="text" id="txtBuscar" class="form-control" placeholder="N°, usuario u observación">
                            </div>
                            <div class="col-md-12 text-end">
                                <a class="btn btn-outline-secondary" role="button" href="stock-bodegas"><i class="fa-solid fa-warehouse"></i> Stock por bodega</a>
                                <a class="btn btn-warning" role="button" href="nuevo-traslado"><i class="fa-solid fa-plus"></i> Nuevo Traslado</a>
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

function badgeEstado(e){
    let clase = (e == 'REGISTRADO') ? 'bg-success' : 'bg-secondary';
    return '<span class="badge ' + clase + '">' + e + '</span>';
}

function pintarLista(data){
    if( miTabla ){
        miTabla.destroy();
        miTabla = null;
    }

    let html = '<table class="table table-bordered table-sm table-hover align-middle w-100" id="tblTraslados">' +
        '<thead class="table-light text-center"><tr>' +
        '<th>N°</th><th>FECHA</th><th>BODEGA SALIDA</th><th>BODEGA INGRESO</th>' +
        '<th>PIEZAS</th><th>UNIDADES</th><th>ESTADO</th><th>REGISTRÓ</th><th>OBSERVACIÓN</th><th style="width:100px">ACCIONES</th>' +
        '</tr></thead><tbody>';

    data.forEach(function(t){
        let acc = '<a class="btn btn-sm text-primary" title="Ver" href="ver-traslado-' + t.id + '"><i class="fas fa-eye"></i></a>';
        if( t.permisos.anular ){
            acc += '<button class="btn btn-sm text-danger" title="Anular" onclick="anular(' + t.id + ', \'' + esc(t.numero) + '\')"><i class="fas fa-ban"></i></button>';
        }

        html += '<tr>' +
            '<td>' + esc(t.numero) + '</td>' +
            '<td>' + t.fecha + '</td>' +
            '<td>' + esc(t.origen) + '</td>' +
            '<td>' + esc(t.destino) + '</td>' +
            '<td class="text-end">' + t.piezas + '</td>' +
            '<td class="text-end">' + t.unidades + '</td>' +
            '<td class="text-center">' + badgeEstado(t.estado) + '</td>' +
            '<td>' + esc(t.creador) + '</td>' +
            '<td>' + esc(t.obs) + '</td>' +
            '<td class="text-center">' + acc + '</td>' +
            '</tr>';
    });

    html += '</tbody></table>';

    $("#divListar").html(html);

    miTabla = $('#tblTraslados').DataTable({
        pageLength: 25,
        order: [[0, 'desc']],
        columnDefs: [{ orderable: false, targets: 9 }],
        language: {
            search: 'Filtrar:',
            lengthMenu: 'Mostrar _MENU_',
            info: 'Mostrando _START_ a _END_ de _TOTAL_',
            infoEmpty: 'Sin registros',
            zeroRecords: 'No hay traslados en el rango seleccionado',
            paginate: { previous: 'Anterior', next: 'Siguiente' }
        }
    });
}

function listar(){
    $("#divListar").html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> CARGANDO DATOS');

    $.post('listar-traslados', {
        desde: $("#txtDesde").val(),
        hasta: $("#txtHasta").val(),
        origen: $("#selOrigen").val(),
        destino: $("#selDestino").val(),
        estado: $("#selEstado").val(),
        cri: $("#txtBuscar").val()
    }, function(res){
        if( res.status == 'ok' ){
            pintarLista(res.data);
        }
    }, 'json').fail(function(){
        $("#divListar").html('<span class="text-danger">No se pudo cargar el listado.</span>');
    });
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
                Swal.fire({ title: res.message, icon: 'success' });
                listar();
            }else{
                Swal.fire({ title: 'No se pudo anular', text: res.message, icon: 'error' });
            }
        }, 'json').fail(function(){
            Swal.fire({ title: 'No se pudo anular el traslado', icon: 'error' });
        });
    });
}

$(function(){

    listar();

    $("#txtDesde,#txtHasta,#selOrigen,#selDestino,#selEstado").on('change', listar);

    //Buscador con debounce de 600 ms
    $("#txtBuscar").on('keyup', function(){
        clearTimeout(timerBuscar);
        timerBuscar = setTimeout(listar, 600);
    });

});
</script>
<?php echo $this->endSection();?>