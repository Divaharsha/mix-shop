<script setup>
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseInput from '@/components/ui/BaseInput.vue';
import AddressBlock from '@/components/shop/AddressBlock.vue';
import OrderTimeline from '@/components/shop/OrderTimeline.vue';
import OrderSummary from '@/components/shop/OrderSummary.vue';
import PaymentProofImage from '@/components/shop/PaymentProofImage.vue';
import { adminApi } from '@/api/services';
import { useConfirm } from '@/stores/confirm';
import { errorMessage } from '@/api/http';
import { useForm } from '@/composables/useForm';
import { useLocaleText } from '@/composables/useLocaleText';
import { useToast } from '@/stores/toast';
import { formatDate, formatMoney } from '@/utils/format';

const props = defineProps({ orderNumber: { type: String, required: true } });
const { t, locale } = useI18n();
const { tr } = useLocaleText();
const toast = useToast();
const confirm = useConfirm();
const order = ref(null);
const statusForm = useForm({ status: '', note: '' });

onMounted(async () => {
    try {
        setOrder((await adminApi.orders.find(props.orderNumber)).data);
    } catch (e) {
        toast.error(errorMessage(e));
    }
});

const paymentForm = useForm({ note: '' });
const isOnline = computed(() => order.value?.payment_gateway === 'razorpay');

/** A UPI order can't move forward until its payment is verified (cancelling is always possible). */
const nextStatuses = computed(() => {
    const o = order.value;
    if (!o) return [];
    return o.payment_method === 'upi' && o.payment_status !== 'paid' ? o.next_statuses.filter((s) => s === 'cancelled') : o.next_statuses;
});

function setOrder(o) {
    order.value = o;
    statusForm.reset({ status: nextStatuses.value[0] || '', note: '' });
    paymentForm.reset({ note: '' });
}

async function reviewPayment(action) {
    paymentForm.clearErrors();
    if (action === 'reject' && paymentForm.data.note.trim().length < 3) {
        paymentForm.errors.note = t('upi.rejectReasonRequired');
        return;
    }
    const key = action === 'refund' && isOnline.value ? 'refundOnline' : action;
    if (!(await confirm.ask(t(`upi.confirm.${key}`, { amount: formatMoney(order.value.total) }), { danger: action === 'reject' || key === 'refundOnline' }))) return;
    const { ok, result } = await paymentForm.submit(
        (d) => adminApi.orders.reviewPayment(props.orderNumber, action, d.note.trim() || null),
        { validateFirst: false },
    );
    if (ok) setOrder(result.data);
}

async function updateStatus() {
    statusForm.clearErrors();
    if (!statusForm.data.status) return;
    if (statusForm.data.status === 'cancelled' && !statusForm.data.note.trim()) {
        statusForm.errors.note = t('validation.required');
        return;
    }
    const { ok, result } = await statusForm.submit(
        (d) => adminApi.orders.updateStatus(props.orderNumber, d.status, d.note || null),
        { validateFirst: false },
    );
    if (ok) setOrder(result.data);
}

const print = () => window.print();
</script>

