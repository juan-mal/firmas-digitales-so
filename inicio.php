<?php
require_once __DIR__ . '/config.php';

spl_autoload_register(function ($clase) {
    $archivo = __DIR__ . '/clases/' . $clase . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});

if (PHP_SAPI !== 'cli') {
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; connect-src 'self'; "
        . "base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
}

function h($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mensajeError(Throwable $e)
{
    if ($e instanceof PDOException || !($e instanceof Exception)) {
        error_log('Firmas digitales: error interno ' . get_class($e));
        return 'No se pudo completar la operación. Comprueba la instalación y vuelve a intentarlo.';
    }
    return $e->getMessage();
}
