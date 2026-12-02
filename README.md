# Sistema web de firmas digitales

Trabajo final de Sistemas Operativos, Tema VI. La aplicación usa PHP y OpenSSL para crear una autoridad interna, emitir certificados y firmar solicitudes de empleo. MySQL o MariaDB guarda la información pública y las solicitudes.

## Instalación con XAMPP

1. Descomprime el código y coloca la carpeta `firmas` en `C:\xampp\htdocs\`.
2. Inicia Apache y MySQL desde XAMPP. Confirma que PHP 8.2 o superior tiene habilitadas las extensiones `openssl` y `pdo_mysql`.
3. En `http://localhost/phpmyadmin` abre **Importar**, elige `base_datos.sql` y ejecuta la importación. El script crea el esquema `firmas_digitales`.
4. Si la conexión local usa otro puerto o credenciales, configura las variables `FIRMAS_DB_HOST`, `FIRMAS_DB_PUERTO`, `FIRMAS_DB_NOMBRE`, `FIRMAS_DB_USUARIO` y `FIRMAS_DB_CLAVE` en el proceso PHP. Los valores por defecto en `config.php` coinciden con una instalación local de XAMPP.
5. Abre `http://localhost/firmas/` en un navegador con JavaScript. El archivo `openssl.cnf` del proyecto define los perfiles de certificado y funciona también en Windows.

En una instancia dedicada a esta práctica, configura `file_uploads=Off`, `enable_post_data_reading=Off`, `display_errors=Off` y `zend.exception_ignore_args=On` en el PHP que atiende la aplicación. Reinicia Apache si cambias su `php.ini`. Los formularios leen archivos por JavaScript y envían JSON con un máximo de 8 KiB. La práctica local de XAMPP se ejecuta en el propio equipo. En una instalación remota haría falta HTTPS con un certificado de servidor separado y un entorno que evite registrar o guardar en disco el cuerpo de las peticiones.

## Recorrido

1. **Administrador.** Escribe los datos de la autoridad y genera sus credenciales. El navegador descarga un ZIP que contiene la privada, la pública y el certificado raíz. Extrae los archivos y conserva la privada en tu equipo.
2. **Usuario.** Escribe los datos del usuario. Para autorizar la emisión, el administrador selecciona su propia llave privada en ese formulario. El ZIP del usuario contiene las dos llaves del usuario y su certificado firmado por la autoridad.
3. **Solicitud de empleo.** Completa el formulario y selecciona la llave privada y el certificado del usuario desde su último ZIP. Se guarda la solicitud con su firma en hexadecimal y una copia del certificado.
4. **Revisión.** Consulta por separado la firma de los datos y la cadena del certificado contra la autoridad activa. Para volver a emitir credenciales, los paneles explican el efecto y piden confirmar.

Los certificados de esta práctica sirven para uso interno. La aplicación funciona sin cuentas ni inicio de sesión y está pensada para una demostración local con datos ficticios.

## Diseño del código

| Clase o archivo | Responsabilidad |
|---|---|
| `FirmaElectronica` | Encapsula los datos del titular y reúne RSA, CSR, firma y verificación. |
| `FirmaElectronicaAdmin` | Emite la raíz autofirmada y revisa la cadena y la vigencia. |
| `FirmaElectronicaUser` | Usa el certificado y la llave del administrador para emitir el certificado del usuario. |
| `Solicitud` | Representa los datos y reproduce el texto que se firma. |
| `Conexion` y repositorios | Conexión PDO, consultas preparadas y persistencia de los datos públicos. |
| `LectorArchivos` | Lee los campos JSON y limita el tamaño de los archivos recibidos. |
| `PaqueteDescarga` | Construye el ZIP de credenciales en memoria. |

El EER está en `diagrama_EER.svg` y el esquema en `base_datos.sql`. La llave privada queda en el ZIP descargado por su titular. En el servidor solo se usa durante la petición. La firma usa RSA con SHA-512 y se guarda como 512 caracteres hexadecimales. Una raíz regenerada cambia la confianza de los certificados anteriores. Regenerar solo el certificado de usuario mantiene la verificación de las solicitudes históricas con el certificado adjunto.

## Prueba rápida

Firma una solicitud ficticia y abre **Revisión**. Debe mostrar firma y cadena válidas. En una base de prueba, cambia únicamente el puesto del registro y recarga. Debe fallar la firma. Devuelve el puesto a su valor inicial, regenera la raíz con confirmación y recarga de nuevo. La firma vuelve a ser válida y la cadena anterior falla contra la nueva raíz.
