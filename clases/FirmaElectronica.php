<?php
// Clase abstracta: contiene todo lo que tienen en común el administrador
// y los usuarios (datos del titular, crear llaves, CSR, firmar y verificar).
// Lo único que cambia entre hijos es QUIÉN firma el CSR.
abstract class FirmaElectronica
{
    // Parámetros fijos (los de la guía de la materia)
    const ALGORITMO = 'sha512';
    const BITS = 2048;
    const DIAS_VIGENCIA = 1825; // 5 años
    const PAIS = 'MX';
    const ESTADO = 'Chiapas';
    const CIUDAD = 'Tuxtla Gutierrez';

    // Atributos privados: solo se tocan con getters y setters.
    // OJO: aquí NO existe un atributo para la llave privada, así no se puede guardar.
    private $nombre;
    private $correo;
    private $organizacion;
    private $unidad;
    private $llavePublica;
    private $certificado;

    public function __construct($nombre = '', $correo = '', $organizacion = '', $unidad = '')
    {
        $this->setNombre($nombre);
        $this->setCorreo($correo);
        $this->setOrganizacion($organizacion);
        $this->setUnidad($unidad);
        $this->setLlavePublica('');
        $this->setCertificado('');
    }

    // ---------- Getters y setters ----------

    public function getNombre()
    {
        return $this->nombre;
    }

    public function setNombre($nombre)
    {
        $this->nombre = trim($nombre);
    }

    public function getCorreo()
    {
        return $this->correo;
    }

    public function setCorreo($correo)
    {
        $this->correo = trim($correo);
    }

    public function getOrganizacion()
    {
        return $this->organizacion;
    }

    public function setOrganizacion($organizacion)
    {
        $this->organizacion = trim($organizacion);
    }

    public function getUnidad()
    {
        return $this->unidad;
    }

    public function setUnidad($unidad)
    {
        $this->unidad = trim($unidad);
    }

    public function getLlavePublica()
    {
        return $this->llavePublica;
    }

    public function setLlavePublica($llavePublica)
    {
        $this->llavePublica = $llavePublica;
    }

    public function getCertificado()
    {
        return $this->certificado;
    }

    public function setCertificado($certificado)
    {
        $this->certificado = $certificado;
    }

    // Parte del nombre de los archivos que se descargan (sale del correo)
    public function getPrefijoArchivos()
    {
        $prefijo = preg_replace('/[^a-z0-9]+/', '_', strtolower($this->getCorreo()));
        return trim($prefijo, '_');
    }


    abstract protected function firmarCsr($csr, $llavePrivada);

