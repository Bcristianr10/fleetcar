// Indicador de carga global y bloqueo de envíos repetidos.
const loader = () => document.getElementById('page-loader');
const MAX_BUSY_MS = 30000;

// Cada bloqueo abierto, con su mensaje; se ve el del más reciente.
const stack = [];

const paint = () => {
    const overlay = loader();

    if (!overlay) {
        return;
    }

    const message = stack.at(-1)?.message;
    const text = overlay.querySelector('[data-loader-message]');

    text.textContent = message || text.dataset.default;
    overlay.classList.toggle('d-none', !stack.length);
};

export const showLoader = (message) => {
    const entry = { message };

    stack.push(entry);
    document.activeElement?.blur();
    paint();

    return entry;
};

export const hideLoader = (entry) => {
    const index = entry ? stack.indexOf(entry) : stack.length - 1;

    if (index >= 0) {
        stack.splice(index, 1);
    }

    paint();
};

/** Bloquea la pantalla con un mensaje mientras dura la tarea. */
export const whileBusy = async (message, task) => {
    const entry = showLoader(message);

    try {
        return await task();
    } finally {
        hideLoader(entry);
    }
};

/** Mensajes ya traducidos que trae la capa: saving, processing, searching. */
export const busyText = (key) => loader()?.dataset[key];

// Salida de la página: si no llega a ocurrir (p. ej. se canceló), se libera sola.
const leaving = (message) => {
    const entry = showLoader(message);

    setTimeout(() => hideLoader(entry), MAX_BUSY_MS);
};

// La capa frena el toque y el ratón; esto frena el teclado.
window.addEventListener('keydown', (event) => {
    if (stack.length) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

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

window.portalLoader = { show: showLoader, hide: hideLoader, while: whileBusy, text: busyText };

// Enlaces a otra pantalla. En window para correr después de quien haya cancelado el clic (modales).
window.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');

    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
        || (link.target && link.target !== '_self') || link.matches('[download], [data-no-loader], [data-bs-toggle], [href^="#"]')
        || !['http:', 'https:'].includes(link.protocol) || (link.hash && link.pathname === location.pathname && link.search === location.search)) {
        return;
    }

    leaving();
});

// Formularios con navegación normal: bloquea el reenvío y muestra el loader.
// Los que otros manejadores ya cancelaron (modales, offline, confirmación) se omiten.
window.addEventListener('submit', (event) => {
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
    const entry = showLoader(form.method === 'get' ? busyText('searching') : busyText('saving'));

    // Se deshabilita después de que el navegador toma los datos (conserva el valor del botón).
    setTimeout(() => {
        const unlock = lockButtons(form, event.submitter);

        setTimeout(() => {
            unlock();
            hideLoader(entry);
            delete form.dataset.busy;
        }, MAX_BUSY_MS);
    }, 0);
});

// Al volver con el botón atrás (bfcache) la página no debe quedar bloqueada.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    stack.length = 0;
    paint();
    document.querySelectorAll('form[data-busy]').forEach((form) => {
        delete form.dataset.busy;
        form.querySelectorAll('[type="submit"]').forEach((button) => { button.disabled = false; });
        form.querySelectorAll('.spinner-border').forEach((element) => element.remove());
    });
});
