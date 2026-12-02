<?php
require_once __DIR__ . '/inicio.php';

$titulo = 'Solicitud de empleo';
$paginaActual = 'solicitud';
$error = '';
$firmaGenerada = '';
$valores = ['nombre' => '', 'telefono' => '', 'puesto' => '', 'escolaridad' => '', 'experiencia' => ''];
$niveles = Solicitud::NIVELES;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $lector = new LectorArchivos();
        foreach ($valores as $campo => $valor) {
            $valores[$campo] = $lector->texto($campo);
        }

        $solicitud = new Solicitud();
        $solicitud->setNombre($valores['nombre']);
        $solicitud->setTelefono($valores['telefono']);
        $solicitud->setPuesto($valores['puesto']);
        $solicitud->setEscolaridad($valores['escolaridad']);
        $solicitud->setExperiencia(str_replace(["\r\n", "\r"], "\n", $valores['experiencia']));
        $solicitud->validar();

        $usuario = new FirmaElectronicaUser();
        $certificado = $usuario->normalizarCertificado($lector->leer('certificado', 'tu certificado'));
        $llavePrivada = $lector->leer('llave_privada', 'tu llave privada');
        if (!$usuario->llaveCorrespondeACertificado($certificado, $llavePrivada)) {
            throw new InvalidArgumentException('Tu llave privada no corresponde a ese certificado. Selecciona los archivos del mismo ZIP.');
        }

        $conexion = new Conexion();
        $adminRepo = new AdministradorRepositorio($conexion->getPdo());
        $usuarioRepo = new UsuarioRepositorio($conexion->getPdo());
        $solicitudRepo = new SolicitudRepositorio($conexion->getPdo());
        $conexion->escritura(function () use ($adminRepo, $usuarioRepo, $solicitudRepo, $usuario, $solicitud, $certificado, $llavePrivada) {
            $admin = $adminRepo->obtener();
            $registro = $usuarioRepo->obtenerPorCorreo($usuario->getCorreoDeCertificado($certificado));
            if ($admin === null || !$admin->verificarCadena($certificado)['cadena_valida']) {
                throw new InvalidArgumentException('El certificado no pertenece a la autoridad activa o perdió vigencia. Genera uno nuevo.');
            }
            if ($registro === null || openssl_x509_fingerprint($registro['certificado'], 'sha256')
                !== openssl_x509_fingerprint($certificado, 'sha256')) {
                throw new InvalidArgumentException('Este no es tu certificado registrado actual. Selecciona el del último ZIP generado.');
            }

            $solicitud->setUsuarioId((int) $registro['id']);
            $solicitud->setFirma($usuario->firmarDocumento($solicitud->getCadenaOriginal(), $llavePrivada));
            $solicitud->setCertificado($certificado);
            $solicitudRepo->guardar($solicitud);
        });
        $firmaGenerada = $solicitud->getFirma();
    }
} catch (Throwable $e) {
    $error = mensajeError($e);
}

include __DIR__ . '/plantilla/encabezado.php';
?>

<h1>Solicitud de empleo</h1>
<p>Llena tus datos y súbelos junto con tu llave privada y tu certificado. El sistema firma la solicitud con tu llave
   y guarda la firma; tu llave privada no se conserva.</p>

<?php if ($error !== '') { ?>
    <div class="aviso error" role="alert"><?php echo h($error); ?></div>
<?php } ?>

<?php if ($firmaGenerada !== '') { ?>
    <div class="aviso exito" role="status">
        <strong>Tu solicitud se firmó y se guardó.</strong> El administrador la revisará.
    </div>
    <p>Esta es la firma de tu solicitud (en hexadecimal):</p>
    <textarea class="firma" aria-label="Firma de la solicitud en hexadecimal" readonly rows="6"><?php echo h($firmaGenerada); ?></textarea>
    <p><a class="boton secundario" href="solicitud.php">Enviar otra solicitud</a></p>
<?php } else { ?>

    <form method="post" class="formulario" data-envio>
        <div class="aviso error" role="alert" tabindex="-1" data-error-envio hidden></div>
        <noscript><p>Activa JavaScript para enviar el formulario.</p></noscript>
        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" maxlength="150" value="<?php echo h($valores['nombre']); ?>" required>

        <label for="telefono">Teléfono</label>
        <input type="text" id="telefono" name="telefono" maxlength="30" value="<?php echo h($valores['telefono']); ?>" required>

        <label for="puesto">Puesto que solicitas</label>
        <input type="text" id="puesto" name="puesto" maxlength="150" value="<?php echo h($valores['puesto']); ?>" required>

        <label for="escolaridad">Escolaridad</label>
        <select id="escolaridad" name="escolaridad" required>
            <option value="">Elige una opción</option>
            <?php foreach ($niveles as $nivel) { ?>
                <option value="<?php echo h($nivel); ?>" <?php echo $valores['escolaridad'] === $nivel ? 'selected' : ''; ?>><?php echo h($nivel); ?></option>
            <?php } ?>
        </select>

        <label for="experiencia">Experiencia laboral</label>
        <textarea id="experiencia" name="experiencia" maxlength="900" rows="5" required><?php echo h($valores['experiencia']); ?></textarea>

        <label for="llave_privada">Tu llave privada (archivo .pem)</label>
        <input type="file" id="llave_privada" data-archivo accept=".pem,.key" required>
        <p class="ayuda">Se usa solo para firmar ahora. No se guarda.</p>

        <label for="certificado">Tu certificado (archivo .crt)</label>
        <input type="file" id="certificado" data-archivo accept=".crt,.pem,.cer" required>

        <button type="submit" class="boton" data-espera="Firmando y guardando...">Firmar y enviar solicitud</button>
    </form>
<?php } ?>

<?php include __DIR__ . '/plantilla/pie.php'; ?>
