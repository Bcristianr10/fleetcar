import { Html5Qrcode } from 'html5-qrcode';
import { cameraMessage, reason } from './camera';

let active = null;

export const stopScanner = async () => {
    if (!active) {
        return;
    }

    const { reader, element, button } = active;
    active = null;
    button?.remove();
    await reader.stop().catch(() => {});
    element.remove();
};

// Zona de la imagen donde se busca el texto (la misma que marca el recuadro).
const TEXT_AREA = { width: 0.9, height: 0.5 };

const textFrame = (video) => {
    const width = video.videoWidth * TEXT_AREA.width;
    const height = video.videoHeight * TEXT_AREA.height;
    const scale = Math.max(1, 1200 / width);
    const canvas = Object.assign(document.createElement('canvas'), { width: width * scale, height: height * scale });
    const context = canvas.getContext('2d');
    context.filter = 'grayscale(1) contrast(1.4)';
    context.drawImage(video, (video.videoWidth - width) / 2, (video.videoHeight - height) / 2, width, height, 0, 0, canvas.width, canvas.height);

    return canvas;
};

// Cámara dentro de `container`; llama a onCode con el primer código leído.
// Con `text` ({ label, onImage }) añade un botón para leer letras y números.
export const startScanner = async (container, errorMessage, onCode, text = null) => {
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

    const config = { fps: 10, qrbox: text ? (width, height) => ({ width: Math.floor(width * TEXT_AREA.width), height: Math.floor(height * TEXT_AREA.height) }) : { width: 220, height: 220 } };    const onRead = async (code) => {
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

        if (text && active?.element === element) {
            const button = Object.assign(document.createElement('button'), { type: 'button', className: 'btn btn-primary portal-icon-btn w-100 mb-2' });
            button.innerHTML = '<i class="fa-solid fa-font me-1"></i>';
            button.append(text.label);
            button.addEventListener('click', async () => {
                const video = element.querySelector('video');

                if (!video?.videoWidth) {
                    return;
                }

                const frame = textFrame(video);
                await stopScanner();
                text.onImage(frame);
            });
            container.append(button);
            active.button = button;
        }
    } catch (error) {
        console.error('Camera error:', error);
        active = null;
        element.className = 'alert alert-warning';
        element.textContent = cameraMessage(error, errorMessage);
        setTimeout(() => element.remove(), 9000);
    }
};

// Códigos propios: FC-V-12 (vehículo), FC-B-3 (lote), FC-I-7 (artículo).
export const parseCode = (code) => {
    const match = /^FC-([VBI])-(\d+)$/i.exec(code);

    return match ? { type: match[1].toUpperCase(), id: Number(match[2]) } : null;
};
