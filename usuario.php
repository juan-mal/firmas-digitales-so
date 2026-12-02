<?php
require_once __DIR__ . '/inicio.php';

$titulo = 'Panel de usuario';
$paginaActual = 'usuario';
$error = '';
$archivos = null;
$hayAdmin = false;
$valores = ['nombre' => '', 'correo' => '', 'unidad' => ''];

try {
    $conexion = new Conexion();
    $adminRepo = new AdministradorRepositorio($conexion->getPdo());
    $usuarioRepo = new UsuarioRepositorio($conexion->getPdo());
    $hayAdmin = $adminRepo->existe();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $lector = new LectorArchivos();
        foreach ($valores as $campo => $valor) {
            $valores[$campo] = $lector->texto($campo);
        }

        $conexion->escritura(function () use ($adminRepo, $usuarioRepo, $lector, $valores, &$hayAdmin, &$archivos, &$prefijo) {
            $admin = $adminRepo->obtener();
            $hayAdmin = $admin !== null;
            if (!$hayAdmin) {
                throw new RuntimeException('Todavía no existe un certificado de administrador. Genéralo primero en el panel del administrador.');
            }
            if (!$admin->verificarRaiz() || !$admin->certificadoVigente($admin->getCertificado())) {
                throw new RuntimeException('El certificado del administrador no está vigente o es inválido. Regénéralo antes de emitir certificados.');
            }
            if ($usuarioRepo->existeCorreo($valores['correo']) && $lector->texto('confirmar') !== '1') {
                throw new InvalidArgumentException('Ya existe un certificado para ese correo. Marca la casilla si deseas regenerarlo.');
            }

            $usuario = new FirmaElectronicaUser($valores['nombre'], $valores['correo'], $admin->getOrganizacion(), $valores['unidad']);
            $usuario->setCertificadoAdmin($admin->getCertificado());
            $usuario->setLlavePrivadaAdmin($lector->leer('llave_admin', 'la llave privada del administrador'));
            $generados = $usuario->generar();
            $usuarioRepo->guardar($usuario, $adminRepo->obtenerId());
            $prefijo = $usuario->getPrefijoArchivos();
            $archivos = $generados;
        });
    }
} catch (Throwable $e) {
    $error = mensajeError($e);
}

include __DIR__ . '/plantilla/encabezado.php';
?>

<h1>Panel de usuario</h1>
<p>Aquí creas tu llave privada, tu llave pública y tu certificado. El certificado lo firma el administrador.</p>

<?php if ($error !== '') { ?>
    <div class="aviso error" role="alert"><?php echo h($error); ?></div>
<?php } elseif (!$hayAdmin) { ?>
    <div class="aviso advertencia">
        Todavía no hay certificado de administrador, así que por ahora no puedes crear el tuyo.
        Pide al administrador que lo genere en el <a href="admin.php">panel del administrador</a>.
    </div>
<?php } ?>

<?php if ($archivos !== null) {
    include __DIR__ . '/plantilla/descargas.php'; ?>
    <p>Siguiente paso: <a href="solicitud.php">llenar y firmar tu solicitud de empleo</a>.</p>
<?php } else { ?>

    <?php if ($hayAdmin) { ?>
    <form method="post" class="formulario" data-envio>
        <div class="aviso error" role="alert" tabindex="-1" data-error-envio hidden></div>
        <noscript><p>Activa JavaScript para enviar el formulario.</p></noscript>
        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" maxlength="64" value="<?php echo h($valores['nombre']); ?>" required>

        <label for="correo">Correo electrónico</label>
        <input type="email" id="correo" name="correo" maxlength="128" value="<?php echo h($valores['correo']); ?>" required>

        <label for="unidad">Área o unidad</label>
        <input type="text" id="unidad" name="unidad" maxlength="64" placeholder="Ejemplo: Ing. en Sistemas" value="<?php echo h($valores['unidad']); ?>" required>

        <label for="llave_admin">Llave privada del administrador (archivo .pem)</label>
        <input type="file" id="llave_admin" data-archivo accept=".pem,.key" required>
        <p class="ayuda">Pide al administrador que seleccione su propia llave cuando autorice la emisión. La usa en esta operación y la conserva en su equipo.</p>

        <label class="casilla">
            <input type="checkbox" name="confirmar" value="1">
            Ya tengo certificado y quiero regenerarlo. Entiendo que las firmas que hice con mis llaves anteriores
            dejarán de poder verificarse con las nuevas.
        </label>

        <button type="submit" class="boton" data-espera="Generando llaves, espera un momento...">Generar llaves y certificado</button>
    </form>
    <?php } else { ?>
        <p><a class="boton secundario" href="admin.php">Ir al panel del administrador</a></p>
    <?php } ?>
<?php } ?>

<?php include __DIR__ . '/plantilla/pie.php'; ?>
