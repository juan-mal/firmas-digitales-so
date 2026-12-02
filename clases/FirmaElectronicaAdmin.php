<?php

class FirmaElectronicaAdmin extends FirmaElectronica
{
    protected function firmarCsr($csr, $llavePrivada)
    {
        return $this->emitirCertificado($csr, null, $llavePrivada, 'autoridad');
    }

    public function verificarRaiz()
    {
        if ($this->getCertificado() === '') {
            return false;
        }
        $certificado = @openssl_x509_read($this->getCertificado());
        if ($certificado === false) {
            return false;
        }
        $datos = openssl_x509_parse($certificado);
        $llave = openssl_pkey_get_public($certificado);
        return $datos !== false && $llave !== false
            && $datos['subject'] === $datos['issuer']
            && str_contains($datos['extensions']['basicConstraints'] ?? '', 'CA:TRUE')
            && openssl_x509_verify($certificado, $llave) === 1;
    }

    public function certificadoEmitidoPorMi($certificadoUsuarioPem)
    {
        if ($this->getCertificado() === '') {
            return false;
        }
        $raiz = @openssl_x509_read($this->getCertificado());
        $certificado = @openssl_x509_read($certificadoUsuarioPem);
        if ($raiz === false || $certificado === false) {
            return false;
        }
        $datosRaiz = openssl_x509_parse($raiz);
        $datosUsuario = openssl_x509_parse($certificado);
        $llave = openssl_pkey_get_public($raiz);
        return $datosRaiz !== false && $datosUsuario !== false && $llave !== false
            && $datosUsuario['issuer'] === $datosRaiz['subject']
            && openssl_x509_fingerprint($raiz, 'sha256') !== openssl_x509_fingerprint($certificado, 'sha256')
            && openssl_x509_verify($certificado, $llave) === 1;
    }

    public function verificarCadena($certificadoUsuario)
    {
        $raizValida = $this->verificarRaiz();
        $raizVigente = $this->certificadoVigente($this->getCertificado());
        $emitido = $this->certificadoEmitidoPorMi($certificadoUsuario);
        $usuarioVigente = $this->certificadoVigente($certificadoUsuario);

        return [
            'raiz_valida' => $raizValida,
            'raiz_vigente' => $raizVigente,
            'emitido_por_admin' => $emitido,
            'usuario_vigente' => $usuarioVigente,
            'cadena_valida' => $raizValida && $raizVigente && $emitido && $usuarioVigente,
        ];
    }

    public function verificarSolicitud(Solicitud $solicitud)
    {
        $certificado = $solicitud->getCertificado();
        return $this->verificarCadena($certificado) + [
            'firma_valida' => $this->verificarFirmaConCertificado(
                $solicitud->getCadenaOriginal(), $solicitud->getFirma(), $certificado
            ),
        ];
    }
}
