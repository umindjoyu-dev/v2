// public/assets/js/core/api.js

export class SecureAPI {
    static async request(endpoint, method = 'GET', body = null) {
        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const headers = {};

        if (!(body instanceof FormData) && body !== null) {
            headers['Content-Type'] = 'application/json; charset=utf-8';
            body = JSON.stringify(body);
        }

        if (csrfTokenMeta && csrfTokenMeta.content) {
            headers['X-CSRF-TOKEN'] = csrfTokenMeta.content;
        }

        try {
            const response = await fetch(endpoint, { method, headers, body, credentials: 'same-origin' });
            if (response.status === 401) {
                window.location.href = 'login.php';
                return null;
            }
            if (!response.ok) {
                const errPayload = await response.json().catch(() => null);
                console.error(`[API ERROR ${response.status}]:`, errPayload?.message ?? response.statusText);
                return errPayload ?? { status: 'error', message: `خطأ خادم: ${response.status}` };
            }
            const payload = await response.json();
            if (payload && payload.status === 'success') return payload.data;
            return payload;
        } catch (error) {
            console.error('[SecureAPI] Request error:', error);
            return { status: 'error', message: 'فشل الاتصال بالخادم.' };
        }
    }
}
