import axios from 'axios';

/**
 * Single axios instance for the Laravel API. Adds the auth token and the
 * active language (so server validation messages come back in Tamil/English).
 */
const TOKEN_KEY = 'mathi_token';

export const tokenStorage = {
    get: () => localStorage.getItem(TOKEN_KEY),
    set: (token) => localStorage.setItem(TOKEN_KEY, token),
    clear: () => localStorage.removeItem(TOKEN_KEY),
};

const http = axios.create({
    baseURL: `${window.APP?.baseUrl ?? ''}/api`,
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

http.interceptors.request.use((config) => {
    const token = tokenStorage.get();
    if (token) config.headers.Authorization = `Bearer ${token}`;
    config.headers['X-Locale'] = document.documentElement.lang || 'en';
    return config;
});

let onUnauthorized = () => {};
export const setUnauthorizedHandler = (fn) => { onUnauthorized = fn; };

http.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401 && tokenStorage.get()) {
            tokenStorage.clear();
            onUnauthorized();
        }
        return Promise.reject(error);
    },
);

/** Pull a readable message out of any API error. */
export function errorMessage(error, fallback = 'Something went wrong. Please try again.') {
    const data = error?.response?.data;
    if (data?.errors) {
        const first = Object.values(data.errors)[0];
        return Array.isArray(first) ? first[0] : first;
    }
    return data?.message || (error?.request && !error?.response ? 'Network error. Check your connection.' : fallback);
}

export default http;
