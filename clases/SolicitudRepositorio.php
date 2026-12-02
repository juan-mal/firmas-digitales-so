<?php
// Guarda y lista las solicitudes de empleo.
class SolicitudRepositorio
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function guardar(Solicitud $solicitud)
    {
        $sql = 'INSERT INTO solicitud
                (usuario_id, nombre_solicitante, telefono, puesto, escolaridad, experiencia, firma, certificado_usuario)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $this->pdo->prepare($sql)->execute(array(
            $solicitud->getUsuarioId(), $solicitud->getNombre(), $solicitud->getTelefono(),
            $solicitud->getPuesto(), $solicitud->getEscolaridad(), $solicitud->getExperiencia(),
            $solicitud->getFirma(), $solicitud->getCertificado()
        ));
    }

    // Regresa una lista de objetos Solicitud (las más nuevas primero)
    public function listar()
    {
        $sql = 'SELECT s.*, u.correo
                FROM solicitud s
                INNER JOIN usuario u ON u.id = s.usuario_id
                ORDER BY s.fecha_solicitud DESC, s.id DESC';
        $filas = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $lista = array();
        foreach ($filas as $fila) {
            $solicitud = new Solicitud();
            $solicitud->setId($fila['id']);
            $solicitud->setUsuarioId($fila['usuario_id']);
            $solicitud->setNombre($fila['nombre_solicitante']);
            $solicitud->setTelefono($fila['telefono']);
            $solicitud->setPuesto($fila['puesto']);
            $solicitud->setEscolaridad($fila['escolaridad']);
            $solicitud->setExperiencia($fila['experiencia']);
            $solicitud->setFirma($fila['firma']);
            $solicitud->setCertificado($fila['certificado_usuario']);
            $solicitud->setFecha($fila['fecha_solicitud']);
            $solicitud->setCorreo($fila['correo']);
            $lista[] = $solicitud;
        }
        return $lista;
    }
}
