/**
 * Opens Razorpay Checkout (UPI) for an order the server already created.
 * `options` come from the API (key id, Razorpay order id, amount, theme...); no secret is ever in the browser.
 *
 * Resolves with { razorpay_order_id, razorpay_payment_id, razorpay_signature } on success,
 * resolves with null when the shopper closes the window, rejects if the script cannot load.
 * The signature is verified on the server (and the webhook confirms it again).
 */
import { checkoutApi } from '@/api/services';

let scriptPromise = null;

function loadScript(src) {
    if (window.Razorpay) return Promise.resolve();
    if (!scriptPromise) {
        scriptPromise = new Promise((resolve, reject) => {
            const el = document.createElement('script');
            el.src = src;
            el.async = true;
            el.onload = () => resolve();
            el.onerror = () => {
                scriptPromise = null;
                el.remove();
                reject(new Error('razorpay-load'));
            };
            document.head.appendChild(el);
        });
    }
    return scriptPromise;
}

export function useRazorpay() {
    async function pay(options) {
        const { checkout_js: src, order_number: _orderNumber, ...checkout } = options;
        await loadScript(src || 'https://checkout.razorpay.com/v1/checkout.js');

        return new Promise((resolve) => {
            let settled = false;
            const done = (value) => {
                if (!settled) {
                    settled = true;
                    resolve(value);
                }
            };
            const rzp = new window.Razorpay({
                ...checkout,
                handler: (response) => done(response),
                modal: { ...(checkout.modal || {}), confirm_close: true, ondismiss: () => done(null) },
            });
            // A failed attempt keeps the window open so the shopper can retry; we only log it.
            rzp.on('payment.failed', (r) => console.warn('Razorpay payment failed', r?.error?.description));
            rzp.open();
        });
    }

    /**
     * Pay for an order and confirm it on the server.
     * @returns {Promise<{status: 'paid', order: object} | {status: 'dismissed'}>}
     */
    async function payOrder(orderNumber, options) {
        const result = await pay(options);
        if (!result) return { status: 'dismissed' };
        const res = await checkoutApi.verifyRazorpay({ order_number: orderNumber, ...result });
        return { status: 'paid', order: res.order };
    }

    return { pay, payOrder };
}
