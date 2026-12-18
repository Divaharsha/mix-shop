import { defineStore } from 'pinia';
import { catalogApi } from '@/api/services';

export const useSettings = defineStore('settings', {
    state: () => ({
        loaded: false,
        store_name: 'Mathi Health Mix',
        store_phone: '',
        store_phone_2: '',
        whatsapp_number: '',
        social_instagram: '',
        social_facebook: '',
        social_youtube: '',
        social_linkedin: '',
        social_x: '',
        store_email: '',
        store_address: '',
        shipping_fees_enabled: false, // off = delivery fee varies by location (not charged at checkout yet)
        shipping_fee: 50,
        free_shipping_threshold: 499,
        cod_enabled: true,
        cod_max_order_value: 5000,
        cod_areas: '', // local area where COD is offered ('' = everywhere)
        upi_enabled: false, // from the server's .env (UPI_DRIVER + Razorpay keys), not an admin setting
        upi_driver: null, // 'razorpay' | 'manual' | null (coming soon)
        // Business details for the policy / contact pages and footer.
        store_hours: '',
        legal_name: '',
        fssai_number: '',
        gstin: '',
        grievance_officer: '',
        hero_image_url: null, // home banner portrait uploaded in Admin → Settings
        categories: [],
    }),
    actions: {
        async load() {
            if (this.loaded) return;
            try {
                const [settings, categories] = await Promise.all([catalogApi.settings(), catalogApi.categories()]);
                this.$patch({ ...settings.data, categories: categories.data, loaded: true });
            } catch {
                /* keep defaults; pages still work */
            }
        },
        /** Delivery fee for a cart; null while fees are not decided ("based on location"). */
        shippingFor(subtotal, itemCount) {
            if (!this.shipping_fees_enabled) return null;
            if (!itemCount) return 0;
            return this.free_shipping_threshold > 0 && subtotal >= this.free_shipping_threshold ? 0 : this.shipping_fee;
        },
    },
});
