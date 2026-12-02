<?php
require_once __DIR__ . '/inicio.php';

$titulo = 'Panel del administrador';
$paginaActual = 'admin';
$error = '';
$archivos = null;
$yaExiste = false;
$valores = ['nombre' => '', 'correo' => '', 'organizacion' => ORGANIZACION, 'unidad' => ''];

try {
    $conexion = new Conexion();
    $repo = new AdministradorRepositorio($conexion->getPdo());
    $yaExiste = $repo->existe();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $lector = new LectorArchivos();
        foreach ($valores as $campo => $valor) {
            $valores[$campo] = $lector->texto($campo, $valor);
        }

        $conexion->escritura(function () use ($repo, $lector, $valores, &$yaExiste, &$archivos, &$prefijo) {
            $yaExiste = $repo->existe();
            if ($yaExiste && $lector->texto('confirmar') !== '1') {
                throw new InvalidArgumentException('Marca la casilla para confirmar la regeneración.');
            }

            $admin = new FirmaElectronicaAdmin($valores['nombre'], $valores['correo'], $valores['organizacion'], $valores['unidad']);
            $generados = $admin->generar();
            $repo->guardar($admin);
            $prefijo = $admin->getPrefijoArchivos();
            $archivos = $generados;
            $yaExiste = true;
        });
    }
} catch (Throwable $e) {
    $error = mensajeError($e);
}

include __DIR__ . '/plantilla/encabezado.php';
?>

<h1>Panel del administrador</h1>
<p>El administrador es la autoridad de la organización: su certificado respalda los certificados de todos los usuarios.</p>

<?php if ($error !== '') { ?>
    <div class="aviso error" role="alert"><?php echo h($error); ?></div>
<?php } ?>

<?php if ($archivos !== null) {
    include __DIR__ . '/plantilla/descargas.php'; ?>
    <div class="aviso informacion">
        Conserva la llave privada. Cuando se emita un certificado de usuario, tú seleccionas esta llave en el panel de usuario.
    </div>
    <p><a class="boton secundario" href="usuario.php">Ir al panel de usuario</a></p>
<?php } else { ?>

    <?php if ($yaExiste) { ?>
        <div class="aviso advertencia">
            <strong>Ya existe un certificado de administrador.</strong><br>
            Si generas uno nuevo, <strong>dejarán de poder verificarse todos los certificados de usuario emitidos hasta ahora</strong>,
            no solo el tuyo: toda la cadena de confianza depende de tu llave original.
        </div>
    <?php } ?>

    <form method="post" class="formulario" data-envio>
        <div class="aviso error" role="alert" tabindex="-1" data-error-envio hidden></div>
        <noscript><p>Activa JavaScript para enviar el formulario.</p></noscript>
        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" maxlength="64" value="<?php echo h($valores['nombre']); ?>" required>

        <label for="correo">Correo electrónico</label>
        <input type="email" id="correo" name="correo" maxlength="128" value="<?php echo h($valores['correo']); ?>" required>

        <label for="organizacion">Organización</label>
        <input type="text" id="organizacion" name="organizacion" maxlength="64" value="<?php echo h($valores['organizacion']); ?>" required>

        <label for="unidad">Área o unidad</label>
        <input type="text" id="unidad" name="unidad" maxlength="64" placeholder="Ejemplo: Centro de Cómputo" value="<?php echo h($valores['unidad']); ?>" required>

        <?php if ($yaExiste) { ?>
            <label class="casilla">
                <input type="checkbox" name="confirmar" value="1">
                Entiendo que regenerar mis llaves invalida los certificados de usuario ya emitidos.
            </label>
        <?php } ?>

        <button type="submit" class="boton" data-espera="Generando llaves, espera un momento...">
            <?php echo $yaExiste ? 'Regenerar llaves y certificado' : 'Generar llaves y certificado'; ?>
        </button>
    </form>
<?php } ?>

<?php include __DIR__ . '/plantilla/pie.php'; ?>
