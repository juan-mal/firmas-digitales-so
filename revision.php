<?php
require_once __DIR__ . '/inicio.php';

$titulo = 'Revisión de solicitudes';
$paginaActual = 'revision';
$error = '';
$hayAdmin = false;
$solicitudes = [];
$admin = new FirmaElectronicaAdmin();

try {
    $conexion = new Conexion();
    $adminRepo = new AdministradorRepositorio($conexion->getPdo());
    $solicitudRepo = new SolicitudRepositorio($conexion->getPdo());
    $raiz = $adminRepo->obtener();
    if ($raiz !== null) {
        $admin = $raiz;
        $hayAdmin = true;
    }
    $solicitudes = $solicitudRepo->listar();
} catch (Throwable $e) {
    $error = mensajeError($e);
}

include __DIR__ . '/plantilla/encabezado.php';
?>

<h1>Revisión de solicitudes</h1>
<p>Cada solicitud tiene dos resultados: la firma de sus datos y la cadena del certificado que la acompaña.</p>

<?php if ($error !== '') { ?>
    <div class="aviso error" role="alert"><?php echo h($error); ?></div>
<?php } elseif (count($solicitudes) === 0) { ?>
    <div class="aviso informacion">Todavía no hay solicitudes. Cuando se firme una, aparecerá aquí.</div>
<?php } ?>

<?php foreach ($solicitudes as $solicitud) {
    $resultado = $admin->verificarSolicitud($solicitud);
?>
    <article class="solicitud">
        <header>
            <h2><?php echo h($solicitud->getNombre()); ?></h2>
            <span class="fecha">Solicitud #<?php echo h($solicitud->getId()); ?> · <?php echo h($solicitud->getFecha()); ?></span>
        </header>

        <dl>
            <dt>Correo del certificado</dt><dd><?php echo h($admin->getCorreoDeCertificado($solicitud->getCertificado())); ?></dd>
            <dt>Teléfono</dt><dd><?php echo h($solicitud->getTelefono()); ?></dd>
            <dt>Puesto</dt><dd><?php echo h($solicitud->getPuesto()); ?></dd>
            <dt>Escolaridad</dt><dd><?php echo h($solicitud->getEscolaridad()); ?></dd>
            <dt>Experiencia</dt><dd><?php echo nl2br(h($solicitud->getExperiencia())); ?></dd>
        </dl>

        <div class="resultados">
            <div class="resultado <?php echo $resultado['firma_valida'] ? 'bien' : 'mal'; ?>" data-firma>
                <strong>Firma de la solicitud</strong>
                <span><?php echo $resultado['firma_valida'] ? 'Firma válida' : 'Firma inválida'; ?></span>
                <small><?php echo $resultado['firma_valida']
                    ? 'La firma coincide con los datos y la llave pública del certificado adjunto.'
                    : 'La firma no corresponde a los datos guardados y al certificado adjunto.'; ?></small>
            </div>

            <div class="resultado <?php echo $resultado['cadena_valida'] ? 'bien' : 'mal'; ?>" data-cadena>
                <strong>Cadena de confianza</strong>
                <span><?php echo $resultado['cadena_valida'] ? 'Cadena válida' : 'Cadena no válida'; ?></span>
                <small>
                    <?php if (!$hayAdmin) { ?>
                        Falta el certificado raíz para comprobar el emisor.
                    <?php } else { ?>
                        <?php echo $resultado['emitido_por_admin'] ? 'Emitido por la autoridad actual.' : 'La autoridad actual no emitió este certificado.'; ?><br>
                        Raíz <?php echo $resultado['raiz_valida'] && $resultado['raiz_vigente'] ? 'válida y vigente' : 'inválida o fuera de vigencia'; ?>.
                        Certificado <?php echo $resultado['usuario_vigente'] ? 'vigente' : 'fuera de vigencia o ilegible'; ?>.
                    <?php } ?>
                </small>
            </div>
        </div>
    </article>
<?php } ?>

<?php include __DIR__ . '/plantilla/pie.php'; ?>
