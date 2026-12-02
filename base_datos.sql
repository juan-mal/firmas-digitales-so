-- Base de datos del sistema de firmas digitales
-- Importar con: phpMyAdmin > Importar, o  mysql -u root < base_datos.sql

CREATE DATABASE IF NOT EXISTS firmas_digitales
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE firmas_digitales;

-- Solo hay un administrador (la autoridad). Aquí NO existe columna para la llave privada.
CREATE TABLE IF NOT EXISTS administrador (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    organizacion VARCHAR(200) NOT NULL,
    unidad VARCHAR(150) NOT NULL,
    llave_publica TEXT NOT NULL,
    certificado TEXT NOT NULL,
    fecha_generacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuarios con su certificado firmado por el administrador.
CREATE TABLE IF NOT EXISTS usuario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    organizacion VARCHAR(200) NOT NULL,
    unidad VARCHAR(150) NOT NULL,
    llave_publica TEXT NOT NULL,
    certificado TEXT NOT NULL,
    administrador_id INT NOT NULL,
    fecha_generacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_administrador
        FOREIGN KEY (administrador_id) REFERENCES administrador(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Solicitudes de empleo: datos + firma (hexadecimal) + certificado que la acompaña.
CREATE TABLE IF NOT EXISTS solicitud (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre_solicitante VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NOT NULL,
    puesto VARCHAR(150) NOT NULL,
    escolaridad VARCHAR(100) NOT NULL,
    experiencia TEXT NOT NULL,
    firma TEXT NOT NULL,
    certificado_usuario TEXT NOT NULL,
    fecha_solicitud DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_solicitud_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuario(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
