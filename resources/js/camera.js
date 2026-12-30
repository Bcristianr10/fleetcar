// Cámara reutilizable: mensajes de error y campo de fotos (cámara en vivo, archivos y miniaturas).
import jQuery from 'jquery';

const messages = () => document.getElementById('camera-messages')?.dataset ?? {};

// Motivo más probable del fallo, para decirle al usuario qué hacer.
export const reason = (error) => {
    const text = `${error?.name ?? ''} ${error?.message ?? error}`;

    if (!window.isSecureContext || /InsecureContext/.test(text)) {
        return 'insecure';
    }

    if (/NotAllowed|PermissionDenied|Permission/i.test(text)) {
        return 'denied';
    }

    if (/NotReadable|TrackStart|in use/i.test(text)) {
        return 'busy';
    }

    return /NotFound|Overconstrained|no camera|Requested device not found/i.test(text) ? 'notFound' : 'unknown';
};

// Texto base más el motivo del fallo de la cámara.
export const cameraMessage = (error, base = messages().failed) => [base, messages()[reason(error)]].filter(Boolean).join(' ');

/*
 * Campo de fotos (<x-photo-field>): el input name="..." del componente siempre contiene los
 * archivos elegidos, así que los formularios lo leen igual que un input de archivo normal.
 */
const state = new WeakMap();
const stateOf = (root) => state.get(root) ?? state.set(root, { items: [], stream: null }).get(root);
const isMultiple = (root) => root.hasAttribute('data-multiple');

const render = (root) => {
    const { items } = stateOf(root);
    const transfer = new DataTransfer();
    const store = root.querySelector('[data-photo-store]');

    items.forEach(({ file }) => transfer.items.add(file));
    store.files = transfer.files;
    store.dispatchEvent(new Event('change', { bubbles: true }));

    jQuery(root).find('[data-photo-staged]').empty().append(items.map((item, index) => jQuery('<div>').addClass(isMultiple(root) ? 'col-4' : 'col-6 col-sm-4').append(
        jQuery('<img class="img-fluid rounded-3 border">').attr({ src: item.url, alt: item.file.name }),
        jQuery('<button type="button" class="btn btn-outline-danger portal-icon-btn w-100 mt-1">').attr({ 'data-photo-remove': index, 'aria-label': messages().discard, title: messages().discard }).append('<i class="fa-solid fa-xmark"></i>'),
    )));
};

const clear = (root) => {
    const current = stateOf(root);

    current.items.forEach((item) => URL.revokeObjectURL(item.url));
    current.items = [];
    render(root);
};

// Las fotos de celular pesan varios MB y el servidor limita cada archivo: se reducen a 1600 px y JPEG antes de adjuntarlas.
const maxSide = 1600;
const shrink = async (file) => {
    if (!file.type.startsWith('image/') || file.size < 700 * 1024) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
        const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(bitmap.width * scale), height: Math.round(bitmap.height * scale) });

        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8));

        return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
    } catch {
        return file;
    }
};

const add = async (root, files) => {
    const current = stateOf(root);
    const incoming = (await Promise.all([...files].map(shrink))).map((file) => ({ file, url: URL.createObjectURL(file) }));

    if (!isMultiple(root)) {
        current.items.forEach((item) => URL.revokeObjectURL(item.url));
        current.items = incoming.slice(0, 1);
    } else {
        current.items.push(...incoming);
    }

    render(root);
};

const stopCamera = (root) => {
    const current = stateOf(root);

    current.stream?.getTracks().forEach((track) => track.stop());
    current.stream = null;
    root.querySelector('[data-camera-video]').srcObject = null;
    jQuery(root).find('[data-camera-box]').addClass('d-none');
};

const showError = (root, text) => {
    const form = root.closest('form');
    const target = jQuery(form).find('[data-form-error]').first();

    if (target.length) {
        target.text(text).removeClass('d-none');
    } else {
        jQuery(root).find('[data-photo-error]').text(text).removeClass('d-none');
    }
};

const startCamera = async (root) => {
    const native = root.querySelector('[data-photo-native="camera"]');

    // Sin conexión segura el navegador no deja abrir la cámara en vivo: se usa la del teléfono.
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        native.click();

        return;
    }

    try {
        stopCamera(root);
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 } }, audio: false });
        const video = root.querySelector('[data-camera-video]');

        stateOf(root).stream = stream;
        video.srcObject = stream;
        await video.play();
        jQuery(root).find('[data-camera-box]').removeClass('d-none');
        jQuery(root).find('[data-photo-error]').addClass('d-none');
    } catch (error) {
        console.error('Camera error:', error);
        stopCamera(root);

        // Sin cámara disponible se ofrece elegir un archivo; en los demás casos se explica qué pasó.
        if (reason(error) === 'notFound') {
            native.click();

            return;
        }

        showError(root, cameraMessage(error));
    }
};

const capture = (root) => {
    const video = root.querySelector('[data-camera-video]');

    if (!video.videoWidth) {
        return;
    }

    const canvas = Object.assign(document.createElement('canvas'), { width: video.videoWidth, height: video.videoHeight });
    canvas.getContext('2d').drawImage(video, 0, 0);
    canvas.toBlob((blob) => {
        add(root, [new File([blob], `photo-${Date.now()}.jpg`, { type: 'image/jpeg' })]);

        // Con una sola foto se cierra la cámara; con varias queda abierta.
        if (!isMultiple(root)) {
            stopCamera(root);
        }
    }, 'image/jpeg', 0.9);
};

// Vacía los campos de fotos de un contenedor (por ejemplo, después de guardar sin cerrar el modal).
export const resetPhotoFields = (container) => jQuery(container).find('[data-photo-field]').each((index, root) => {
    stopCamera(root);
    clear(root);
});

const rootOf = (element) => element.closest('[data-photo-field]');

jQuery(document)
    .on('click', '[data-photo-pick]', function () {
        const root = rootOf(this);

        if (this.dataset.photoPick === 'camera') {
            startCamera(root);

            return;
        }

        root.querySelector('[data-photo-native="files"]').click();
    })
    .on('change', '[data-photo-native]', function () {
        add(rootOf(this), this.files);
        this.value = '';
    })
    .on('click', '[data-camera-shot]', function () {
        capture(rootOf(this));
    })
    .on('click', '[data-camera-close]', function () {
        stopCamera(rootOf(this));
    })
    .on('click', '[data-photo-remove]', function () {
        const root = rootOf(this);
        const current = stateOf(root);

        URL.revokeObjectURL(current.items[this.dataset.photoRemove].url);
        current.items.splice(Number(this.dataset.photoRemove), 1);
        render(root);
    })
    // La cámara no se deja encendida al cerrar el modal.
    .on('hidden.bs.modal', '.modal', function () {
        jQuery(this).find('[data-photo-field]').each((index, root) => stopCamera(root));
    })
    // Al reiniciar el formulario se vacían también las fotos elegidas.
    .on('reset', 'form', function () {
        setTimeout(() => resetPhotoFields(this), 0);
    });
