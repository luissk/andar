<?php echo $this->extend('plantilla/layout')?>

<?php echo $this->section('contenido');?>

<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <h4 class="mb-0">Piezas del Sistema</h4>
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
                        <div class="row">
                            <div class="col-sm-5">
                                <a href="piezas-a-excel" title="Reporte a Excel" class="text-success fs-4" target="_blank"><i class="fa-solid fa-file-excel"></i></a> REHACER
                            </div>
                            <div class="col-sm-7 text-end">
                                <a class="btn btn-warning" role="button" data-bs-toggle="modal" data-bs-target="#modalPieza">Nueva Pieza</a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body table-responsive" id="divListar">
                        <table class="table table-bordered w-100" id="tblPiezas">
                            <thead>
                                <tr>
                                    <th style="width: 15px">#</th>
                                    <th>Código</th>
                                    <th>Descripción de la pieza</i></th>
                                    <th>Peso</th>
                                    <th>Precio</th>
                                    <th>Stock Ini. </th>
                                    <th>Stock Act.</th>
                                    <th>Stock Alqui.</th>
                                    <th style="width: 100px">Opciones</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                    <div class="card-footer">
                        <div id="pesos" class="alert alert-info mt-3">
                            <div class="row text-center">
                                <div class="col-md-6">
                                    <strong>Peso Cantidad:</strong> <span id="pesoInicial">0.00</span> Tn
                                </div>
                                <div class="col-md-6">
                                    <strong>Peso Stock (Actual):</strong> <span id="pesoActual">0.00</span> Tn
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="modalPieza" tabindex="-1" aria-labelledby="modalPiezaLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h1 class="modal-title fs-5" id="tituloModal">Formulario Pieza</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="frmPieza" enctype="multipart/form-data">
                <div class="modal-body">            
                    <div class="row">
                        <div class="col-sm-4 mb-3">
                            <label for="linea" class="form-label">Linea</label>
                            <select class="form-select" name="linea" id="linea">
                                <option value="">Seleccione</option>
                                <?php
                                foreach( $lineas as $li ){
                                    $idlinea   = $li['idlinea'];
                                    $linea     = $li['linea'];
                                    $lineadesc = $li['lineadesc'];

                                    echo "<option value=$idlinea>$linea - $lineadesc</option>";
                                }
                                ?>
                            </select>
                            <div id="msj-linea" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-5 mb-3">
                            <label for="familia" class="form-label">Familia</label>
                            <select class="form-select" name="familia" id="familia">
                                <option value="">Seleccione</option>
                                <?php
                                foreach( $familias as $fa ){
                                    $idfamilia   = $fa['idfamilia'];
                                    $familia     = $fa['familia'];
                                    $familiadesc = $fa['familiadesc'];

                                    echo "<option value=$idfamilia>$familia - $familiadesc</option>";
                                }
                                ?>
                            </select>
                            <div id="msj-familia" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="marca" class="form-label">Marcas</label>
                            <select class="form-select" name="marca" id="marca">
                                <option value="">Seleccione</option>
                                <?php
                                foreach( $marcas as $ma ){
                                    $idmarca = $ma['idmarca'];
                                    $marca   = $ma['marca'];
                                    $abrev   = $ma['abrev'];

                                    echo "<option value=$idmarca data-abrev='".$abrev."'>$marca</option>";
                                }
                                ?>
                            </select>
                            <div id="msj-marca" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-2 mb-3">
                            <label for="correlativo" class="form-label">Correlativo</label>
                            <input type="text" class="form-control" id="correlativo" name="correlativo" value="" maxlength="3">
                            <div id="msj-correlativo" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="tcorrelativo" class="form-label">Tipo Correl.</label>
                            <select class="form-select" name="tcorrelativo" id="tcorrelativo">
                                <option value="manual">manual</option>
                                <option value="auto">auto</option>
                            </select>
                            <div id="msj-tcorrelativo" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="codigo" class="form-label">Código de Pieza</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" value="" maxlength="8" readonly>
                            <div id="msj-codigo" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label for="producto" class="form-label">Producto</label>
                            <input type="text" class="form-control" id="producto" name="producto" value="" maxlength="100">
                            <div id="msj-producto" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label for="caract" class="form-label">Caraterística</label>
                            <input type="text" class="form-control" id="caract" name="caract" value="" maxlength="100">
                            <div id="msj-caract" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-2 mb-3">
                            <label for="medida" class="form-label">Medida</label>
                            <input type="text" class="form-control" id="medida" name="medida" value="" maxlength="20">
                            <div id="msj-medida" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-2">
                            <label for="umedida" class="form-label">U Medida</label>
                            <select class="form-select" name="umedida" id="umedida">
                                <option value="">Seleccione</option>
                                <option value="m">m</option>
                                <option value="cm">cm</option>
                                <option value="mm">mm</option>
                                <option value="kN">kN</option>
                                <option value="kg">kg</option>
                                <option value="t">t</option>
                            </select>
                            <div id="msj-umedida" class="form-text text-danger"></div>
                        </div>

                        <div class="col-sm-6 mb-3">
                            <label for="desc" class="form-label">Descripción de la pieza</label>
                            <input type="text" class="form-control" id="desc" name="desc" value="" maxlength="200" readonly>
                            <div id="msj-desc" class="form-text text-danger"></div>
                        </div>
                                                
                        <div class="col-sm-3 mb-3">
                            <label for="peso" class="form-label">Peso (kg)</label>
                            <input type="text" class="form-control" id="peso" name="peso" value="" maxlength="8">
                            <div id="msj-peso" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="precio" class="form-label">Precio (s/.)</label>
                            <input type="text" class="form-control" id="precio" name="precio" value="" maxlength="10">
                            <div id="msj-precio" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="cantidad" class="form-label">Cantidad</label>
                            <input type="text" class="form-control" id="cantidad" name="cantidad" value="" maxlength="6">
                            <div id="msj-cantidad" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="largo" class="form-label">Largo</label>
                            <input type="text" class="form-control" id="largo" name="largo" value="" maxlength="6">
                            <div id="msj-largo" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="ancho" class="form-label">Ancho</label>
                            <input type="text" class="form-control" id="ancho" name="ancho" value="" maxlength="6">
                            <div id="msj-ancho" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="alto" class="form-label">Alto</label>
                            <input type="text" class="form-control" id="alto" name="alto" value="" maxlength="6">
                            <div id="msj-alto" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="espesor" class="form-label">Espesor</label>
                            <input type="text" class="form-control" id="espesor" name="espesor" value="" maxlength="6">
                            <div id="msj-espesor" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label for="material" class="form-label">Material</label>
                            <input type="text" class="form-control" id="material" name="material" value="" maxlength="50">
                            <div id="msj-material" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label for="certificacion" class="form-label">Certificación</label>
                            <input type="text" class="form-control" id="certificacion" name="certificacion" value="" maxlength="100">
                            <div id="msj-certificacion" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label for="organismo" class="form-label">Organismo</label>
                            <input type="text" class="form-control" id="organismo" name="organismo" value="" maxlength="100">
                            <div id="msj-organismo" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label for="procedencia" class="form-label">Procedencia</label>
                            <input type="text" class="form-control" id="procedencia" name="procedencia" value="" maxlength="100">
                            <div id="msj-procedencia" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-4 mb-3">
                            <label for="codbarra" class="form-label">Cod Barra</label>
                            <input type="text" class="form-control" id="codbarra" name="codbarra" value="" maxlength="100">
                            <div id="msj-codbarra" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3 mb-2">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" name="estado" id="estado">
                                <option value="activo">activo</option>
                                <option value="inactivo">inactivo</option>
                            </select>
                            <div id="msj-estado" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-4 mb-2">
                            <label for="codproveedor" class="form-label">Cod Proveedor</label>
                            <input type="text" class="form-control" id="codproveedor" name="codproveedor" value="" maxlength="100">
                            <div id="msj-codproveedor" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-6">
                            <label for="imagen" class="form-label">Imagen</label>
                            <div class="input-group mb-3">
                                <input type="file" class="form-control" id="imagen" name="imagen" accept="image/jpeg,image/jpg">
                            </div>
                            <div id="msj-imagen" class="form-text text-danger"></div>
                        </div>
                        <div class="col-sm-3">
                            <img src="" alt="imagen del producto" class="img-fluid d-none" id="imgpro">
                        </div>
                        <div class="col-sm-12" id="datosAudiPieza"></div>
                    </div>
                </div>
                <div id="msj"></div>
                <div class="modal-footer py-2">
                    <button type="submit" class="btn btn-danger" id="btnGuardar">REGISTRAR PIEZA</button>
                    <input type="hidden" class="form-control" id="id_piezae" name="id_piezae">
                </div>
            </form>
        </div>
    </div>
