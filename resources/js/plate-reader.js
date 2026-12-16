// Lee la placa o el código de puerta con la cámara y lo compara con los vehículos guardados. Funciona sin señal.
import { createWorker, OEM, PSM } from 'tesseract.js';
import workerPath from 'tesseract.js/dist/worker.min.js?url';
import corePath from 'tesseract.js-core/tesseract-core-simd-lstm.wasm.js?url';

let worker = null;

// Archivos que el teléfono debe guardar para leer sin señal.
export const ocrFiles = (langPath) => [workerPath, corePath, `${langPath}/eng.traineddata.gz`];

const createReader = async (langPath) => {
    const reader = await createWorker('eng', OEM.LSTM_ONLY, {
        workerPath, corePath, langPath,
        // En producción el worker es del mismo origen y así pasa por el service worker.
        workerBlobURL: import.meta.env.DEV,
    });
    await reader.setParameters({ tessedit_char_whitelist: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-', tessedit_pageseg_mode: PSM.SPARSE_TEXT });

    return reader;
};

export const readText = async (image, langPath) => {
    worker ??= createReader(langPath).catch((error) => {
        worker = null;
        throw error;
    });
    const { data } = await (await worker).recognize(image);

    return data.text.trim();
};

// Caracteres que la cámara suele confundir: se comparan como si fueran iguales.
const similar = { O: '0', Q: '0', D: '0', I: '1', L: '1', B: '8', S: '5', Z: '2', G: '6' };
const normalize = (value) => String(value ?? '').toUpperCase().replace(/[^A-Z0-9]/g, '').replace(/[OQDILBSZG]/g, (char) => similar[char]);

// Menor cantidad de cambios para encontrar `key` en alguna parte de `text`.
const distance = (key, text) => {
    let previous = new Array(text.length + 1).fill(0);

    for (let i = 1; i <= key.length; i++) {
        const current = [i];

        for (let j = 1; j <= text.length; j++) {
            current[j] = Math.min(previous[j] + 1, current[j - 1] + 1, previous[j - 1] + (key[i - 1] === text[j - 1] ? 0 : 1));
        }

        previous = current;
    }

    return Math.min(...previous);
};

// Vehículos parecidos a lo leído, el más parecido primero. Nunca se elige uno automáticamente.
export const matchVehicles = (text, vehicles) => {
    const lines = text.split('\n').map(normalize).filter(Boolean);
    const words = text.split(/\s+/).map(normalize);

    return vehicles.map((vehicle) => {
        const scores = [vehicle.plate, vehicle.unit_code].map(normalize).filter(Boolean).map((key) => {
            // Un código corto solo vale si se leyó exacto y completo.
            if (key.length < 4) {
                return words.includes(key) ? 0 : Infinity;
            }

            const changes = Math.min(Infinity, ...lines.map((line) => distance(key, line)));

            return changes <= (key.length < 6 ? 1 : 2) ? changes : Infinity;
        });

        return { vehicle, score: Math.min(Infinity, ...scores) };
    }).filter((match) => match.score !== Infinity).sort((a, b) => a.score - b.score).slice(0, 5).map((match) => match.vehicle);
};
