<?php
// Guarda y busca usuarios en la base de datos (sin llave privada).
class UsuarioRepositorio
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function obtenerPorCorreo($correo)
    {
        $consulta = $this->pdo->prepare('SELECT id, certificado FROM usuario WHERE correo = ?');
        $consulta->execute([$correo]);
        $fila = $consulta->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    public function obtenerIdPorCorreo($correo)
    {
        $fila = $this->obtenerPorCorreo($correo);
        return $fila === null ? null : (int) $fila['id'];
    }

    public function existeCorreo($correo)
    {
        return $this->obtenerIdPorCorreo($correo) !== null;
    }

    // Si el correo ya existe se actualiza (regenerar); si no, se inserta
    public function guardar(FirmaElectronicaUser $usuario, $administradorId)
    {
        $id = $this->obtenerIdPorCorreo($usuario->getCorreo());
        if ($id === null) {
            $sql = 'INSERT INTO usuario (nombre, correo, organizacion, unidad, llave_publica, certificado, administrador_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?)';
            $this->pdo->prepare($sql)->execute(array(
                $usuario->getNombre(), $usuario->getCorreo(), $usuario->getOrganizacion(),
                $usuario->getUnidad(), $usuario->getLlavePublica(), $usuario->getCertificado(),
                $administradorId
            ));
        } else {
            $sql = 'UPDATE usuario
                    SET nombre = ?, organizacion = ?, unidad = ?, llave_publica = ?, certificado = ?,
                        administrador_id = ?, fecha_generacion = NOW()
                    WHERE id = ?';
            $this->pdo->prepare($sql)->execute(array(
                $usuario->getNombre(), $usuario->getOrganizacion(), $usuario->getUnidad(),
                $usuario->getLlavePublica(), $usuario->getCertificado(), $administradorId, $id
            ));
        }
    }
}
