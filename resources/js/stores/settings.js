import { defineStore } from 'pinia';
import { catalogApi } from '@/api/services';

export const useSettings = defineStore('settings', {
    state: () => ({
        loaded: false,
        store_name: 'Mathi Health Mix',
        store_phone: '',
        store_email: '',
        store_address: '',
        shipping_fee: 50,
        free_shipping_threshold: 499,
        cod_enabled: true,
        cod_max_order_value: 5000,
        upi_enabled: false,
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
        shippingFor(subtotal, itemCount) {
            if (!itemCount) return 0;
            return this.free_shipping_threshold > 0 && subtotal >= this.free_shipping_threshold ? 0 : this.shipping_fee;
        },
    },
});
