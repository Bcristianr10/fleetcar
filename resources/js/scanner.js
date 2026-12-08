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

    try {
        await reader.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 220, height: 220 } }, async (code) => {
            await stopScanner();
            onCode(code.trim());
        });
    } catch {
        active = null;
        element.className = 'alert alert-warning';
        element.textContent = errorMessage;
        setTimeout(() => element.remove(), 6000);
    }
};

// Códigos propios: FC-V-12 (vehículo), FC-B-3 (lote), FC-I-7 (artículo).
export const parseCode = (code) => {
    const match = /^FC-([VBI])-(\d+)$/i.exec(code);

    return match ? { type: match[1].toUpperCase(), id: Number(match[2]) } : null;
};
