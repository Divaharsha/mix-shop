<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import AddressBlock from '@/components/shop/AddressBlock.vue';
import OrderTimeline from '@/components/shop/OrderTimeline.vue';
import OrderSummary from '@/components/shop/OrderSummary.vue';
import PaymentProofImage from '@/components/shop/PaymentProofImage.vue';
import { accountApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useForm } from '@/composables/useForm';
import { useRazorpay } from '@/composables/useRazorpay';
import { useToast } from '@/stores/toast';
import { useLocaleText } from '@/composables/useLocaleText';
import { rules } from '@/utils/validators';
import { formatDate, formatMoney } from '@/utils/format';

const props = defineProps({ orderNumber: { type: String, required: true } });
const { locale, t } = useI18n();
const toast = useToast();
const razorpay = useRazorpay();
const paying = ref(false);
const { tr } = useLocaleText();
const order = ref(null);
const notFound = ref(false);
const cancelOpen = ref(false);
const cancelForm = useForm({ reason: '' }, { reason: [rules.required(), rules.minLength(3), rules.maxLength(500)] });

onMounted(async () => {
    try {
        order.value = (await accountApi.orders.find(props.orderNumber)).data;
    } catch {
        notFound.value = true;
    }
});

/** Retry a Razorpay UPI payment for this pending order. */
async function payNow() {
    paying.value = true;
    try {
        const res = await accountApi.orders.pay(props.orderNumber);
        const result = await razorpay.payOrder(props.orderNumber, res.payment.payload);
        if (result.status === 'paid') {
            order.value = result.order;
            toast.success(t('checkout.paidToast'));
        }
    } catch (e) {
        toast.error(errorMessage(e, t('checkout.payFailed')));
        order.value = (await accountApi.orders.find(props.orderNumber)).data;
    } finally {
        paying.value = false;
    }
}

async function cancel() {
    const { ok, result } = await cancelForm.submit((data) => accountApi.orders.cancel(props.orderNumber, data.reason));
    if (ok) {
        order.value = result.data;
        cancelOpen.value = false;
    }
}
</script>

