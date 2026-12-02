<?php
// Representa una solicitud de empleo (solo guarda datos).
class Solicitud
{
    public const NIVELES = ['Bachillerato', 'Técnico', 'Licenciatura', 'Maestría', 'Doctorado'];

    private $id;
    private $usuarioId;
    private $nombre;
    private $telefono;
    private $puesto;
    private $escolaridad;
    private $experiencia;
    private $firma;
    private $certificado;
    private $fecha;
    private $correo; // solo se llena cuando se lee de la base (para mostrarlo)

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getUsuarioId() { return $this->usuarioId; }
    public function setUsuarioId($usuarioId) { $this->usuarioId = $usuarioId; }

    public function getNombre() { return $this->nombre; }
    public function setNombre($nombre) { $this->nombre = $nombre; }

    public function getTelefono() { return $this->telefono; }
    public function setTelefono($telefono) { $this->telefono = $telefono; }

    public function getPuesto() { return $this->puesto; }
    public function setPuesto($puesto) { $this->puesto = $puesto; }

    public function getEscolaridad() { return $this->escolaridad; }
    public function setEscolaridad($escolaridad) { $this->escolaridad = $escolaridad; }

    public function getExperiencia() { return $this->experiencia; }
    public function setExperiencia($experiencia)
    {
        $this->experiencia = $experiencia;
    }

    public function getFirma() { return $this->firma; }
    public function setFirma($firma) { $this->firma = $firma; }

    public function getCertificado() { return $this->certificado; }
    public function setCertificado($certificado) { $this->certificado = $certificado; }

    public function getFecha() { return $this->fecha; }
    public function setFecha($fecha) { $this->fecha = $fecha; }

    public function getCorreo() { return $this->correo; }
    public function setCorreo($correo) { $this->correo = $correo; }

    // El texto exacto que se firma. Si alguien cambia un dato en la base de datos,
    // este texto cambia y la verificación de la firma falla.
    public function getCadenaOriginal()
    {
        return "NOMBRE: " . $this->nombre . "\n"
            . "TELEFONO: " . $this->telefono . "\n"
            . "PUESTO: " . $this->puesto . "\n"
            . "ESCOLARIDAD: " . $this->escolaridad . "\n"
            . "EXPERIENCIA: " . $this->experiencia;
    }

    public function validar()
    {
        foreach ([
            [$this->getNombre(), 'nombre', 150],
            [$this->getTelefono(), 'teléfono', 30],
            [$this->getPuesto(), 'puesto', 150],
        ] as [$valor, $campo, $maximo]) {
            if (preg_match('/\A[^\p{Cc}]{1,' . $maximo . '}\z/u', $valor) !== 1) {
                throw new InvalidArgumentException('Escribe un valor de hasta ' . $maximo . ' caracteres para ' . $campo . '.');
            }
        }
        if (!in_array($this->getEscolaridad(), self::NIVELES, true)) {
            throw new InvalidArgumentException('Elige una opción de escolaridad.');
        }
        if (preg_match('/\A[^\x00\r]{1,900}\z/u', $this->getExperiencia()) !== 1) {
            throw new InvalidArgumentException('Describe tu experiencia en un máximo de 900 caracteres.');
        }
    }
}