    public function generar()
    {
        $this->validarDatos();
        $opciones = [
            'config' => OPENSSL_CNF,
            'digest_alg' => self::ALGORITMO,
            'private_key_bits' => self::BITS,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        $llave = @openssl_pkey_new($opciones);
        if ($llave === false || !@openssl_pkey_export($llave, $privada, null, $opciones)) {
            throw new RuntimeException('No se pudo generar la llave RSA. Comprueba OpenSSL y openssl.cnf.');
        }
        $detalles = openssl_pkey_get_details($llave);
        if ($detalles === false) {
            throw new RuntimeException('No se pudo obtener la llave pública.');
        }

        $dn = [
            'countryName' => self::PAIS,
            'stateOrProvinceName' => self::ESTADO,
            'localityName' => self::CIUDAD,
            'organizationName' => $this->getOrganizacion(),
            'organizationalUnitName' => $this->getUnidad(),
            'commonName' => $this->getNombre(),
            'emailAddress' => $this->getCorreo(),
        ];
        $csr = @openssl_csr_new($dn, $llave, $opciones);
        if ($csr === false) {
            throw new RuntimeException('No se pudo crear la petición de certificado (CSR). Comprueba los datos del titular.');
        }

        $this->setCertificado($this->firmarCsr($csr, $llave));
        $this->setLlavePublica($detalles['key']);
        return [
            'privada' => $privada,
            'publica' => $this->getLlavePublica(),
            'certificado' => $this->getCertificado(),
        ];
    }

    private function validarDatos()
    {
        foreach (['nombre' => $this->getNombre(), 'organización' => $this->getOrganizacion(), 'unidad' => $this->getUnidad()] as $campo => $valor) {
            if (preg_match('/\A[^\p{Cc}]{1,64}\z/u', $valor) !== 1) {
                throw new InvalidArgumentException('Escribe un valor de hasta 64 caracteres para ' . $campo . '.');
            }
        }
        if (strlen($this->getCorreo()) > 128 || !filter_var($this->getCorreo(), FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Escribe un correo válido de hasta 128 caracteres.');
        }
    }

    protected function emitirCertificado($csr, $certificadoEmisor, $llaveEmisor, $perfil)
    {
        $opciones = [
            'config' => OPENSSL_CNF,
            'digest_alg' => self::ALGORITMO,
            'x509_extensions' => $perfil,
        ];
        $certificado = @openssl_csr_sign(
            $csr, $certificadoEmisor, $llaveEmisor,
            self::DIAS_VIGENCIA, $opciones, random_int(1, PHP_INT_MAX)
        );
        if ($certificado === false || !openssl_x509_export($certificado, $pem)) {
            throw new RuntimeException('No se pudo emitir el certificado X.509.');
        }
        return $pem;
    }

    public function firmarDocumento($cadenaOriginal, $llavePrivadaPem)
    {
        $llave = @openssl_pkey_get_private($llavePrivadaPem);
        if ($llave === false) {
            throw new InvalidArgumentException('Selecciona la llave privada PEM descargada al generar tus llaves.');
        }
        if (!@openssl_sign($cadenaOriginal, $firma, $llave, OPENSSL_ALGO_SHA512)) {
            throw new RuntimeException('No se pudo generar la firma.');
        }
        return bin2hex($firma);
    }

    public function verificarFirmaConLlavePublica($cadenaOriginal, $firmaHex, $llavePublicaPem)
    {
        return $this->verificar($cadenaOriginal, $firmaHex, @openssl_pkey_get_public($llavePublicaPem));
    }

    public function verificarFirmaConCertificado($cadenaOriginal, $firmaHex, $certificadoPem)
    {
        $certificado = @openssl_x509_read($certificadoPem);
        $llave = $certificado === false ? false : openssl_pkey_get_public($certificado);
        return $this->verificar($cadenaOriginal, $firmaHex, $llave);
    }

    private function verificar($cadenaOriginal, $firmaHex, $llave)
    {
        if ($llave === false || $firmaHex === '' || strlen($firmaHex) % 2 !== 0 || !ctype_xdigit($firmaHex)) {
            return false;
        }
        return @openssl_verify($cadenaOriginal, hex2bin($firmaHex), $llave, OPENSSL_ALGO_SHA512) === 1;
    }

    public function normalizarCertificado($pem)
    {
        $formato = '/\A-----BEGIN CERTIFICATE-----\r?\n(?:[A-Za-z0-9+\/=]+\r?\n)+-----END CERTIFICATE-----\z/';
        if (!preg_match($formato, trim($pem))) {
            throw new InvalidArgumentException('Selecciona únicamente el certificado .crt descargado con tus llaves.');
        }
        $certificado = @openssl_x509_read($pem);
        if ($certificado === false || !openssl_x509_export($certificado, $texto)) {
            throw new InvalidArgumentException('El certificado seleccionado está dañado o es inválido.');
        }
        return $texto;
    }

    public function getCorreoDeCertificado($certificadoPem)
    {
        $datos = @openssl_x509_parse($certificadoPem);
        $correo = $datos['subject']['emailAddress'] ?? '';
        return is_string($correo) ? $correo : '';
    }

    public function llaveCorrespondeACertificado($certificadoPem, $llavePrivadaPem)
    {
        $certificado = @openssl_x509_read($certificadoPem);
        $llave = @openssl_pkey_get_private($llavePrivadaPem);
        return $certificado !== false && $llave !== false && @openssl_x509_check_private_key($certificado, $llave);
    }

    public function certificadoVigente($certificadoPem)
    {
        if ($certificadoPem === '') {
            return false;
        }
        $datos = @openssl_x509_parse($certificadoPem);
        $ahora = time();
        return isset($datos['validFrom_time_t'], $datos['validTo_time_t'])
            && $ahora >= $datos['validFrom_time_t'] && $ahora <= $datos['validTo_time_t'];
    }
}