<template>
    <div>
        <RouterLink :to="{ name: 'admin.orders' }" class="mb-3 inline-flex items-center gap-1 text-sm text-stone-500 hover:text-brand-600 print:hidden"><AppIcon name="chevron-left" :size="16" /> {{ $t('admin.orders') }}</RouterLink>
        <LoadingSpinner v-if="!order" block />
        <template v-else>
            <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold">{{ $t('admin.order') }} <span class="font-mono">{{ order.order_number }}</span></h1>
                    <p class="text-sm text-stone-500">{{ formatDate(order.placed_at, locale, true) }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <StatusBadge :status="order.status" />
                    <StatusBadge :status="order.payment_status" kind="payment" />
                    <button type="button" class="btn-outline btn-sm print:hidden" @click="print"><AppIcon name="print" :size="14" /> {{ $t('admin.printInvoice') }}</button>
                </div>
            </div>

            <div class="grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
                <div class="space-y-6">
                    <section class="card overflow-x-auto">
                        <table class="table-base">
                            <thead><tr><th>{{ $t('admin.product') }}</th><th>{{ $t('admin.sku') }}</th><th>{{ $t('admin.price') }}</th><th>{{ $t('product.quantity') }}</th><th class="text-right">{{ $t('common.total') }}</th></tr></thead>
                            <tbody class="divide-y divide-stone-100">
                                <tr v-for="item in order.items" :key="item.id">
                                    <td><p class="font-medium">{{ tr(item.product_name) }}</p><p class="text-xs text-stone-500">{{ item.variant_label }}</p></td>
                                    <td class="font-mono text-xs">{{ item.sku }}</td>
                                    <td>{{ formatMoney(item.unit_price) }}</td>
                                    <td>{{ item.quantity }}</td>
                                    <td class="text-right font-semibold">{{ formatMoney(item.line_total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="ml-auto max-w-xs p-4"><OrderSummary :totals="order" /></div>
                    </section>

                    <div class="grid gap-6 md:grid-cols-2">
                        <section class="card p-5">
                            <h2 class="mb-2 text-sm font-semibold text-stone-500 uppercase">{{ $t('admin.customer') }}</h2>
                            <RouterLink :to="{ name: 'admin.customer', params: { id: order.customer.id } }" class="font-semibold hover:text-brand-600">{{ order.customer.name }}</RouterLink>
                            <p v-if="order.customer.email" class="text-sm text-stone-600">{{ order.customer.email }}</p>
                            <p class="text-sm text-stone-600">{{ order.customer.phone }}</p>
                            <h2 class="mt-4 mb-2 text-sm font-semibold text-stone-500 uppercase">{{ $t('account.shippingTo') }}</h2>
                            <AddressBlock :address="order.shipping_address" />
                        </section>
                        <section class="card space-y-3 p-5 text-sm">
                            <div><h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('account.paymentMethod') }}</h2><p class="mt-1 font-medium">{{ $t(`payment.${order.payment_method}`) }}</p></div>
                            <div v-if="order.notes"><h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('admin.customerNotes') }}</h2><p class="mt-1">{{ order.notes }}</p></div>
                            <div v-if="order.cancel_reason"><h2 class="text-sm font-semibold text-stone-500 uppercase">{{ $t('account.cancelledReason') }}</h2><p class="mt-1">{{ order.cancel_reason }}</p></div>
                        </section>
                    </div>
                </div>

                <div class="space-y-6 print:hidden">
                    <!-- UPI payment verification -->
                    <section v-if="order.payment_method === 'upi'" class="card p-5" :class="{ 'ring-2 ring-orange-300': order.payment_actions.length }">
                        <h2 class="mb-1 flex items-center gap-2 font-semibold"><AppIcon :name="isOnline ? 'shield' : 'qr'" :size="18" class="text-plum-600" /> {{ isOnline ? $t('upi.onlineTitle') : $t('upi.verifyTitle') }}</h2>
                        <p class="mb-4 text-sm text-stone-500">{{ isOnline ? $t('upi.onlineHint') : $t('upi.verifyHint', { amount: formatMoney(order.total) }) }}</p>

                        <div class="flex gap-4">
                            <PaymentProofImage v-if="order.has_payment_proof" :key="order.order_number" :load="() => adminApi.orders.paymentProof(order.order_number)" :title="`${$t('upi.proof')} · ${order.order_number}`" />
                            <dl class="min-w-0 flex-1 space-y-2 text-sm">
                                <div><dt class="text-xs text-stone-500 uppercase">{{ $t('upi.expected') }}</dt><dd class="text-lg font-bold">{{ formatMoney(order.total) }}</dd></div>
                                <div><dt class="text-xs text-stone-500 uppercase">{{ isOnline ? $t('account.paymentId') : $t('upi.reference') }}</dt><dd class="font-mono break-all">{{ order.payment_reference || '—' }}</dd></div>
                                <div v-if="order.refund_reference"><dt class="text-xs text-stone-500 uppercase">{{ $t('account.refundId') }}</dt><dd class="font-mono break-all">{{ order.refund_reference }}</dd></div>
                                <div v-if="order.refunded_at"><dt class="text-xs text-stone-500 uppercase">{{ $t('upi.refundedAt') }}</dt><dd>{{ formatDate(order.refunded_at, locale, true) }}</dd></div>
                                <div><dt class="text-xs text-stone-500 uppercase">{{ $t('account.paymentStatus') }}</dt><dd><StatusBadge :status="order.payment_status" kind="payment" /></dd></div>
                                <div v-if="order.payment_note"><dt class="text-xs text-stone-500 uppercase">{{ $t('upi.paymentNote') }}</dt><dd>{{ order.payment_note }}</dd></div>
                                <div v-if="order.payment_verified_at"><dt class="text-xs text-stone-500 uppercase">{{ isOnline ? $t('upi.paidAt') : $t('upi.reviewedAt') }}</dt><dd>{{ formatDate(order.payment_verified_at, locale, true) }}</dd></div>
                            </dl>
                        </div>

                        <div v-if="order.similar_payments?.length" class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800">
                            <p class="flex items-center gap-1.5 font-semibold"><AppIcon name="alert" :size="16" /> {{ $t('upi.similarTitle') }}</p>
                            <ul class="mt-1 space-y-0.5">
                                <li v-for="s in order.similar_payments" :key="s.order_number">
                                    <RouterLink :to="{ name: 'admin.order', params: { orderNumber: s.order_number } }" class="font-mono underline">{{ s.order_number }}</RouterLink>
                                    — {{ $t(`upi.similar.${s.reason}`) }}
                                </li>
                            </ul>
                        </div>

                        <div v-if="order.payment_actions.length" class="mt-4 space-y-3 border-t border-stone-100 pt-4">
                            <p v-if="isOnline" class="rounded-xl bg-plum-50 p-3 text-xs text-plum-800">{{ $t('upi.refundOnlineHint') }}</p>
                            <BaseInput v-model="paymentForm.data.note" textarea :rows="2" :label="$t('upi.reviewNote')" :placeholder="order.payment_actions.includes('refund') ? $t('upi.refundPlaceholder') : $t('upi.rejectPlaceholder')" :error="paymentForm.errors.note" maxlength="500" />
                            <div class="grid gap-2">
                                <button v-if="order.payment_actions.includes('approve')" type="button" class="btn-primary w-full" :disabled="paymentForm.submitting" @click="reviewPayment('approve')">
                                    <AppIcon name="check" :size="16" /> {{ $t('upi.approve') }}
                                </button>
                                <button v-if="order.payment_actions.includes('reject')" type="button" class="btn-danger w-full" :disabled="paymentForm.submitting" @click="reviewPayment('reject')">
                                    <AppIcon name="x" :size="16" /> {{ $t('upi.reject') }}
                                </button>
                                <button v-if="order.payment_actions.includes('refund')" type="button" class="btn-outline w-full" :disabled="paymentForm.submitting" @click="reviewPayment('refund')">
                                    <AppIcon name="cash" :size="16" /> {{ isOnline ? $t('upi.refundOnline', { amount: formatMoney(order.total) }) : $t('upi.markRefunded') }}
                                </button>
                            </div>
                        </div>
                    </section>

                    <section class="card p-5">
                        <h2 class="mb-4 font-semibold">{{ $t('admin.updateStatus') }}</h2>
                        <p v-if="!order.next_statuses.length" class="text-sm text-stone-500">{{ $t('admin.noNextStatus') }}</p>
                        <p v-else-if="nextStatuses.length < order.next_statuses.length" class="mb-3 rounded-xl bg-orange-50 p-3 text-xs text-orange-900">{{ isOnline ? $t('upi.awaitingPayment') : $t('upi.verifyBeforeStatus') }}</p>
                        <form v-if="nextStatuses.length" class="space-y-3" novalidate @submit.prevent="updateStatus">
                            <div>
                                <label class="label">{{ $t('admin.moveTo') }}</label>
                                <div class="flex flex-wrap gap-2">
                                    <label v-for="s in nextStatuses" :key="s" class="cursor-pointer rounded-xl border-2 px-3 py-1.5 text-sm font-semibold" :class="statusForm.data.status === s ? (s === 'cancelled' ? 'border-red-500 bg-red-50 text-red-700' : 'border-brand-600 bg-brand-50 text-brand-700') : 'border-stone-200'">
                                        <input v-model="statusForm.data.status" type="radio" :value="s" class="sr-only" /> {{ $t(`status.${s}`) }}
                                    </label>
                                </div>
                                <p v-if="statusForm.errors.status" class="field-error">{{ statusForm.errors.status }}</p>
                            </div>
                            <BaseInput v-model="statusForm.data.note" textarea :rows="2" :label="$t('admin.note')" :placeholder="$t('admin.notePlaceholder')" :error="statusForm.errors.note" maxlength="500" />
                            <button type="submit" class="btn-primary w-full" :disabled="statusForm.submitting">{{ $t('admin.updateStatus') }}</button>
                        </form>
                    </section>
                    <section class="card p-5">
                        <h2 class="mb-4 font-semibold">{{ $t('account.timeline') }}</h2>
                        <OrderTimeline :status="order.status" :history="order.history" />
                    </section>
                </div>
            </div>
        </template>
    </div>
</template>
