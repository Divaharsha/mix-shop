<script setup>
import { computed, onMounted, ref } from 'vue';
import AppIcon from '@/components/ui/AppIcon.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import AddressBlock from '@/components/shop/AddressBlock.vue';
import OrderSummary from '@/components/shop/OrderSummary.vue';
import { accountApi } from '@/api/services';
import { useLocaleText } from '@/composables/useLocaleText';
import { formatMoney } from '@/utils/format';

const props = defineProps({ orderNumber: { type: String, required: true } });
const { tr } = useLocaleText();
const order = ref(null);
const failed = ref(false);
const isUpi = computed(() => order.value?.payment_method === 'upi');
/** Copy variant: 'online' (Razorpay, already paid), 'upi' (screenshot awaiting check) or '' (COD). */
const variant = computed(() => (!isUpi.value ? '' : order.value.payment_gateway === 'razorpay' ? 'online' : 'upi'));
const subtitleKey = computed(() => (variant.value ? `success.${variant.value}Subtitle` : 'success.subtitle'));
const stepsKey = computed(() => (variant.value ? `success.${variant.value}Steps` : 'success.steps'));

onMounted(async () => {
    try {
        order.value = (await accountApi.orders.find(props.orderNumber)).data;
    } catch {
        failed.value = true;
    }
});
</script>

<template>
    <div class="container-page max-w-3xl py-12">
        <LoadingSpinner v-if="!order && !failed" block />
        <div v-else class="card overflow-hidden">
            <div class="bg-gradient-to-br from-leaf-50 to-cream px-6 py-10 text-center">
                <div class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-leaf-500 text-white shadow-lg shadow-leaf-500/30">
                    <AppIcon name="check" :size="40" />
                </div>
                <h1 class="mt-6 text-2xl font-bold sm:text-3xl">{{ $t('success.title') }}</h1>
                <p class="mt-2 text-stone-600">{{ $t(subtitleKey) }}</p>
                <div class="mt-6 inline-flex flex-col rounded-2xl bg-white px-6 py-3 shadow-sm sm:flex-row sm:gap-8">
                    <div><p class="text-xs text-stone-500">{{ $t('success.orderNumber') }}</p><p class="font-mono text-lg font-bold text-brand-700">{{ orderNumber }}</p></div>
                    <div v-if="order"><p class="text-xs text-stone-500">{{ isUpi ? $t('success.amountPaid') : $t('success.amountToPay') }}</p><p class="text-lg font-bold">{{ formatMoney(order.total) }}</p></div>
                    <div v-if="isUpi"><p class="text-xs text-stone-500">{{ $t('account.paymentStatus') }}</p><StatusBadge class="mt-1" :status="order.payment_status" kind="payment" /></div>
                </div>
            </div>

            <div v-if="order" class="grid gap-8 p-6 sm:grid-cols-2">
                <div>
                    <h2 class="mb-3 font-semibold">{{ $t('checkout.summary') }}</h2>
                    <ul class="mb-4 space-y-2 text-sm">
                        <li v-for="item in order.items" :key="item.id" class="flex justify-between gap-3">
                            <span>{{ tr(item.product_name) }} <span class="text-stone-500">({{ item.variant_label }} × {{ item.quantity }})</span></span>
                            <span class="font-medium">{{ formatMoney(item.line_total) }}</span>
                        </li>
                    </ul>
                    <OrderSummary :totals="order" />
                </div>
                <div class="space-y-6">
                    <div>
                        <h2 class="mb-2 font-semibold">{{ $t('account.shippingTo') }}</h2>
                        <AddressBlock :address="order.shipping_address" />
                    </div>
                    <div>
                        <h2 class="mb-3 font-semibold">{{ $t('success.whatsNext') }}</h2>
                        <ol class="space-y-2 text-sm text-stone-600">
                            <li v-for="(step, i) in $tm(stepsKey)" :key="i" class="flex gap-2">
                                <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-plum-100 text-xs font-bold text-plum-700">{{ i + 1 }}</span>
                                {{ $rt(step) }}
                            </li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-3 border-t border-stone-100 p-6 sm:flex-row sm:justify-center">
                <RouterLink :to="{ name: 'account.order', params: { orderNumber } }" class="btn-primary">{{ $t('success.viewOrder') }}</RouterLink>
                <RouterLink :to="{ name: 'shop' }" class="btn-outline">{{ $t('success.continueShopping') }}</RouterLink>
            </div>
        </div>
    </div>
</template>
