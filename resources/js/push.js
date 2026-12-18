// Notificaciones push del navegador (en iPhone requiere la app instalada en la pantalla de inicio).
import { storage } from './storage';
const $ = window.jQuery;
const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

const toBytes = (value) => Uint8Array.from(atob(value.replace(/-/g, '+').replace(/_/g, '/')), (char) => char.charCodeAt(0));
const current = async () => (await navigator.serviceWorker.ready).pushManager.getSubscription();

// Algunos teléfonos dejan estos pasos esperando sin responder ni fallar.
const within = (promise, milliseconds = 20000) => Promise.race([
    promise,
    new Promise((resolve, reject) => setTimeout(() => reject(new DOMException('', 'TimeoutError')), milliseconds)),
]);

const send = async (data, method, body) => {
    const response = await fetch(data.url, {
        method,
        body: JSON.stringify(body),
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': data.token },
    });

    if (!response.ok) {
        throw new Error();
    }
};

const paint = async () => {
    const box = $('[data-push]');

    if (!box.length || !supported) {
        box.find('[data-push-unsupported]').removeClass('d-none');

        return;
    }

    const enabled = Notification.permission === 'granted' && Boolean(await current());
    box.find('[data-push-enable]').toggleClass('d-none', enabled);
    box.find('[data-push-disable]').toggleClass('d-none', !enabled);
};

$(document)
    .on('click', '[data-push-enable]', async function () {
        const data = $(this).closest('[data-push]')[0].dataset;
        const error = $(this).closest('[data-push]').find('[data-push-error]').addClass('d-none');

        const button = $(this).prop('disabled', true).prepend('<span class="spinner-border spinner-border-sm me-2" data-push-busy></span>');
        let step = 'permission';
        const overlay = window.portalLoader.show(window.portalLoader.text('processing'));

        try {
            if (await within(Notification.requestPermission()) !== 'granted') {
                error.text(data.denied).removeClass('d-none');

                return;
            }

            step = 'service worker';
            await within(navigator.serviceWorker.register('/sw.js'));
            const registration = await within(navigator.serviceWorker.ready);
            step = 'subscribe';
            const subscription = await within(registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toBytes(data.key) }));
            step = 'server';
            await within(send(data, 'POST', subscription.toJSON()));
            storage.set('push-user', data.user);
        } catch (exception) {
            // El paso y el error permiten saber qué falló sin conectar el teléfono a un computador.
            const unanswered = step === 'permission' && exception.name === 'TimeoutError';
            error.text(unanswered ? data.unanswered : `${data.failed} (${step}: ${exception.name} ${exception.message})`).removeClass('d-none');
        } finally {
            window.portalLoader.hide(overlay);
            button.prop('disabled', false).find('[data-push-busy]').remove();
        }

        paint();
    })
    .on('click', '[data-push-disable]', async function () {
        const data = $(this).closest('[data-push]')[0].dataset;
        await window.portalLoader.while(window.portalLoader.text('processing'), async () => {
            const subscription = await current();

            if (subscription) {
                await send(data, 'DELETE', { endpoint: subscription.endpoint }).catch(() => {});
                await subscription.unsubscribe();
            }
        });

        storage.remove('push-user');
        paint();
    })
    .on('shown.bs.modal', paint);

paint();

// Al cerrar sesión el servidor olvida el dispositivo; si vuelve el mismo usuario se registra de nuevo.
const sync = $('[data-push-sync]')[0]?.dataset;

if (supported && sync && storage.get('push-user') === sync.user && Notification.permission === 'granted') {
    current().then((subscription) => subscription && send(sync, 'POST', subscription.toJSON())).catch(() => {});
}
