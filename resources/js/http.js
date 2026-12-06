const DEFAULT_TIMEOUT_MS = 15000;

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function getLoginUrl() {
    return document.querySelector('meta[name="login-url"]')?.getAttribute('content') || '/shopkeeper/login';
}

function handleSessionExpired(message) {
    if (window.Alpine && window.Alpine.store('sessionModal')) {
        window.Alpine.store('sessionModal').open(message || 'Your session expired. Please sign in again.', getLoginUrl());
    } else {
        window.location.href = getLoginUrl();
    }
}

function normalizeError(status, payload, fallbackMessage) {
    const errors = payload && typeof payload.errors === 'object' && !Array.isArray(payload.errors)
        ? payload.errors
        : {};

    let message = payload?.message || fallbackMessage || 'Something went wrong. Please try again.';
    if (status === 401 || status === 419) {
        message = payload?.message || 'Your session expired. Please sign in again.';
    } else if (status === 429) {
        message = payload?.message || 'Too many requests. Please wait a moment and try again.';
    } else if (status >= 500) {
        message = payload?.message || 'Something went wrong. Please try again.';
    }

    return {
        ok: false,
        aborted: false,
        status,
        success: false,
        message,
        data: null,
        errors,
        reference: payload?.reference || null,
    };
}

async function request(method, url, body = null, options = {}) {
    const timeoutMs = options.timeout ?? DEFAULT_TIMEOUT_MS;
    const controller = new AbortController();
    const externalSignal = options.signal;

    const onExternalAbort = () => controller.abort();
    if (externalSignal) {
        if (externalSignal.aborted) {
            return { ok: false, aborted: true, status: 0, success: false, message: '', data: null, errors: {} };
        }
        externalSignal.addEventListener('abort', onExternalAbort, { once: true });
    }

    const timer = setTimeout(() => controller.abort(), timeoutMs);

    const headers = {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
        ...(options.headers || {}),
    };

    const fetchOptions = {
        method: method.toUpperCase(),
        headers,
        credentials: 'same-origin',
        signal: controller.signal,
    };

    if (body !== null && method.toUpperCase() !== 'GET') {
        if (body instanceof FormData) {
            fetchOptions.body = body;
        } else {
            headers['Content-Type'] = 'application/json';
            fetchOptions.body = JSON.stringify(body);
        }
    }

    try {
        const res = await fetch(url, fetchOptions);
        clearTimeout(timer);
        if (externalSignal) externalSignal.removeEventListener('abort', onExternalAbort);

        let payload = null;
        const contentType = res.headers.get('content-type') || '';
        if (contentType.includes('application/json')) {
            payload = await res.json().catch(() => null);
        }

        if (res.status === 401 || res.status === 419) {
            const err = normalizeError(res.status, payload);
            handleSessionExpired(err.message);
            return err;
        }

        if (!res.ok) {
            return normalizeError(res.status, payload);
        }

        return {
            ok: true,
            aborted: false,
            status: res.status,
            success: payload?.success ?? true,
            message: payload?.message || '',
            data: payload?.data ?? payload,
            errors: {},
            reference: null,
        };
    } catch (err) {
        clearTimeout(timer);
        if (externalSignal) externalSignal.removeEventListener('abort', onExternalAbort);

        if (err?.name === 'AbortError') {
            if (externalSignal?.aborted) {
                return { ok: false, aborted: true, status: 0, success: false, message: '', data: null, errors: {} };
            }
            return normalizeError(408, null, 'The request timed out. Please try again.');
        }

        return normalizeError(0, null, 'Network error. Check your connection and try again.');
    }
}

function upload(url, formData, { onProgress = null, method = 'POST' } = {}) {
    return new Promise((resolve) => {
        const xhr = new XMLHttpRequest();
        xhr.open(method.toUpperCase(), url, true);
        xhr.timeout = 60000;
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('X-CSRF-TOKEN', getCsrfToken());

        if (onProgress && xhr.upload) {
            xhr.upload.addEventListener('progress', (event) => {
                if (event.lengthComputable) {
                    onProgress(Math.round((event.loaded / event.total) * 100));
                }
            });
        }

        xhr.onload = () => {
            let payload = null;
            try {
                payload = JSON.parse(xhr.responseText || 'null');
            } catch (_) {}

            if (xhr.status === 401 || xhr.status === 419) {
                const err = normalizeError(xhr.status, payload);
                handleSessionExpired(err.message);
                resolve(err);
                return;
            }

            if (xhr.status >= 200 && xhr.status < 300) {
                resolve({
                    ok: true,
                    aborted: false,
                    status: xhr.status,
                    success: payload?.success ?? true,
                    message: payload?.message || '',
                    data: payload?.data ?? payload,
                    errors: {},
                    reference: null,
                });
            } else {
                resolve(normalizeError(xhr.status, payload));
            }
        };

        xhr.onerror = () => resolve(normalizeError(0, null, 'Upload failed. Check your connection and try again.'));
        xhr.ontimeout = () => resolve(normalizeError(408, null, 'Upload timed out. Please try again.'));
        xhr.send(formData);
    });
}

export const http = {
    get: (url, options = {}) => request('GET', url, null, options),
    post: (url, body = {}, options = {}) => request('POST', url, body, options),
    put: (url, body = {}, options = {}) => request('PUT', url, body, options),
    patch: (url, body = {}, options = {}) => request('PATCH', url, body, options),
    delete: (url, body = null, options = {}) => request('DELETE', url, body, options),
    upload,
};

export default http;
