function activarDescarga(contenedor) {
    const enlace = contenedor.querySelector('[data-descarga-auto]');
    if (!enlace) return;
    const bytes = Uint8Array.from(atob(enlace.dataset.zip), letra => letra.charCodeAt(0));
    const url = URL.createObjectURL(new Blob([bytes], {type: 'application/zip'}));
    enlace.href = url;
    delete enlace.dataset.zip;
    window.addEventListener('pagehide', () => URL.revokeObjectURL(url), {once: true});
    enlace.click();
}

document.addEventListener('submit', async evento => {
    const formulario = evento.target;
    if (!formulario.matches('[data-envio]')) return;
    evento.preventDefault();

    const boton = formulario.querySelector('button[type="submit"]');
    const aviso = formulario.querySelector('[data-error-envio]');
    const etiqueta = boton.textContent;
    aviso.hidden = true;
    boton.disabled = true;
    boton.textContent = boton.dataset.espera;

    try {
        const datos = Object.fromEntries(new FormData(formulario));
        for (const campo of formulario.querySelectorAll('input[data-archivo]')) {
            const archivo = campo.files[0];
            if (!archivo) throw new Error('Selecciona los archivos solicitados.');
            if (archivo.size > 4096) throw new Error('Selecciona los archivos PEM que descargaste del sistema.');
            datos[campo.id] = await archivo.text();
        }
        const cuerpo = JSON.stringify(datos);
        if (new TextEncoder().encode(cuerpo).length > 8192) {
            throw new Error('El formulario es demasiado grande. Reduce la extensión del texto o revisa los archivos.');
        }

        const respuesta = await fetch(formulario.action, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: cuerpo,
            cache: 'no-store'
        });
        if (!respuesta.ok) throw new Error('El servidor no pudo responder. Intenta nuevamente.');

        const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
        const principal = pagina.querySelector('main');
        if (!principal) throw new Error('No se recibió la página esperada. Intenta nuevamente.');
        document.querySelector('main').replaceWith(principal);
        window.scrollTo(0, 0);
        const mensaje = principal.querySelector('[role="alert"], [role="status"]');
        if (mensaje) {
            mensaje.tabIndex = -1;
            mensaje.focus();
        }
        activarDescarga(principal);
    } catch (error) {
        aviso.textContent = error instanceof TypeError ? 'No se pudo conectar con el servidor.' : error.message;
        aviso.hidden = false;
        aviso.focus();
    } finally {
        boton.disabled = false;
        boton.textContent = etiqueta;
    }
});
