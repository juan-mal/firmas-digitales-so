<?php

class Conexion
{
    private $pdo;

    public function __construct()
    {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PUERTO
                . ';dbname=' . DB_NOMBRE . ';charset=utf8mb4';
            $this->pdo = new PDO($dsn, DB_USUARIO, DB_CLAVE, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('No se pudo conectar a la base de datos. '
                . 'Comprueba que MySQL o MariaDB esté iniciado, que importaste base_datos.sql '
                . 'y que la conexión de config.php sea correcta.');
        }
    }

    public function getPdo()
    {
        return $this->pdo;
    }

    // La regeneración y las operaciones que usan el certificado activo se turnan.
    public function escritura(callable $operacion)
    {
        $nombre = 'firmas:' . substr(hash('sha256', DB_NOMBRE), 0, 40);
        $consulta = $this->pdo->prepare('SELECT GET_LOCK(?, 5)');
        $consulta->execute([$nombre]);
        if ((int) $consulta->fetchColumn() !== 1) {
            throw new RuntimeException('Hay otra operación en curso. Intenta de nuevo en un momento.');
        }

        try {
            return $operacion();
        } finally {
            $liberar = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
            $liberar->execute([$nombre]);
        }
    }
}
