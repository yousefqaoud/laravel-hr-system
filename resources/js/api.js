// Tiny API client: attaches the Sanctum token stored in localStorage.
const API = '/api';

export function getToken() {
    return localStorage.getItem('hr_token');
}

export function setToken(token) {
    if (token) localStorage.setItem('hr_token', token);
    else localStorage.removeItem('hr_token');
}

export async function api(path, options = {}) {
    const response = await fetch(`${API}${path}`, {
        ...options,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            ...(getToken() ? { Authorization: `Bearer ${getToken()}` } : {}),
            ...(options.headers || {}),
        },
        body: options.body ? JSON.stringify(options.body) : undefined,
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const message = data.message
            || (data.errors ? Object.values(data.errors).flat().join(' ') : `Request failed (${response.status})`);
        throw new Error(message);
    }
    return data;
}