<template>
    <div>
        <RouterLink :to="{ name: 'account.orders' }" class="mb-4 inline-flex items-center gap-1 text-sm text-stone-500 hover:text-brand-600"><AppIcon name="chevron-left" :size="16" /> {{ $t('account.orders') }}</RouterLink>
        <LoadingSpinner v-if="!order && !notFound" block />
        <EmptyState v-else-if="notFound" icon="package" :title="$t('notFound.title')" />
        <template v-else>
            <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold">{{ $t('account.order') }} <span class="font-mono">{{ order.order_number }}</span></h1>
                    <p class="text-sm text-stone-500">{{ $t('account.placedOn', { date: formatDate(order.placed_at, locale, true) }) }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <StatusBadge :status="order.status" />
                    <button v-if="order.can_cancel" type="button" class="btn-outline btn-sm text-red-600" @click="cancelOpen = true">{{ $t('account.cancelOrder') }}</button>
                </div>
            </div>

            <div v-if="order.can_pay" class="mb-6 flex flex-wrap items-center gap-3 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900">
                <AppIcon name="info" :size="18" class="shrink-0" />
                <p class="flex-1">{{ $t('account.payPending') }}</p>
                <button type="button" class="btn-primary btn-sm" :disabled="paying" @click="payNow">{{ paying ? $t('common.loading') : $t('account.payNow', { amount: formatMoney(order.total) }) }}</button>
            </div>
            <p v-else-if="order.payment_status === 'verifying' && order.status !== 'cancelled'" class="mb-6 flex items-start gap-2 rounded-xl bg-orange-50 p-4 text-sm text-orange-900">
                <AppIcon name="info" :size="18" class="mt-0.5 shrink-0" /> {{ $t('upi.verifyingNotice') }}
            </p>
            <p v-else-if="order.payment_method === 'upi' && order.payment_status === 'failed'" class="mb-6 flex items-start gap-2 rounded-xl bg-red-50 p-4 text-sm text-red-800">
                <AppIcon name="alert" :size="18" class="mt-0.5 shrink-0" /> {{ order.payment_gateway === 'razorpay' ? $t('account.payExpired') : $t('upi.rejectedNotice') }}
            </p>
            <p v-else-if="order.payment_status === 'refunded' && order.refund_reference" class="mb-6 flex items-start gap-2 rounded-xl bg-leaf-50 p-4 text-sm text-leaf-800">
                <AppIcon name="check" :size="18" class="mt-0.5 shrink-0" /> {{ $t('account.refundStarted') }}
            </p>

            <div class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
                <div class="space-y-6">
                    <section class="card divide-y divide-stone-100">
                        <div v-for="item in order.items" :key="item.id" class="flex items-center gap-4 p-4">
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl">
                                <ProductImage :src="item.image_url" :name="item.product_name" compact />
                            </div>
                            <div class="min-w-0 flex-1">
                                <RouterLink v-if="item.product_slug" :to="{ name: 'product', params: { slug: item.product_slug } }" class="font-semibold hover:text-brand-600">{{ tr(item.product_name) }}</RouterLink>
                                <p v-else class="font-semibold">{{ tr(item.product_name) }}</p>
                                <p class="text-sm text-stone-500">{{ item.variant_label }} · {{ formatMoney(item.unit_price) }} × {{ item.quantity }}</p>
                                <RouterLink v-if="order.status === 'delivered' && item.product_slug" :to="{ name: 'product', params: { slug: item.product_slug }, hash: '#reviews' }" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-plum-600 hover:underline">
                                    <AppIcon name="star" :size="12" /> {{ $t('product.writeReview') }}
                                </RouterLink>
                            </div>
                            <p class="font-semibold">{{ formatMoney(item.line_total) }}</p>
                        </div>
                        <div class="p-4"><OrderSummary :totals="order" /></div>
                    </section>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <section class="card p-5">
                            <h2 class="mb-2 text-sm font-semibold text-stone-500 uppercase">{{ $t('account.shippingTo') }}</h2>
                            <AddressBlock :address="order.shipping_address" />
                        </section>
                        <section class="card space-y-3 p-5 text-sm">
                            <div>
                                <h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('account.paymentMethod') }}</h2>
                                <p class="mt-1 font-medium">{{ $t(`payment.${order.payment_method}`) }}</p>
                            </div>
                            <div>
                                <h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('account.paymentStatus') }}</h2>
                                <StatusBadge class="mt-1" :status="order.payment_status" kind="payment" />
                            </div>
                            <div v-if="order.payment_reference">
                                <h2 class="text-sm font-semibold text-stone-500 uppercase">{{ order.payment_gateway === 'razorpay' ? $t('account.paymentId') : $t('upi.reference') }}</h2>
                                <p class="mt-1 font-mono break-all">{{ order.payment_reference }}</p>
                            </div>
                            <div v-if="order.refund_reference">
                                <h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('account.refundId') }}</h2>
                                <p class="mt-1 font-mono break-all">{{ order.refund_reference }}</p>
                            </div>
                            <div v-if="order.payment_note">
                                <h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('upi.paymentNote') }}</h2>
                                <p class="mt-1">{{ order.payment_note }}</p>
                            </div>
                            <div v-if="order.has_payment_proof">
                                <h2 class="mb-1 text-sm font-semibold text-stone-500 uppercase">{{ $t('upi.proof') }}</h2>
                                <PaymentProofImage :load="() => accountApi.orders.paymentProof(order.order_number)" />
                            </div>
                            <div v-if="order.notes">
                                <h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('checkout.notes') }}</h2>
                                <p class="mt-1">{{ order.notes }}</p>
                            </div>
                            <div v-if="order.cancel_reason">
                                <h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('account.cancelledReason') }}</h2>
                                <p class="mt-1">{{ order.cancel_reason }}</p>
                            </div>
                        </section>
                    </div>
                </div>

                <aside class="card h-fit p-5">
                    <h2 class="mb-4 font-semibold">{{ $t('account.timeline') }}</h2>
                    <OrderTimeline :status="order.status" :history="order.history" />
                </aside>
            </div>
        </template>

        <ModalDialog :open="cancelOpen" :title="$t('account.cancelConfirm')" @close="cancelOpen = false">
            <p v-if="order && order.payment_method === 'upi' && ['verifying', 'paid'].includes(order.payment_status)" class="mb-3 rounded-xl bg-plum-50 p-3 text-sm text-plum-800">{{ $t('upi.cancelRefund') }}</p>
            <BaseInput v-model="cancelForm.data.reason" textarea :label="$t('account.cancelReason')" :error="cancelForm.errors.reason" required maxlength="500" />
            <template #footer>
                <button type="button" class="btn-outline" @click="cancelOpen = false">{{ $t('common.back') }}</button>
                <button type="button" class="btn-danger" :disabled="cancelForm.submitting" @click="cancel">{{ $t('account.cancelOrder') }}</button>
            </template>
        </ModalDialog>
    </div>
</template>
