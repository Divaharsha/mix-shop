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
    list: (page = 1) => get('/wishlist', { page }),
    ids: () => get('/wishlist/ids'),
    toggle: (productId) => post(`/wishlist/${productId}`),
};

export const checkoutApi = {
    /** Availability depends on the cart total and the delivery address (COD is local-area only). */
    options: (addressId) => get('/checkout/options', addressId ? { address_id: addressId } : undefined),
    upi: () => get('/checkout/upi'),
    /** Plain object for COD; FormData for UPI (it carries the payment screenshot). */
    place: (body) => post('/checkout', body),
    verifyRazorpay: (body) => post('/checkout/razorpay/verify', body),
};

export const reviewApi = {
    save: (productId, body) => post(`/products/${productId}/reviews`, body),
    mine: (page = 1) => get('/account/reviews', { page }),
};

class OrderResource extends ApiResource {
    cancel(orderNumber, reason) {
        return post(this.url(orderNumber, 'cancel'), { reason });
    }

    /** Razorpay Checkout options to (re)try paying a pending UPI order. */
    pay(orderNumber) {
        return post(this.url(orderNumber, 'pay'));
    }

    /** UPI screenshot as a Blob (private file, needs the auth header). */
    paymentProof(orderNumber) {
        return http.get(this.url(orderNumber, 'payment-proof'), { responseType: 'blob' }).then((r) => r.data);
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

class AdminOrderResource extends OrderResource {
    updateStatus(orderNumber, status, note) {
        return patch(this.url(orderNumber, 'status'), { status, note });
    }

    /** action: approve | reject | refund */
    reviewPayment(orderNumber, action, note) {
        return post(this.url(orderNumber, 'payment'), { action, note });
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
        uploadUpiQr: (file) => uploadFile('/admin/settings/upi-qr', file),
        removeUpiQr: () => del('/admin/settings/upi-qr'),
    },
};
