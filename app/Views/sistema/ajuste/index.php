<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Ajuste de Inventarios</h4>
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
                                <label class="form-label fw-semibold mb-0">Estado</label>
                                <select id="selEstado" class="form-select">
                                    <option value="">TODOS</option>
                                    <option value="BORRADOR">BORRADOR</option>
                                    <option value="APLICADO">APLICADO</option>
                                    <option value="ANULADO">ANULADO</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold mb-0">Buscar</label>
                                <input type="text" id="txtBuscar" class="form-control" placeholder="N° de ajuste, usuario u observación">
                            </div>
                            <div class="col-md-3 text-end">
                                <button type="button" class="btn btn-success" id="btnExcel" title="Exportar el detalle a Excel"><i class="fa-solid fa-file-excel"></i> Excel</button>
                                <a class="btn btn-warning" role="button" href="nuevo-ajuste"><i class="fa-solid fa-plus"></i> Nuevo Ajuste</a>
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
    let clase = (e == 'APLICADO') ? 'bg-success' : (e == 'ANULADO' ? 'bg-secondary' : 'bg-warning text-dark');
    return '<span class="badge ' + clase + '">' + e + '</span>';
}

function pintarLista(data){
    if( miTabla ){
        miTabla.destroy();
        miTabla = null;
    }

    let html = '<table class="table table-bordered table-sm table-hover align-middle w-100" id="tblAjustes">' +
        '<thead class="table-light text-center"><tr>' +
        '<th>N°</th><th>FECHA</th><th>BODEGA</th><th>ALCANCE</th><th>MODALIDAD</th>' +
        '<th>PIEZAS</th><th>CON DIF.</th><th>ESTADO</th><th>REGISTRÓ</th><th>OBSERVACIÓN</th><th style="width:130px">ACCIONES</th>' +
        '</tr></thead><tbody>';

    data.forEach(function(a){
        let acc = '';
        if( a.permisos.editar ){
            acc += '<a class="btn btn-sm text-success" title="Editar" href="editar-ajuste-' + a.id + '"><i class="fas fa-edit"></i></a>';
        }else if( a.permisos.ver ){
            acc += '<a class="btn btn-sm text-primary" title="Ver" href="ver-ajuste-' + a.id + '"><i class="fas fa-eye"></i></a>';
        }
        if( a.permisos.aplicar ){
            acc += '<button class="btn btn-sm text-success" title="Aplicar" onclick="aplicar(' + a.id + ', \'' + esc(a.numero) + '\')"><i class="fas fa-check"></i></button>';
        }
        if( a.permisos.anular ){
            acc += '<button class="btn btn-sm text-danger" title="Anular" onclick="anular(' + a.id + ', \'' + esc(a.numero) + '\')"><i class="fas fa-ban"></i></button>';
        }

        html += '<tr>' +
            '<td>' + esc(a.numero) + '</td>' +
            '<td>' + a.fecha + '</td>' +
            '<td>' + esc(a.bodega) + '</td>' +
            '<td>' + esc(a.alcance) + '</td>' +
            '<td>' + esc(a.modalidad) + '</td>' +
            '<td class="text-end">' + a.items + '</td>' +
            '<td class="text-end">' + a.con_dif + '</td>' +
            '<td class="text-center">' + badgeEstado(a.estado) + '</td>' +
            '<td>' + esc(a.creador) + '</td>' +
            '<td>' + esc(a.obs) + '</td>' +
            '<td class="text-center">' + acc + '</td>' +
            '</tr>';
    });

    html += '</tbody></table>';

    $("#divListar").html(html);

    miTabla = $('#tblAjustes').DataTable({
        pageLength: 25,
        order: [[0, 'desc']],
        columnDefs: [{ orderable: false, targets: 10 }],
        language: {
            search: 'Filtrar:',
            lengthMenu: 'Mostrar _MENU_',
            info: 'Mostrando _START_ a _END_ de _TOTAL_',
            infoEmpty: 'Sin registros',
            zeroRecords: 'No hay ajustes en el rango seleccionado',
            paginate: { previous: 'Anterior', next: 'Siguiente' }
        }
    });
}

function listar(){
    $("#divListar").html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> CARGANDO DATOS');

    $.post('listar-ajustes', {
        desde: $("#txtDesde").val(),
        hasta: $("#txtHasta").val(),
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
                Swal.fire({ title: res.message, icon: 'success' });
                listar();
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
                Swal.fire({ title: res.message, icon: 'success' });
                listar();
            }else{
                Swal.fire({ title: 'No se pudo anular', text: res.message, icon: 'error' });
            }
        }, 'json').fail(function(){
            Swal.fire({ title: 'No se pudo anular el ajuste', icon: 'error' });
        });
    });
}

$(function(){

    listar();

    $("#txtDesde,#txtHasta,#selEstado").on('change', listar);

    //Buscador con debounce de 600 ms
    $("#txtBuscar").on('keyup', function(){
        clearTimeout(timerBuscar);
        timerBuscar = setTimeout(listar, 600);
    });

    $("#btnExcel").on('click', function(){
        let q = $.param({
            desde: $("#txtDesde").val(),
            hasta: $("#txtHasta").val(),
            estado: $("#selEstado").val()
        });
        window.location.href = 'ajustes-a-excel?' + q;
    });

});
</script>
<?php echo $this->endSection();?>