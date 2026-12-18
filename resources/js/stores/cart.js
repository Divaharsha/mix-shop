import { defineStore } from 'pinia';
import { cartApi } from '@/api/services';
import { useAuth } from './auth';
import { useSettings } from './settings';
import i18n from '@/i18n';

const GUEST_KEY = 'mathi_guest_cart';
const MAX_QTY = 20;

/**
 * One cart API for the whole app. Signed-in users use the server cart;
 * guests use localStorage (same item shape), merged into the server on login.
 */
export const useCart = defineStore('cart', {
    state: () => ({
        items: [],
        serverTotals: null,
        hasIssues: false,
        loading: false,
    }),

    getters: {
        isGuest: () => !useAuth().isLoggedIn,
        count: (state) => state.items.reduce((sum, i) => sum + i.quantity, 0),
        totals(state) {
            if (!this.isGuest && state.serverTotals) return state.serverTotals;
            const settings = useSettings();
            const subtotal = state.items.reduce((s, i) => s + i.variant.price * i.quantity, 0);
            const shipping = settings.shippingFor(subtotal, this.count);
            return {
                subtotal,
                shipping_fee: shipping,
                total: subtotal + (shipping ?? 0),
                item_count: this.count,
                free_shipping_threshold: settings.shipping_fees_enabled ? settings.free_shipping_threshold : 0,
                amount_to_free_shipping: settings.shipping_fees_enabled ? Math.max(0, settings.free_shipping_threshold - subtotal) : 0,
            };
        },
        quantityOf: (state) => (variantId) => state.items.find((i) => i.variant_id === variantId)?.quantity ?? 0,
    },

    actions: {
        async load() {
            if (this.isGuest) {
                this.items = JSON.parse(localStorage.getItem(GUEST_KEY) || '[]');
                return;
            }
            this.loading = true;
            try {
                this.apply(await cartApi.get());
            } finally {
                this.loading = false;
            }
        },

        apply(payload) {
            this.items = payload.items;
            this.serverTotals = payload.totals;
            this.hasIssues = payload.has_issues;
        },

        /** @returns {Promise<string|null>} server message */
        async add(product, variant, quantity = 1) {
            if (this.isGuest) {
                const existing = this.items.find((i) => i.variant_id === variant.id);
                const newQty = (existing?.quantity ?? 0) + quantity;
                this.assertGuestQty(variant, newQty);
                if (existing) existing.quantity = newQty;
                else this.items.push(this.guestLine(product, variant, quantity));
                this.persistGuest();
                return null;
            }
            const res = await cartApi.add(variant.id, quantity);
            this.apply(res);
            return res.message;
        },

        async update(variantId, quantity) {
            if (this.isGuest) {
                const line = this.items.find((i) => i.variant_id === variantId);
                if (!line) return;
                this.assertGuestQty(line.variant, quantity);
                line.quantity = quantity;
                this.persistGuest();
                return;
            }
            this.apply(await cartApi.update(variantId, quantity));
        },

        async remove(variantId) {
            if (this.isGuest) {
                this.items = this.items.filter((i) => i.variant_id !== variantId);
                this.persistGuest();
                return;
            }
            this.apply(await cartApi.remove(variantId));
        },

        /** Called right after login/registration. */
        async mergeGuestCart() {
            const guest = JSON.parse(localStorage.getItem(GUEST_KEY) || '[]');
            if (guest.length) {
                const res = await cartApi.merge(guest.map((i) => ({ variant_id: i.variant_id, quantity: i.quantity })));
                localStorage.removeItem(GUEST_KEY);
                this.apply(res);
            } else {
                await this.load();
            }
        },

        resetAfterLogout() {
            this.items = [];
            this.serverTotals = null;
            this.hasIssues = false;
        },

        clearLocal() {
            this.items = [];
            this.serverTotals = null;
        },

        guestLine(product, variant, quantity) {
            return {
                variant_id: variant.id,
                quantity,
                line_total: variant.price * quantity,
                issue: null,
                variant: { ...variant },
                product: { id: product.id, slug: product.slug, name: product.name, image_url: product.image_url, category_slug: product.category?.slug },
            };
        },

        assertGuestQty(variant, qty) {
            const limit = Math.min(MAX_QTY, variant.stock ?? MAX_QTY);
            if (!variant.in_stock || qty > limit) {
                const { t } = i18n.global;
                const err = new Error('quantity');
                err.response = { data: { message: variant.in_stock ? t('product.onlyLeft', { count: limit }) : t('product.outOfStock') } };
                throw err;
            }
        },

        persistGuest() {
            this.items.forEach((i) => { i.line_total = i.variant.price * i.quantity; });
            localStorage.setItem(GUEST_KEY, JSON.stringify(this.items));
        },
    },
});
