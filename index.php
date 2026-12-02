<?php
require_once __DIR__ . '/inicio.php';

$titulo = 'Inicio';
$paginaActual = 'inicio';
$error = '';
$hayAdmin = false;

try {
    $conexion = new Conexion();
    $adminRepo = new AdministradorRepositorio($conexion->getPdo());
    $hayAdmin = $adminRepo->existe();
} catch (Exception $e) {
    $error = $e->getMessage();
}

include __DIR__ . '/plantilla/encabezado.php';
?>

<h1>Sistema de firma digital interno</h1>
<p>Aquí puedes crear tus llaves y tu certificado, firmar una solicitud de empleo y comprobar que la firma es auténtica.
   No necesitas iniciar sesión: elige el panel que necesites.</p>

<?php if ($error !== '') { ?>
    <div class="aviso error"><?php echo h($error); ?></div>
<?php } elseif ($hayAdmin) { ?>
    <div class="aviso exito">El administrador ya generó su certificado. Los usuarios ya pueden crear el suyo.</div>
<?php } else { ?>
    <div class="aviso advertencia">Todavía no hay certificado de administrador. Primero debe generarse en el
        <a href="admin.php">panel del administrador</a>; sin él, los usuarios no pueden crear su certificado.</div>
<?php } ?>

<h2>¿Qué sigue?</h2>
<ol class="pasos">
    <li><strong>El administrador genera sus llaves.</strong> Se descarga un ZIP con la llave privada, la llave pública y el certificado.
        <a href="admin.php">Ir al panel del administrador</a></li>
    <li><strong>El usuario obtiene su certificado.</strong> El administrador autoriza la emisión con su propia llave.
        <a href="usuario.php">Ir al panel de usuario</a></li>
    <li><strong>El usuario llena y firma su solicitud de empleo.</strong>
        <a href="solicitud.php">Ir a la solicitud</a></li>
    <li><strong>El administrador revisa las solicitudes</strong> y ve si la firma y el certificado son válidos.
        <a href="revision.php">Ir a la revisión</a></li>
</ol>

<?php include __DIR__ . '/plantilla/pie.php'; ?>
