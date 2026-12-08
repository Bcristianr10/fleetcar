// Notificaciones push del navegador (en iPhone requiere la app instalada en la pantalla de inicio).
const $ = window.jQuery;
const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

const toBytes = (value) => Uint8Array.from(atob(value.replace(/-/g, '+').replace(/_/g, '/')), (char) => char.charCodeAt(0));
const current = async () => (await navigator.serviceWorker.ready).pushManager.getSubscription();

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

        try {
            if (await Notification.requestPermission() !== 'granted') {
                error.text(data.denied).removeClass('d-none');

                return;
            }

            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toBytes(data.key) });
            await send(data, 'POST', subscription.toJSON());
            localStorage.setItem('push-user', data.user);
        } catch {
            error.text(data.failed).removeClass('d-none');
        }

        paint();
    })
    .on('click', '[data-push-disable]', async function () {
        const data = $(this).closest('[data-push]')[0].dataset;
        const subscription = await current();

        if (subscription) {
            await send(data, 'DELETE', { endpoint: subscription.endpoint }).catch(() => {});
            await subscription.unsubscribe();
        }

        localStorage.removeItem('push-user');
        paint();
    })
    .on('shown.bs.modal', paint);

paint();

// Al cerrar sesión el servidor olvida el dispositivo; si vuelve el mismo usuario se registra de nuevo.
const sync = $('[data-push-sync]')[0]?.dataset;

if (supported && sync && localStorage.getItem('push-user') === sync.user && Notification.permission === 'granted') {
    current().then((subscription) => subscription && send(sync, 'POST', subscription.toJSON())).catch(() => {});
}
