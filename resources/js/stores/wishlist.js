import { defineStore } from 'pinia';
import { wishlistApi } from '@/api/services';

export const useWishlist = defineStore('wishlist', {
    state: () => ({ ids: [] }),
    getters: {
        has: (state) => (productId) => state.ids.includes(productId),
        count: (state) => state.ids.length,
    },
    actions: {
        async load() {
            this.ids = (await wishlistApi.ids()).data;
        },
        async toggle(productId) {
            const res = await wishlistApi.toggle(productId);
            this.ids = res.wishlisted ? [...this.ids, productId] : this.ids.filter((id) => id !== productId);
            return res;
        },
        reset() {
            this.ids = [];
        },
    },
});
