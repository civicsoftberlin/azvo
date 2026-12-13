function decodeBase64Url(value) {
    const base64 = value.replace(/-/g, '+').replace(/_/g, '/');
    const paddedBase64 = base64.padEnd(Math.ceil(base64.length / 4) * 4, '=');
    const binary = atob(paddedBase64);

    return Uint8Array.from(binary, character => character.charCodeAt(0));
}

function encodeBase64Url(value) {
    const bytes = new Uint8Array(value);
    let binary = '';

    for (let offset = 0; offset < bytes.length; offset += 0x8000) {
        binary += String.fromCharCode(...bytes.subarray(offset, offset + 0x8000));
    }

    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function prepareOptions(options, action) {
    options.challenge = decodeBase64Url(options.challenge);

    if (action === 'create') {
        options.user.id = decodeBase64Url(options.user.id);
        options.excludeCredentials = (options.excludeCredentials ?? []).map(credential => ({
            ...credential,
            id: decodeBase64Url(credential.id),
        }));
    } else {
        options.allowCredentials = (options.allowCredentials ?? []).map(credential => ({
            ...credential,
            id: decodeBase64Url(credential.id),
        }));
    }

    return options;
}

function serializeCredential(credential) {
    if (typeof credential.toJSON === 'function') {
        return credential.toJSON();
    }

    const response = credential.response;
    const serializedResponse = {
        clientDataJSON: encodeBase64Url(response.clientDataJSON),
    };

    if ('attestationObject' in response) {
        serializedResponse.attestationObject = encodeBase64Url(response.attestationObject);
        serializedResponse.transports = response.getTransports?.() ?? [];
    } else {
        serializedResponse.authenticatorData = encodeBase64Url(response.authenticatorData);
        serializedResponse.signature = encodeBase64Url(response.signature);
        serializedResponse.userHandle = response.userHandle === null ? null : encodeBase64Url(response.userHandle);
    }

    return {
        id: credential.id,
        rawId: encodeBase64Url(credential.rawId),
        type: credential.type,
        authenticatorAttachment: credential.authenticatorAttachment,
        response: serializedResponse,
        clientExtensionResults: credential.getClientExtensionResults(),
    };
}

async function postJson(url, body = {}) {
    return fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    });
}

function setStatus(status, message, isError = false) {
    if (!status) {
        return;
    }

    status.textContent = message;
    status.classList.toggle('text-danger', isError);
    status.classList.toggle('text-success', !isError);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-passkey-action]').forEach(button => {
        const container = button.closest('[data-passkey-container]');
        const status = container?.querySelector('[data-passkey-status]');

        if (!window.PublicKeyCredential || !navigator.credentials) {
            button.disabled = true;
            setStatus(status, 'Dieser Browser unterstützt keine Passkeys.', true);
            return;
        }

        button.addEventListener('click', async () => {
            button.disabled = true;
            setStatus(status, 'Bitte folge den Anweisungen deines Geräts.');

            try {
                const action = button.dataset.passkeyAction;
                const optionsResponse = await postJson(button.dataset.optionsUrl);
                if (!optionsResponse.ok) {
                    throw new Error();
                }

                const options = prepareOptions(await optionsResponse.json(), action);
                const credential = action === 'create'
                    ? await navigator.credentials.create({ publicKey: options })
                    : await navigator.credentials.get({ publicKey: options });

                if (!credential) {
                    throw new Error();
                }

                const resultResponse = await postJson(button.dataset.resultUrl, serializeCredential(credential));
                if (!resultResponse.ok) {
                    throw new Error();
                }

                if (action === 'login') {
                    window.location.assign(button.dataset.successUrl);
                    return;
                }

                window.location.reload();
            } catch (error) {
                const message = error.name === 'NotAllowedError'
                    ? 'Der Vorgang wurde abgebrochen oder es wurde kein Passkey gefunden.'
                    : 'Der Passkey-Vorgang ist fehlgeschlagen. Bitte versuche es erneut.';
                setStatus(status, message, true);
            } finally {
                button.disabled = false;
            }
        });
    });
});