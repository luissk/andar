<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte de traslados internos entre bodegas</title>
<style>
    @page { margin: 28px 30px 40px 30px; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 9px; color: #000; }
    .cab { width: 100%; margin-bottom: 8px; }
    .cab td { vertical-align: middle; }
    .titulo { text-align: center; font-size: 13px; font-weight: bold; text-decoration: underline; }
    .rango { text-align: right; font-size: 9px; }
    table.rep { width: 100%; border-collapse: collapse; }
    table.rep th { border: 1px solid #000; padding: 4px 3px; font-size: 8.5px; background: #eeeeee; text-align: center; }
    table.rep td { border: 1px solid #999; padding: 3px; font-size: 8.5px; }
    .c { text-align: center; }
    .r { text-align: right; }
    .par { background: #f4cccc; }
    .pie { position: fixed; bottom: -22px; left: 0; right: 0; text-align: right; font-size: 8px; color: #555; }
    .pagenum:before { content: counter(page); }
</style>
</head>
<body>

<table class="cab">
    <tr>
        <td style="width:20%"><img src="<?=base_url('public/logo/logo-andar-sm.jpeg')?>" style="width:90px"></td>
        <td style="width:55%" class="titulo">REPORTE DE TRASLADOS INTERNOS ENTRE BODEGAS</td>
        <td style="width:25%" class="rango">Desde: <b><?=$desde_f?></b> &nbsp; Hasta: <b><?=$hasta_f?></b></td>
    </tr>
</table>

<table class="rep">
    <thead>
        <tr>
            <th>FECHA</th>
            <th>BODEGA SALIDA</th>
            <th>BODEGA INGRESO</th>
            <th>CÓDIGO</th>
            <th>PRODUCTO</th>
            <th>CANT</th>
            <th>PROPIEDAD</th>
            <th>MARCA</th>
            <th>REFERENCIA</th>
            <th>MOTIVO</th>
            <th>LEAD TIME (DÍAS)</th>
        </tr>
    </thead>
    <tbody>
        <?php if( count($data) == 0 ){ ?>
            <tr><td colspan="11" class="c">No hay traslados en el rango de fechas.</td></tr>
        <?php } ?>
        <?php foreach( $data as $f ){ ?>
            <tr>
                <td class="c"><?=$f['fecha']?></td>
                <td class="c"><?=esc($f['origen'])?></td>
                <td class="c"><?=esc($f['destino'])?></td>
                <td class="c"><?=esc($f['codigo'])?></td>
                <td><?=esc($f['desc'])?></td>
                <td class="r"><?=$f['cant']?></td>
                <td class="c"><?=esc($f['propiedad'])?></td>
                <td class="c"><?=esc($f['marca'])?></td>
                <td class="c<?=$f['par'] ? ' par' : ''?>"><?=esc($f['referencia'])?></td>
                <td class="c"><?=esc($f['motivo'])?></td>
                <td class="c"><b><?=esc($f['lead'])?></b></td>
            </tr>
        <?php } ?>
    </tbody>
</table>

<div class="pie">Emitido el <?=date('d/m/Y H:i')?> &nbsp;|&nbsp; Página <span class="pagenum"></span></div>

</body>
</html>