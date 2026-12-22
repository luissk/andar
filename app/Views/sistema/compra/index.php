<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Registro de Ingresos (Compras)</h4>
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
                                <label class="form-label fw-semibold mb-0">Tipo de documento</label>
                                <select id="selTipo" class="form-select">
                                    <option value="">TODOS</option>
                                    <?php foreach( $tiposDoc as $cod => $nom ){ ?>
                                        <option value="<?=$cod?>"><?=$cod.' '.esc($nom)?></option>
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
                            <div class="col-md-4">
                                <label class="form-label fw-semibold mb-0">Buscar</label>
                                <input type="text" id="txtBuscar" class="form-control" placeholder="N°, serie, número, proveedor o usuario">
                            </div>
                            <div class="col-md-12 text-end">
                                <a class="btn btn-outline-secondary" role="button" href="reportes-ingresos"><i class="fa-solid fa-file-lines"></i> Reporte de ingresos</a>
                                <a class="btn btn-warning" role="button" href="nueva-compra"><i class="fa-solid fa-plus"></i> Nuevo Ingreso</a>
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

    let html = '<table class="table table-bordered table-sm table-hover align-middle w-100" id="tblCompras">' +
        '<thead class="table-light text-center"><tr>' +
        '<th>N°</th><th>FECHA</th><th>TIPO DOC.</th><th>DOCUMENTO</th><th>PROVEEDOR</th><th>ORIGEN</th>' +
        '<th>PIEZAS</th><th>UNIDADES</th><th>FACTURA VINCULADA</th><th>ESTADO</th><th>REGISTRÓ</th><th style="width:100px">ACCIONES</th>' +
        '</tr></thead><tbody>';

    data.forEach(function(c){
        let acc = '<a class="btn btn-sm text-primary" title="Ver" href="ver-compra-' + c.id + '"><i class="fas fa-eye"></i></a>';
        if( c.permisos.anular ){
            acc += '<button class="btn btn-sm text-danger" title="Anular" onclick="anular(' + c.id + ', \'' + esc(c.codigo) + '\')"><i class="fas fa-ban"></i></button>';
        }

        html += '<tr>' +
            '<td>' + esc(c.codigo) + '</td>' +
            '<td>' + c.fecha + '</td>' +
            '<td>' + esc(c.tipodoc) + '</td>' +
            '<td>' + esc(c.documento) + '</td>' +
            '<td>' + esc(c.proveedor) + '</td>' +
            '<td class="text-center">' + esc(c.origen) + '</td>' +
            '<td class="text-end">' + c.piezas + '</td>' +
            '<td class="text-end">' + c.unidades + '</td>' +
            '<td>' + esc(c.factura) + '</td>' +
            '<td class="text-center">' + badgeEstado(c.estado) + '</td>' +
            '<td>' + esc(c.creador) + '</td>' +
            '<td class="text-center">' + acc + '</td>' +
            '</tr>';
    });

    html += '</tbody></table>';

    $("#divListar").html(html);

    miTabla = $('#tblCompras').DataTable({
        pageLength: 25,
        order: [[0, 'desc']],
        columnDefs: [{ orderable: false, targets: 11 }],
        language: {
            search: 'Filtrar:',
            lengthMenu: 'Mostrar _MENU_',
            info: 'Mostrando _START_ a _END_ de _TOTAL_',
            infoEmpty: 'Sin registros',
            zeroRecords: 'No hay compras en el rango seleccionado',
            paginate: { previous: 'Anterior', next: 'Siguiente' }
        }
    });
}

function listar(){
    $("#divListar").html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> CARGANDO DATOS');

    $.post('listar-compras', {
        desde: $("#txtDesde").val(),
        hasta: $("#txtHasta").val(),
        tipodoc: $("#selTipo").val(),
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
                Swal.fire({ title: res.message, icon: 'success' });
                listar();
            }else{
                Swal.fire({ title: 'No se pudo anular', text: res.message, icon: 'error' });
            }
        }, 'json').fail(function(){
            Swal.fire({ title: 'No se pudo anular la compra', icon: 'error' });
        });
    });
}

$(function(){

    listar();

    $("#txtDesde,#txtHasta,#selTipo,#selEstado").on('change', listar);

    //Buscador con debounce de 600 ms
    $("#txtBuscar").on('keyup', function(){
        clearTimeout(timerBuscar);
        timerBuscar = setTimeout(listar, 600);
    });

});
</script>
<?php echo $this->endSection();?>