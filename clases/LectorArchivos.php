<?php

class LectorArchivos
{
    private const LIMITE_PETICION = 8192;
    private const LIMITE_ARCHIVO = 4096;
    private $datos;

    public function __construct()
    {
        $tipo = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
        if ($tipo !== 'application/json') {
            throw new InvalidArgumentException('Envía el formulario desde la página con JavaScript habilitado.');
        }
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > self::LIMITE_PETICION) {
            throw new InvalidArgumentException('El formulario es demasiado grande. Revisa los archivos y la extensión del texto.');
        }
        $cuerpo = file_get_contents('php://input', false, null, 0, self::LIMITE_PETICION + 1);
        $this->datos = is_string($cuerpo) ? json_decode($cuerpo, true) : null;
        if (!is_string($cuerpo) || strlen($cuerpo) > self::LIMITE_PETICION || !is_array($this->datos)) {
            throw new InvalidArgumentException('No se pudo leer el formulario. Revisa los datos y vuelve a enviarlo.');
        }
    }

    public function texto($campo, $valorInicial = '')
    {
        $valor = $this->datos[$campo] ?? $valorInicial;
        if (!is_string($valor)) {
            throw new InvalidArgumentException('El formulario contiene un campo con formato incorrecto.');
        }
        return trim($valor);
    }

    public function leer($campo, $descripcion)
    {
        $contenido = $this->texto($campo);
        if ($contenido === '') {
            throw new InvalidArgumentException('Selecciona ' . $descripcion . '.');
        }
        if (strlen($contenido) > self::LIMITE_ARCHIVO) {
            throw new InvalidArgumentException('El archivo de ' . $descripcion . ' es demasiado grande. Selecciona el PEM generado por el sistema.');
        }
        return $contenido;
    }
}
