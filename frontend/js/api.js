/* MySort API yardımcıları */
const API_BASE = '/MySort/backend/';
const COVER_BASE = '/MySort/frontend/img/cover.php';

const API = {
    async request(path, options = {}) {
        const opts = { method: 'GET', ...options, headers: { ...(options.headers || {}) } };
        if (opts.body && !(opts.body instanceof FormData)) {
            opts.headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
            const params = new URLSearchParams();
            for (const [k, v] of Object.entries(opts.body)) {
                if (v !== undefined && v !== null) params.set(k, v);
            }
            opts.body = params.toString();
        }
        const res = await fetch(API_BASE + path, opts);
        let data = {};
        try {
            data = await res.json();
        } catch (e) {
            data = {};
        }
        if (!res.ok) {
            const err = new Error(data.error || 'Bir hata oluştu.');
            err.status = res.status;
            throw err;
        }
        return data;
    },
    get(path) {
        return this.request(path, { method: 'GET' });
    },
    post(path, body = {}) {
        return this.request(path, { method: 'POST', body });
    },
};

function qs(params) {
    const parts = [];
    for (const [k, v] of Object.entries(params || {})) {
        if (v !== undefined && v !== null && v !== '') {
            parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
        }
    }
    return parts.length ? '?' + parts.join('&') : '';
}

function withQuery(base, params) {
    const s = qs(params);
    if (!s) return base;
    return base + (base.includes('?') ? '&' + s.slice(1) : s);
}