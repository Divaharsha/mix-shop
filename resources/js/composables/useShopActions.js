import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter, useRoute } from 'vue-router';
import { useCart } from '@/stores/cart';
import { useWishlist } from '@/stores/wishlist';
import { useAuth } from '@/stores/auth';
import { useToast } from '@/stores/toast';
import { errorMessage } from '@/api/http';

/** Add-to-cart / wishlist actions with consistent feedback, shared by cards and pages. */
export function useShopActions() {
    const { t } = useI18n();
    const cart = useCart();
    const wishlist = useWishlist();
    const auth = useAuth();
    const toast = useToast();
    const router = useRouter();
    const route = useRoute();
    const busy = ref(false);

    async function addToCart(product, variant, quantity = 1) {
        if (!variant) return false;
        busy.value = true;
        try {
            await cart.add(product, variant, quantity);
            toast.success(t('product.addedToCart'));
            return true;
        } catch (error) {
            toast.error(errorMessage(error, t('common.error')));
            return false;
        } finally {
            busy.value = false;
        }
    }

    async function toggleWishlist(product) {
        if (!auth.isLoggedIn) {
            toast.info(t('product.loginToWishlist'));
            router.push({ name: 'login', query: { redirect: route.fullPath } });
            return;
        }
        try {
            const res = await wishlist.toggle(product.id);
            toast.success(res.message);
        } catch (error) {
            toast.error(errorMessage(error, t('common.error')));
        }
    }

    return { addToCart, toggleWishlist, busy, wishlist };
}