</div>

<div id="divMsj"></div>

<?php echo $this->endSection();?>

<?php echo $this->section('scripts');?>

<script>
let miTabla;

$(function(){
    miTabla = $('#tblPiezas').DataTable({
        "processing": true, // Muestra el mensaje de "Procesando"
        "pageLength": 50, // <--- Carga 25 por defecto
        "ajax": {
            "url": "listar-piezas",
            "type": "GET"
        },
        "columns": [
            { "data": null, "render": (data, type, row, meta) => meta.row + 1 }, // Auto-incremento visual
            { "data": "codigo" },
            { "data": "descripcion" },
            { "data": "peso" },
            { "data": "precio" },
            { "data": "inicial" },
            { 
                "data": "stock_actual",
                "render": function(data, type, row) {
                    // Si el stock actual es 0, lo pintamos de rojo para alertar
                    let color = (data <= 0) ? 'text-danger fw-bold' : '';
                    return `<span class="${color}">${data}</span>`;
                }
            },
            { "data": "alquilado" },
            {
                "data": null,
                "render": function(data, type, row) {
                    return `
                        <button class="btn btn-sm text-success" onclick="editar(${row.id})"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-sm text-danger" onclick="eliminar(${row.id})"><i class="fas fa-trash"></i></button>
                    `;
                }
            }
        ],
        // ESTO ES CLAVE: Filtra lo que el usuario escribe en el buscador
        "initComplete": function() {
            /* let api = this.api();
            $('.dataTables_filter input').off('.DT').on('keyup.DT', function() {
                api.search(quitarAcentos(this.value)).draw();
            }); */
        },
        "drawCallback": function(settings) {
            // 1. Obtenemos la API de DataTables
            let api = this.api();
            // 2. Obtener todos los datos que están visibles (o filtrados): 'apllied', sino 'none'
            let datos = api.rows({ search: 'none' }).data();            
            let totalPesoInicial = 0;
            let totalPesoActual = 0;
            // 3. Recorrer los registros y sumar (Peso * Cantidad)
            datos.each(function(row) {
                let pesoUnidad = parseFloat(row.peso) || 0;
                let cantInicial = parseInt(row.inicial) || 0;
                let cantActual  = parseInt(row.stock_actual) || 0;

                totalPesoInicial += (pesoUnidad * cantInicial);
                totalPesoActual  += (pesoUnidad * cantActual);
                //console.log(row.peso, row.inicial, row.stock_actual)
            });            
            // Convertimos a toneladas
            let toneladasInicial = totalPesoInicial / 1000;
            let toneladasActual  = totalPesoActual / 1000;
            // 4. Mostrar los resultados formateados a 2 decimales
            $('#pesoInicial').text(toneladasInicial.toFixed(2));
            $('#pesoActual').text(toneladasActual.toFixed(2));
        },
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json"
        }
    });

    $("#frmPieza").on('submit', function(e){
        e.preventDefault();
        let btn = document.querySelector('#btnGuardar'),
            txtbtn = btn.textContent,
            btnHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        btn.setAttribute('disabled', 'disabled');
        btn.innerHTML = `${btnHTML} PROCESANDO...`;

        const formData = new FormData(this);

        $.ajax({
            url: 'registro-pieza',
            type: 'POST',
            data: formData,
            processData: false,  // OBLIGATORIO: evita que jQuery convierta el FormData a texto
            contentType: false,  // OBLIGATORIO: permite que el navegador ponga multipart/form-data
            success: function(data) {
                $('[id^="msj-"').text("");                
                if( data.errors ){  
                    let errors = data.errors;
                    for( let err in errors ){
                        $('#msj-' + err).text(errors[err]);
                    }
                }
                $("#msj").html(data);
                btn.removeAttribute('disabled');
                btn.innerHTML = txtbtn;
            },
            error: function(xhr) {
                console.error('Error:', xhr.responseText);
            }
        });

        /* $.post('registro-pieza', $(this).serialize(), function(data){
            $('[id^="msj-"').text("");                
            if( data.errors ){  
                let errors = data.errors;
                for( let err in errors ){
                    $('#msj-' + err).text(errors[err]);
                }
            }
            $("#msj").html(data);
            btn.removeAttribute('disabled');
            btn.innerHTML = txtbtn;
        }); */
    });

    const myModalEl = document.getElementById('modalPieza')
    myModalEl.addEventListener('hidden.bs.modal', event => {
        $('#tituloModal').text('Formulario Pieza');
        $("#btnGuardar").text("REGISTRAR PIEZA");
        limpiarCampos();
        $("#msj").html("");
    });


    /////
    $("#correlativo").on('input', function(e){
        if( $("#linea").val() == '' || $("#familia").val() == '' ){
            Swal.fire({title: "", text: "Debes seleccionar una linea y una familia", icon: "error", showConfirmButton: true});
            $(this).val('');
            $("#codigo").val(''); // Limpia también si intentan escribir sin línea/familia
            return;
        }

        $(this).val($(this).val().replace(/\D/g, '').slice(0, 3));
        genCodigo();
    });

    $("#linea, #familia").on("change", function(e){
        genCodigo();
    });

    $("#tcorrelativo").on('change', function(e){
        if( $(this).val() === 'auto' ){
            $("#correlativo").val('');
            $("#codigo").val('');
            $("#correlativo").attr('readonly', true);
            if( $("#linea").val() == '' || $("#familia").val() == '' ){
                Swal.fire({title: "", text: "Debes seleccionar una linea y una familia", icon: "error", showConfirmButton: true});
                $(this).val('manual');
                $("#correlativo").removeAttr('readonly');
                return;
            }

            $(this).attr('disabled', true);
            $.post('correlativo-auto', {
                idlinea: $("#linea").val(), idfamilia: $("#familia").val()
            }, function(data){
                //console.log(data);
                $("#correlativo").val(data.correlativo);
                genCodigo();
            });
            $(this).removeAttr('disabled');
        }else{
            $("#correlativo").removeAttr('readonly');
        }
    });

    ////
    $("#producto, #caract, #marca, #medida, #umedida").on("input change", function(e){
        if( $(this).is("input") ) {
            this.value = this.value.toUpperCase();
        }
        llenaDescripcion();
    });


    //imagen
    const input = document.getElementById('imagen');

    input.addEventListener('click', () => {
        input.value = '';
        // Si usas DataTransfer, esto fuerza a vaciar también la lista de archivos:
        input.files = new DataTransfer().files;
    });

    input.addEventListener('change', (evento) => {
        const archivo = evento.target.files[0];
        if (!archivo) {
            input.value = '';
            return;
        }

        // 1. Validar formato (JPG, JPEG o PNG)
        const formatosPermitidos = ['image/jpeg','image/jpg'];
        if (!formatosPermitidos.includes(archivo.type)) {
            Swal.fire({ text: "Cada imagen debe estar en formato JPG, JPEG", icon: "info"});
            input.value = '';
            return;
        }

        // 2. Validar peso (no debe superar los 4 MB)
        const cuatroMB = 4 * 1024 * 1024;
        if (archivo.size > cuatroMB) {
            Swal.fire({ text: "La imagen no debe superar los 4MB."});
            input.value = '';
            return;
        }

        // 3. Si pasa las validaciones, redimensionar a 900px de ancho
        redimensionarArchivo(archivo, 900, (blobRedimensionado) => {
            const archivoComprimido = new File([blobRedimensionado], archivo.name, {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            // 2. Reemplazar el archivo pesado dentro del <input id="imagen">
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(archivoComprimido);
            input.files = dataTransfer.files;

            console.log('Input actualizado para CI4:', input.files[0]);
        });
    });

});

function genCodigo(){
    let valLinea = $("#linea").val(),
        valFamilia = $("#familia").val(),
        valCorrelativo = $("#correlativo").val().trim();

    // Si falta línea, familia, o el correlativo está vacío / es menor a 1
    if( valLinea == '' || valFamilia == '' || valCorrelativo == '' || Number(valCorrelativo) < 1 ){
        $("#codigo").val(''); // Borra el código generado
        return;
    }

    let linea = $("#linea option:selected").text().slice(0, 2),
        familia = $("#familia option:selected").text().slice(0, 3),
        correlativo = valCorrelativo.padStart(3, '0');

    $("#codigo").val(linea + familia + correlativo);
}

function llenaDescripcion(){
    let producto = $("#producto").val().trim().toUpperCase(),
        caract = $("#caract").val().trim().toUpperCase(),
        marcap = $("#marca option:selected").data('abrev'),
        medida = $("#medida").val().trim().toUpperCase(),
        umedida = $("#umedida").val();

    $("#desc").val(`${producto} ${caract} ${marcap} ${medida} ${umedida}`);
}

function redimensionarArchivo(archivo, nuevoAncho, callback) {
    const urlTemporal = URL.createObjectURL(archivo);
    const img = new Image();

    img.onload = () => {
        URL.revokeObjectURL(urlTemporal);

        // Evita estirar imágenes que ya miden menos de 900px
        const anchoFinal = Math.min(img.width, nuevoAncho);
        const proporcion = anchoFinal / img.width;
        const nuevoAlto = Math.round(img.height * proporcion);

        const canvas = document.createElement('canvas');
        canvas.width = anchoFinal;
        canvas.height = nuevoAlto;

        const ctx = canvas.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        const maxBytes = 300 * 1024; // Límite de 300 KB
        let calidad = 0.85;

        // Función interna que ajusta la calidad hasta cumplir <= 300 KB
        function generarBlob() {
        canvas.toBlob((blob) => {
            if (blob.size > maxBytes && calidad > 0.25) {
            calidad -= 0.08;
            generarBlob(); // Vuelve a intentar con menor calidad
            } else {
            callback(blob); // Devuelve el blob listo a tu evento change
            }
        }, 'image/jpeg', calidad);
        }

        generarBlob();
    };

    img.src = urlTemporal;
}



function limpiarCampos(){
    $("#frmPieza")[0].reset();
    $('[id^="msj-"').text("");
    $("#id_piezae").val("");

    $("#imgpro").addClass('d-none');
    $("#imgpro").attr('src', '');
}

function editar(id) {
    // 1. Buscamos la fila en el DataTable usando el ID
    // 'miTabla' es la variable donde inicializaste tu DataTable
    let data = miTabla.rows().data().toArray().find(x => x.id == id);

    if (data) {
        // 2. Limpiamos mensajes de error previos (si usas validaciones)
        $('#frmPieza')[0].reset();
        $('.form-text').text(''); 

        // 3. Llenamos los campos del modal con los datos del objeto 'data'
        $('#id_piezae').val(data.id);
        $('#desc').val(data.descripcion);
        $('#codigo').val(data.codigo);
        $('#peso').val(data.peso);
        $('#precio').val(data.precio);
        $('#cantidad').val(data.inicial);

        $("#linea").val(data.idlinea == 0 ? '' : data.idlinea);
        $("#familia").val(data.idfamilia == 0 ? '' : data.idfamilia);
        $("#marca").val(data.idmarca == 0 ? '' : data.idmarca);
        $("#correlativo").val(data.pie_correlativo);
        $("#tcorrelativo").val(data.pie_tipocorrelativo);
        $("#producto").val(data.pie_producto);
        $("#caract").val(data.pie_caract);
        $("#medida").val(data.pie_medida);
        $("#umedida").val(data.pie_um);
        $("#largo").val(data.pie_largo);
        $("#ancho").val(data.pie_ancho);
        $("#alto").val(data.pie_alto);
        $("#espesor").val(data.pie_espesor);
        $("#material").val(data.pie_material);
        $("#certificacion").val(data.pie_certificacion);
        $("#organismo").val(data.pie_organismo);
        $("#procedencia").val(data.pie_procedencia);
        $("#codbarra").val(data.pie_codbar);
        $("#estado").val(data.pie_estado || 'activo');
        $("#codproveedor").val(data.pie_codproveedor);

        if( data.pie_imagen != '' ){
            $("#imgpro").removeClass('d-none');
            $("#imgpro").attr('src', data.pie_imagen + '?' + Date.now());
        }

        $("#datosAudiPieza").html('');
        $("#datosAudiPieza").append(
            `<div>Creado por el usuario: <b>${data.creador}</b> el <b>${data.fechareg}</b></div>` 
        )
        if( data.modificador != null ){
            $("#datosAudiPieza").append(
                `<div>Modificado por el usuario: <b>${data.modificador}</b> el <b>${data.fechaupd}</b></div>` 
            )
        }

        // 4. Cambiamos el estilo del modal para "Modo Edición"
        $('#tituloModal').text('Editar Pieza');
        $('#btnGuardar').text('ACTUALIZAR PIEZA').removeClass('btn-danger').addClass('btn-success');

        // 5. Mostramos el modal
        $('#modalPieza').modal('show');
    } else {
        // Usando SweetAlert2 como me indicaste anteriormente
        Swal.fire('Error', 'No se pudieron recuperar los datos de la pieza', 'error');
    }
}

function eliminar(id) {
    Swal.fire({
        title: "¿Vas a eliminar la pieza?",
        showCancelButton: true,
        confirmButtonText: "Confirmar",
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('eliminar-pieza', {
                id
            }, function(data){
                //console.log(data);
                $('#divMsj').html(data);
            });
        }
    });
}
</script>

<?php echo $this->endSection();?>