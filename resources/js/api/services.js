import http from './http';
import ApiResource from './ApiResource';

const get = async (url, params) => (await http.get(url, { params })).data;
const post = async (url, body) => (await http.post(url, body)).data;
const put = async (url, body) => (await http.put(url, body)).data;
const patch = async (url, body) => (await http.patch(url, body)).data;
const del = async (url) => (await http.delete(url)).data;

export const authApi = {
    login: (body) => post('/auth/login', body),
    register: (body) => post('/auth/register', body),
    me: () => get('/auth/me'),
    logout: () => post('/auth/logout'),
};

export const catalogApi = {
    settings: () => get('/settings'),
    home: () => get('/home'),
    categories: () => get('/categories'),
    products: (params) => get('/products', params),
    product: (slug) => get(`/products/${slug}`),
    reviews: (slug, page = 1) => get(`/products/${slug}/reviews`, { page }),
};

export const cartApi = {
    get: () => get('/cart'),
    add: (variantId, quantity) => post('/cart', { variant_id: variantId, quantity }),
    update: (variantId, quantity) => put('/cart', { variant_id: variantId, quantity }),
    remove: (variantId) => del(`/cart/${variantId}`),
    merge: (items) => post('/cart/merge', { items }),
};

export const wishlistApi = {
    list: () => get('/wishlist'),
    ids: () => get('/wishlist/ids'),
    toggle: (productId) => post(`/wishlist/${productId}`),
};

export const checkoutApi = {
    options: () => get('/checkout/options'),
    place: (body) => post('/checkout', body),
};

export const reviewApi = {
    save: (productId, body) => post(`/products/${productId}/reviews`, body),
    mine: () => get('/account/reviews'),
};

class OrderResource extends ApiResource {
    cancel(orderNumber, reason) {
        return post(this.url(orderNumber, 'cancel'), { reason });
    }
}

export const accountApi = {
    dashboard: () => get('/account/dashboard'),
    updateProfile: (body) => put('/account/profile', body),
    updatePassword: (body) => put('/account/password', body),
    addresses: new ApiResource('/account/addresses'),
    orders: new OrderResource('/account/orders'),
};

/* ---------- Admin ---------- */

class AdminProductResource extends ApiResource {
    uploadImage(id, file) {
        const form = new FormData();
        form.append('image', file);
        return http.post(this.url(id, 'image'), form).then((r) => r.data);
    }

    /** QR code of the product's permanent /q/{token} link, as a Blob ('svg' | 'png'). */
    qr(id, format = 'svg') {
        return http.get(this.url(id, 'qr'), { params: { format }, responseType: 'blob' }).then((r) => r.data);
    }
}

const uploadFile = (url, file) => {
    const form = new FormData();
    form.append('image', file);
    return http.post(url, form).then((r) => r.data);
};

class AdminOrderResource extends ApiResource {
    updateStatus(orderNumber, status, note) {
        return patch(this.url(orderNumber, 'status'), { status, note });
    }
}

class ToggleResource extends ApiResource {
    toggle(id) {
        return patch(this.url(id, 'toggle'));
    }
}

export const adminApi = {
    dashboard: () => get('/admin/dashboard'),
    products: new AdminProductResource('/admin/products'),
    categories: new ApiResource('/admin/categories'),
    orders: new AdminOrderResource('/admin/orders'),
    customers: new ToggleResource('/admin/customers'),
    reviews: new ToggleResource('/admin/reviews'),
    settings: {
        get: () => get('/admin/settings'),
        update: (body) => put('/admin/settings', body),
        uploadHeroImage: (file) => uploadFile('/admin/settings/hero-image', file),
        removeHeroImage: () => del('/admin/settings/hero-image'),
    },
};
