<?php

class FirmaElectronicaUser extends FirmaElectronica
{
    private $certificadoAdmin = '';
    private $llavePrivadaAdmin = '';

    public function getCertificadoAdmin()
    {
        return $this->certificadoAdmin;
    }

    public function setCertificadoAdmin($certificadoAdmin)
    {
        $this->certificadoAdmin = $certificadoAdmin;
    }

    public function getLlavePrivadaAdmin()
    {
        return $this->llavePrivadaAdmin;
    }

    public function setLlavePrivadaAdmin($llavePrivadaAdmin)
    {
        $this->llavePrivadaAdmin = $llavePrivadaAdmin;
    }

    public function generar()
    {
        try {
            return parent::generar();
        } finally {
            $this->setLlavePrivadaAdmin('');
        }
    }

    protected function firmarCsr($csr, $llavePrivada)
    {
        $certificado = $this->getCertificadoAdmin();
        if ($certificado === '') {
            throw new RuntimeException('Primero se necesita un certificado de administrador.');
        }
        $llave = @openssl_pkey_get_private($this->getLlavePrivadaAdmin());
        if ($llave === false || !@openssl_x509_check_private_key($certificado, $llave)) {
            throw new InvalidArgumentException('La llave privada seleccionada no corresponde al certificado activo del administrador.');
        }
        return $this->emitirCertificado($csr, $certificado, $llave, 'usuario');
    }
}
