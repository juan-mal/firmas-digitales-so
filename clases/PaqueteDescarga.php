<?php

class PaqueteDescarga
{
    public function crear(array $archivos)
    {
        $contenido = '';
        $directorio = '';
        foreach ($archivos as $nombre => $datos) {
            $posicion = strlen($contenido);
            $tamano = strlen($datos);
            $largoNombre = strlen($nombre);
            $crc = crc32($datos);
            // Registros ZIP sin compresión, construidos sin un archivo temporal.
            $contenido .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 33,
                $crc, $tamano, $tamano, $largoNombre, 0) . $nombre . $datos;
            $directorio .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 33,
                $crc, $tamano, $tamano, $largoNombre, 0, 0, 0, 0, 0, $posicion) . $nombre;
        }
        $cantidad = count($archivos);
        $cierre = pack('VvvvvVVv', 0x06054b50, 0, 0, $cantidad, $cantidad,
            strlen($directorio), strlen($contenido), 0);
        return $contenido . $directorio . $cierre;
    }
}
