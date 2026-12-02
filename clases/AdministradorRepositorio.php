<?php
// Guarda y lee al administrador en la base de datos (sin llave privada).
class AdministradorRepositorio
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function existe()
    {
        return $this->obtenerId() !== null;
    }

    public function obtenerId()
    {
        $id = $this->pdo->query('SELECT id FROM administrador ORDER BY id LIMIT 1')->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    // Regresa un objeto FirmaElectronicaAdmin, o null si todavía no hay administrador
    public function obtener()
    {
        $fila = $this->pdo->query('SELECT * FROM administrador ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (!$fila) {
            return null;
        }
        $admin = new FirmaElectronicaAdmin($fila['nombre'], $fila['correo'], $fila['organizacion'], $fila['unidad']);
        $admin->setLlavePublica($fila['llave_publica']);
        $admin->setCertificado($fila['certificado']);
        return $admin;
    }

    // Si ya había administrador se actualiza (regenerar); si no, se inserta
    public function guardar(FirmaElectronicaAdmin $admin)
    {
        $id = $this->obtenerId();
        if ($id === null) {
            $sql = 'INSERT INTO administrador (nombre, correo, organizacion, unidad, llave_publica, certificado)
                    VALUES (?, ?, ?, ?, ?, ?)';
            $this->pdo->prepare($sql)->execute(array(
                $admin->getNombre(), $admin->getCorreo(), $admin->getOrganizacion(),
                $admin->getUnidad(), $admin->getLlavePublica(), $admin->getCertificado()
            ));
        } else {
            $sql = 'UPDATE administrador
                    SET nombre = ?, correo = ?, organizacion = ?, unidad = ?,
                        llave_publica = ?, certificado = ?, fecha_generacion = NOW()
                    WHERE id = ?';
            $this->pdo->prepare($sql)->execute(array(
                $admin->getNombre(), $admin->getCorreo(), $admin->getOrganizacion(),
                $admin->getUnidad(), $admin->getLlavePublica(), $admin->getCertificado(), $id
            ));
        }
    }
}
