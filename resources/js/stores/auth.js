import { defineStore } from 'pinia';
import { authApi } from '@/api/services';
import { tokenStorage } from '@/api/http';
import { useCart } from './cart';
import { useWishlist } from './wishlist';

export const useAuth = defineStore('auth', {
    state: () => ({
        user: null,
        ready: false,
    }),

    getters: {
        isLoggedIn: (state) => !!state.user,
        isAdmin: (state) => state.user?.role === 'admin',
    },

    actions: {
        /** Restore the session on page load. */
        async init() {
            if (tokenStorage.get()) {
                try {
                    this.user = (await authApi.me()).data;
                } catch {
                    tokenStorage.clear();
                    this.user = null;
                }
            }
            this.ready = true;
            await this.afterSessionChange();
        },

        async login(credentials) {
            return this.startSession(await authApi.login(credentials));
        },

        async register(payload) {
            return this.startSession(await authApi.register(payload));
        },

        async startSession({ token, user }) {
            tokenStorage.set(token);
            this.user = user;
            await useCart().mergeGuestCart();
            await useWishlist().load();
            return user;
        },

        async logout() {
            try { await authApi.logout(); } catch { /* token may already be invalid */ }
            this.clearSession();
        },

        clearSession() {
            tokenStorage.clear();
            this.user = null;
            useCart().resetAfterLogout();
            useWishlist().reset();
        },

        async afterSessionChange() {
            const cart = useCart();
            if (this.user) {
                await Promise.allSettled([cart.load(), useWishlist().load()]);
            } else {
                await cart.load();
            }
        },

        setUser(user) {
            this.user = user;
        },
    },
});
