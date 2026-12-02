<?php
$nombres = [
    'privada' => 'llave_privada_' . $prefijo . '.pem',
    'publica' => 'llave_publica_' . $prefijo . '.pem',
    'certificado' => 'certificado_' . $prefijo . '.crt'
];
$paquete = new PaqueteDescarga();
$zip = $paquete->crear([
    $nombres['privada'] => $archivos['privada'],
    $nombres['publica'] => $archivos['publica'],
    $nombres['certificado'] => $archivos['certificado'],
]);
?>
<div class="aviso exito" role="status">
    <strong>Las llaves y el certificado ya se generaron.</strong>
    El ZIP contiene los tres archivos. Si la descarga no comienza, usa el botón.
</div>
<a class="boton" data-descarga-auto data-zip="<?php echo base64_encode($zip); ?>"
   download="<?php echo h('credenciales_' . $prefijo . '.zip'); ?>">
    Descargar los tres archivos
</a>
<ul class="archivos">
    <li><strong>Llave privada.</strong> Guárdala en un lugar seguro.</li>
    <li><strong>Llave pública.</strong> Puedes compartirla para comprobar firmas.</li>
    <li><strong>Certificado.</strong> Asocia tu llave pública con tu identidad.</li>
</ul>
