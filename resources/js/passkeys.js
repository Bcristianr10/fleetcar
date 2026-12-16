// Llaves de acceso (Face ID, huella, Windows Hello) con la API WebAuthn del navegador.
const $ = window.jQuery;

const toBytes = (value) => Uint8Array.from(atob(value.replace(/-/g, '+').replace(/_/g, '/')), (char) => char.charCodeAt(0));
const toText = (buffer) => btoa(String.fromCharCode(...new Uint8Array(buffer))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const withBytes = (credentials) => (credentials ?? []).map((credential) => ({ ...credential, id: toBytes(credential.id) }));

const serialize = (credential) => ({
    id: credential.id,
    rawId: toText(credential.rawId),
    type: credential.type,
    clientExtensionResults: credential.getClientExtensionResults(),
    response: Object.fromEntries(['clientDataJSON', 'attestationObject', 'authenticatorData', 'signature', 'userHandle']
        .filter((key) => credential.response[key])
        .map((key) => [key, toText(credential.response[key])])
        .concat(credential.response.getTransports ? [['transports', credential.response.getTransports()]] : [])),
});

const send = async (url, { method = 'GET', body, token } = {}) => {
    const response = await fetch(url, {
        method,
        body: body && JSON.stringify(body),
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(token && { 'X-CSRF-TOKEN': token }) },
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.message);
    }

    return data;
};

// Cancelar el diálogo del sistema no es un error que mostrar.
const run = async (button, action) => {
    const box = $(button).closest('[data-passkey]');
    const error = box.find('[data-passkey-error]').addClass('d-none');
    button.disabled = true;

    try {
        await window.portalLoader.while(window.portalLoader.text('processing'), () => action(box[0].dataset));
    } catch (exception) {
        if (!['NotAllowedError', 'AbortError'].includes(exception.name)) {
            error.text(exception.name === 'InvalidStateError' ? box[0].dataset.exists : exception.message || box[0].dataset.failed).removeClass('d-none');
        }
    } finally {
        button.disabled = false;
    }
};

$(document)
    .on('click', '[data-passkey-login]', function () {
        run(this, async (data) => {
            const { options } = await send(data.options);
            const credential = await navigator.credentials.get({
                publicKey: { ...options, challenge: toBytes(options.challenge), allowCredentials: withBytes(options.allowCredentials) },
            });
            const { redirect } = await send(data.url, { method: 'POST', token: data.token, body: { credential: serialize(credential), remember: true } });
            window.location.assign(redirect);
        });
    })
    .on('click', '[data-passkey-register]', function () {
        run(this, async (data) => {
            const { options } = await send(data.options);
            const credential = await navigator.credentials.create({
                publicKey: {
                    ...options,
                    challenge: toBytes(options.challenge),
                    user: { ...options.user, id: toBytes(options.user.id) },
                    excludeCredentials: withBytes(options.excludeCredentials),
                },
            });
            const name = $(this).closest('[data-passkey]').find('[data-passkey-name]').val().trim() || data.defaultName;
            await send(data.url, { method: 'POST', token: data.token, body: { name, credential: serialize(credential) } });
            window.location.reload();
        });
    })
    .on('click', '[data-passkey-delete]', function () {
        run(this, async (data) => {
            await send(this.dataset.passkeyDelete, { method: 'DELETE', token: data.token });
            window.location.reload();
        });
    });

// Solo se ofrece donde el navegador lo permite (requiere HTTPS o localhost).
if (window.PublicKeyCredential) {
    $('[data-passkey-login]').closest('[data-passkey]').removeClass('d-none');
}
