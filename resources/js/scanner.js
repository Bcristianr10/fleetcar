import { Html5Qrcode } from 'html5-qrcode';

let active = null;

export const stopScanner = async () => {
    if (!active) {
        return;
    }

    const { reader, element } = active;
    active = null;
    await reader.stop().catch(() => {});
    element.remove();
};

// Cámara dentro de `container`; llama a onCode con el primer código leído.
export const startScanner = async (container, errorMessage, onCode) => {
    if (active) {
        await stopScanner();

        return;
    }

    const element = document.createElement('div');
    element.id = 'scanner-reader';
    element.className = 'w-100 rounded-3 overflow-hidden mb-2';
    container.append(element);
    const reader = new Html5Qrcode(element.id);
    active = { reader, element };

    const config = { fps: 10, qrbox: { width: 220, height: 220 } };
    const onRead = async (code) => {
        await stopScanner();
        onCode(code.trim());
    };

    try {
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            throw new Error('InsecureContext');
        }

        // Primero la cámara trasera; si no existe (computador) se usa cualquier cámara disponible.
        await reader.start({ facingMode: 'environment' }, config, onRead).catch(async (error) => {
            if (reason(error) === 'denied') {
                throw error;
            }

            const [camera] = await Html5Qrcode.getCameras();

            if (!camera) {
                throw error;
            }

            await reader.start(camera.id, config, onRead);
        });
    } catch (error) {
        console.error('Camera error:', error);
        active = null;
        element.className = 'alert alert-warning';
        element.textContent = cameraMessage(error, errorMessage);
        setTimeout(() => element.remove(), 9000);
    }
};

// Texto base más el motivo más probable del fallo de la cámara.
export const cameraMessage = (error, base) => [base, document.getElementById('camera-messages')?.dataset[reason(error)]].filter(Boolean).join(' ');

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

// Códigos propios: FC-V-12 (vehículo), FC-B-3 (lote), FC-I-7 (artículo).
export const parseCode = (code) => {
    const match = /^FC-([VBI])-(\d+)$/i.exec(code);

    return match ? { type: match[1].toUpperCase(), id: Number(match[2]) } : null;
};
