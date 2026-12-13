<script setup>
import AppIcon from '@/components/ui/AppIcon.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import QuantityStepper from '@/components/ui/QuantityStepper.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import OrderSummary from '@/components/shop/OrderSummary.vue';
import { useCart } from '@/stores/cart';
import { useAuth } from '@/stores/auth';
import { useToast } from '@/stores/toast';
import { useLocaleText } from '@/composables/useLocaleText';
import { formatMoney } from '@/utils/format';
import { errorMessage } from '@/api/http';

const cart = useCart();
const auth = useAuth();
const toast = useToast();
const { tr } = useLocaleText();

async function changeQty(item, qty) {
    try {
        await cart.update(item.variant_id, qty);
    } catch (e) {
        toast.error(errorMessage(e));
    }
}

async function remove(item) {
    try {
        await cart.remove(item.variant_id);
    } catch (e) {
        toast.error(errorMessage(e));
    }
}
</script>

<template>
    <div class="container-page py-8">
        <h1 class="section-title mb-6">{{ $t('cart.title') }}</h1>

        <EmptyState v-if="!cart.items.length" icon="cart" :title="$t('cart.empty')" :text="$t('cart.emptyText')">
            <RouterLink :to="{ name: 'shop' }" class="btn-primary">{{ $t('cart.continue') }}</RouterLink>
        </EmptyState>

        <div v-else class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-3">
                <p v-if="cart.hasIssues" class="flex items-center gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
                    <AppIcon name="alert" :size="18" /> {{ $t('cart.issuesWarning') }}
                </p>
                <article v-for="item in cart.items" :key="item.variant_id" class="card flex gap-4 p-4" :class="{ 'ring-2 ring-red-200': item.issue }">
                    <RouterLink :to="{ name: 'product', params: { slug: item.product.slug } }" class="h-24 w-24 shrink-0 overflow-hidden rounded-xl">
                        <ProductImage :src="item.product.image_url" :name="item.product.name" :category="item.product.category_slug" compact />
                    </RouterLink>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex justify-between gap-2">
                            <div class="min-w-0">
                                <RouterLink :to="{ name: 'product', params: { slug: item.product.slug } }" class="font-semibold hover:text-brand-600">{{ tr(item.product.name) }}</RouterLink>
                                <p class="text-sm text-stone-500">{{ item.variant.label }} · {{ formatMoney(item.variant.price) }}</p>
                                <p v-if="item.issue" class="mt-1 text-xs font-medium text-red-600">{{ item.issue }}</p>
                            </div>
                            <p class="font-semibold whitespace-nowrap">{{ formatMoney(item.line_total) }}</p>
                        </div>
                        <div class="mt-auto flex items-center justify-between pt-3">
                            <QuantityStepper :model-value="item.quantity" small :max="Math.min(20, item.variant.stock ?? 20) || 1" @update:model-value="(q) => changeQty(item, q)" />
                            <button type="button" class="btn-ghost btn-sm text-red-600" @click="remove(item)"><AppIcon name="trash" :size="16" /> {{ $t('cart.remove') }}</button>
                        </div>
                    </div>
                </article>
                <RouterLink :to="{ name: 'shop' }" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:underline">
                    <AppIcon name="chevron-left" :size="16" /> {{ $t('cart.continue') }}
                </RouterLink>
            </div>

            <aside class="card h-fit p-6 lg:sticky lg:top-32">
                <h2 class="mb-4 text-lg">{{ $t('cart.summary') }}</h2>
                <OrderSummary :totals="cart.totals" show-free-shipping-hint />
                <RouterLink
                    v-if="auth.isLoggedIn"
                    :to="{ name: 'checkout' }"
                    class="btn-primary mt-5 w-full py-3"
                    :class="{ 'pointer-events-none opacity-60': cart.hasIssues }"
                    :aria-disabled="cart.hasIssues"
                >
                    {{ $t('cart.checkout') }} <AppIcon name="arrow-right" :size="18" />
                </RouterLink>
                <RouterLink v-else :to="{ name: 'login', query: { redirect: '/checkout' } }" class="btn-primary mt-5 w-full py-3">{{ $t('cart.loginToCheckout') }}</RouterLink>
            </aside>
        </div>
    </div>
</template>
