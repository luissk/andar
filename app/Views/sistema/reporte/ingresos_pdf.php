<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte de ingresos por compra</title>
<style>
    @page { margin: 26px 22px 38px 22px; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 8px; color: #000; }
    .cab { width: 100%; margin-bottom: 8px; }
    .cab td { vertical-align: middle; }
    .titulo { text-align: center; font-size: 13px; font-weight: bold; text-decoration: underline; }
    .rango { text-align: right; font-size: 9px; }
    table.rep { width: 100%; border-collapse: collapse; }
    table.rep th { border: 1px solid #000; padding: 3px 2px; font-size: 7px; background: #eeeeee; text-align: center; }
    table.rep td { border: 1px solid #999; padding: 2px; font-size: 7px; }
    .c { text-align: center; }
    .r { text-align: right; }
    .tot td { font-weight: bold; background: #f5f5f5; }
    .pie { position: fixed; bottom: -20px; left: 0; right: 0; text-align: right; font-size: 8px; color: #555; }
    .pagenum:before { content: counter(page); }
</style>
</head>
<body>

<table class="cab">
    <tr>
        <td style="width:20%"><img src="<?=base_url('public/logo/logo-andar-sm.jpeg')?>" style="width:90px"></td>
        <td style="width:55%" class="titulo">REPORTE DE INGRESOS POR COMPRA</td>
        <td style="width:25%" class="rango">Desde: <b><?=$desde_f?></b> &nbsp; Hasta: <b><?=$hasta_f?></b></td>
    </tr>
</table>

<table class="rep">
    <thead>
        <tr>
            <th>FECHA</th>
            <th>TIPO DE DOCUMENTO</th>
            <th>DOCUMENTO</th>
            <th>SERIE</th>
            <th>NÚMERO DE DOCUMENTO</th>
            <th>FACTURA VINCULADA</th>
            <th>ALMACÉN</th>
            <th>CÓDIGO</th>
            <th>PRODUCTO</th>
            <th>CANTIDAD</th>
            <th>LÍNEA</th>
            <th>FAMILIA</th>
            <th>MARCA</th>
            <th>PROVEEDOR</th>
            <th>ORIGEN</th>
            <?php if( $conPrecio ){ ?>
                <th>PRECIO UNIT. C/IGV</th>
                <th>PRECIO UNIT. S/IGV</th>
                <th>TOTAL C/IGV</th>
            <?php } ?>
        </tr>
    </thead>
    <tbody>
        <?php if( count($data) == 0 ){ ?>
            <tr><td colspan="<?=$conPrecio ? 18 : 15?>" class="c">No hay ingresos en el rango de fechas.</td></tr>
        <?php } ?>
        <?php foreach( $data as $f ){ ?>
            <tr>
                <td class="c"><?=$f['fecha']?></td>
                <td class="c"><?=esc($f['tipodoc'])?></td>
                <td><?=esc($f['documento'])?></td>
                <td class="c"><?=esc($f['serie'])?></td>
                <td class="c"><?=esc($f['numero'])?></td>
                <td class="c"><?=esc($f['factura'])?></td>
                <td class="c"><?=esc($f['almacen'])?></td>
                <td class="c"><?=esc($f['codigo'])?></td>
                <td><?=esc($f['producto'])?></td>
                <td class="r"><?=$f['cantidad']?></td>
                <td><?=esc($f['linea'])?></td>
                <td><?=esc($f['familia'])?></td>
                <td class="c"><?=esc($f['marca'])?></td>
                <td><?=esc($f['proveedor'])?></td>
                <td class="c"><?=esc($f['origen'])?></td>
                <?php if( $conPrecio ){ ?>
                    <td class="r"><?=$f['precio_igv']?></td>
                    <td class="r"><?=$f['precio_sin']?></td>
                    <td class="r"><?=$f['total_igv']?></td>
                <?php } ?>
            </tr>
        <?php } ?>
        <tr class="tot">
            <td colspan="9" class="r">TOTALES</td>
            <td class="r"><?=$unidades?></td>
            <td colspan="5"></td>
            <?php if( $conPrecio ){ ?>
                <td colspan="2"></td>
                <td class="r"><?=$total_igv?></td>
            <?php } ?>
        </tr>
    </tbody>
</table>

<div class="pie">Emitido el <?=date('d/m/Y H:i')?> &nbsp;|&nbsp; Página <span class="pagenum"></span></div>

</body>
</html>