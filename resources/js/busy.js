// Indicador de carga global y bloqueo de envíos repetidos.
const loader = () => document.getElementById('page-loader');
const MAX_BUSY_MS = 30000;

let pending = 0;

export const showLoader = () => {
    pending++;
    loader()?.classList.remove('d-none');
};

export const hideLoader = () => {
    pending = Math.max(0, pending - 1);

    if (pending === 0) {
        loader()?.classList.add('d-none');
    }
};

const spinner = () => {
    const element = document.createElement('span');

    element.className = 'spinner-border spinner-border-sm me-1';
    element.setAttribute('aria-hidden', 'true');

    return element;
};

/** Deja los botones de envío deshabilitados y con spinner; devuelve la función que los restaura. */
export const lockButtons = (form, submitter = null) => {
    const buttons = [...form.querySelectorAll('[type="submit"]')];
    const withSpinner = submitter ?? buttons[0];
    const spinning = withSpinner?.querySelector('.spinner-border') ? null : spinner();

    buttons.forEach((button) => { button.disabled = true; });
    withSpinner?.prepend(...(spinning ? [spinning] : []));

    return () => {
        buttons.forEach((button) => { button.disabled = false; });
        spinning?.remove();
    };
};

window.portalLoader = { show: showLoader, hide: hideLoader };

// Formularios con navegación normal: bloquea el reenvío y muestra el loader.
// Los que otros manejadores ya cancelaron (modales, offline, confirmación) se omiten.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset.busy === '1') {
        event.preventDefault();

        return;
    }

    // Los modales y las confirmaciones tienen su propio manejo (se registra después de este).
    if (event.defaultPrevented || form.target === '_blank' || form.hasAttribute('data-no-loader') || form.hasAttribute('data-confirm') || form.closest('#form-modal')) {
        return;
    }

    form.dataset.busy = '1';
    showLoader();

    // Se deshabilita después de que el navegador toma los datos (conserva el valor del botón).
    setTimeout(() => {
        const unlock = lockButtons(form, event.submitter);

        setTimeout(() => {
            unlock();
            hideLoader();
            delete form.dataset.busy;
        }, MAX_BUSY_MS);
    }, 0);
});

// Al volver con el botón atrás (bfcache) la página no debe quedar bloqueada.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    pending = 0;
    loader()?.classList.add('d-none');
    document.querySelectorAll('form[data-busy]').forEach((form) => {
        delete form.dataset.busy;
        form.querySelectorAll('[type="submit"]').forEach((button) => { button.disabled = false; });
        form.querySelectorAll('.spinner-border').forEach((element) => element.remove());
    });
});
