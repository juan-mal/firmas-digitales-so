<?php
// Parte de arriba de todas las páginas. Cada página define $titulo y $paginaActual antes de incluirla.
if (!isset($titulo)) { $titulo = 'Firmas digitales'; }
if (!isset($paginaActual)) { $paginaActual = ''; }

function claseMenu($pagina, $actual)
{
    return $pagina === $actual ? 'activo' : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($titulo); ?> - Firmas digitales</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>
<header class="barra">
    <div class="contenedor barra-interna">
        <a class="logo" href="index.php">Firmas digitales</a>
        <nav>
            <a class="<?php echo claseMenu('inicio', $paginaActual); ?>" href="index.php">Inicio</a>
            <a class="<?php echo claseMenu('admin', $paginaActual); ?>" href="admin.php">Administrador</a>
            <a class="<?php echo claseMenu('usuario', $paginaActual); ?>" href="usuario.php">Usuario</a>
            <a class="<?php echo claseMenu('solicitud', $paginaActual); ?>" href="solicitud.php">Solicitud de empleo</a>
            <a class="<?php echo claseMenu('revision', $paginaActual); ?>" href="revision.php">Revisión</a>
        </nav>
    </div>
</header>
<main class="contenedor">
