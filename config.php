<?php
define('DB_HOST', getenv('FIRMAS_DB_HOST') ?: '127.0.0.1');
define('DB_PUERTO', getenv('FIRMAS_DB_PUERTO') ?: '3306');
define('DB_NOMBRE', getenv('FIRMAS_DB_NOMBRE') ?: 'firmas_digitales');
define('DB_USUARIO', getenv('FIRMAS_DB_USUARIO') ?: 'root');
define('DB_CLAVE', getenv('FIRMAS_DB_CLAVE') ?: '');

define('ORGANIZACION', 'Instituto Tecnológico de Tuxtla Gutiérrez');
define('OPENSSL_CNF', __DIR__ . '/openssl.cnf');
