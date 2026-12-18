<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import AddressForm from '@/components/shop/AddressForm.vue';
import AddressBlock from '@/components/shop/AddressBlock.vue';
import OrderSummary from '@/components/shop/OrderSummary.vue';
import UpiPayPanel from '@/components/shop/UpiPayPanel.vue';
import { accountApi, checkoutApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useCart } from '@/stores/cart';
import { useAuth } from '@/stores/auth';
import { useToast } from '@/stores/toast';
import { useSettings } from '@/stores/settings';
import { useLocaleText } from '@/composables/useLocaleText';
import { useRazorpay } from '@/composables/useRazorpay';
import { formatMoney } from '@/utils/format';

const router = useRouter();
const { t } = useI18n();
const { tr } = useLocaleText();
const cart = useCart();
const auth = useAuth();
const toast = useToast();
const razorpay = useRazorpay();
const settings = useSettings();

const loading = ref(true);
const addresses = ref([]);
const paymentMethods = ref([]);
const addressId = ref(null);
const paymentMethod = ref('cod');
const notes = ref('');
const placing = ref(false);
const showAddressForm = ref(false);
const errors = ref({});
// UPI "scan & pay"
const upiDetails = ref(null);
const upiLoading = ref(false);
const upiProof = ref(null);
const upiReference = ref('');
const selectedMethod = computed(() => paymentMethods.value.find((m) => m.method === paymentMethod.value));
const upiOption = computed(() => paymentMethods.value.find((m) => m.method === 'upi'));
/** Which UPI flow the server has switched on via UPI_DRIVER: 'razorpay' | 'manual' | null (coming soon). */
const upiDriver = computed(() => (upiOption.value?.available ? upiOption.value.driver : null));
const isUpi = computed(() => paymentMethod.value === 'upi');
const isManualUpi = computed(() => isUpi.value && upiDriver.value === 'manual');
const isOnlineUpi = computed(() => isUpi.value && upiDriver.value === 'razorpay');

onMounted(async () => {
    try {
        await cart.load();
        if (!cart.items.length) {
            router.replace({ name: 'cart' });
            return;
        }
        addresses.value = (await accountApi.addresses.list()).data;
        addressId.value = (addresses.value.find((a) => a.is_default) || addresses.value[0])?.id ?? null;
        await loadOptions();
        showAddressForm.value = !addresses.value.length;
    } catch (e) {
        toast.error(errorMessage(e));
    } finally {
        loading.value = false;
    }
});

/** Payment methods for the chosen address: COD is offered only inside the shop's local area. */
const optionsLoading = ref(false);
async function loadOptions() {
    optionsLoading.value = true;
    try {
        paymentMethods.value = (await checkoutApi.options(addressId.value)).payment_methods;
        // keep the shopper's choice if still possible, otherwise pick the first available method
        if (!paymentMethods.value.find((m) => m.method === paymentMethod.value && m.available)) {
            paymentMethod.value = paymentMethods.value.find((m) => m.available)?.method ?? null;
        }
    } catch (e) {
        toast.error(errorMessage(e));
    } finally {
        optionsLoading.value = false;
    }
}
watch(addressId, (id, old) => { if (old !== undefined && !loading.value) loadOptions(); });
const noMethod = computed(() => paymentMethods.value.length > 0 && !paymentMethods.value.some((m) => m.available));

/** QR + UPI ID for exactly the cart total; fetched when UPI is picked (and again if the total changes). */
async function loadUpi() {
    upiLoading.value = true;
    try {
        upiDetails.value = (await checkoutApi.upi()).data;
    } catch (e) {
        upiDetails.value = null;
        toast.error(errorMessage(e));
    } finally {
        upiLoading.value = false;
    }
}
watch(paymentMethod, (m) => { if (m === 'upi' && upiDriver.value === 'manual' && !upiDetails.value) loadUpi(); });
// Refresh the QR amount if the cart changes here (e.g. a stock fix) — not after the order emptied it.
watch(() => cart.totals.total, () => { if (upiDetails.value && cart.items.length && !placing.value) loadUpi(); });

function methodDesc(m) {
    return m.method === 'upi' && m.driver === 'razorpay' ? t('checkout.methods.upi.descOnline') : t(`checkout.methods.${m.method}.desc`);
}

function onAddressSaved(address) {
    if (address.is_default) addresses.value.forEach((a) => { a.is_default = false; });
    addresses.value.unshift(address);
    addressId.value = address.id;
    showAddressForm.value = false;
}

async function placeOrder() {
    errors.value = {};
    if (!addressId.value) errors.value.address_id = t('checkout.selectAddress');
    if (!paymentMethod.value || !selectedMethod.value?.available) errors.value.payment_method = t('checkout.selectPayment');
    if (isManualUpi.value && !upiProof.value) errors.value.payment_proof = t('upi.proofRequired');
    if (isManualUpi.value && upiReference.value && !/^[A-Za-z0-9]{6,35}$/.test(upiReference.value)) errors.value.payment_reference = t('upi.referenceInvalid');
    if (cart.hasIssues) errors.value.cart = t('checkout.fixCart');
    if (Object.keys(errors.value).length) {
        toast.error(Object.values(errors.value)[0]);
        return;
    }

    placing.value = true;
    let orderNumber = null;
    try {
        const res = await checkoutApi.place(orderPayload());
        orderNumber = res.order.order_number;
        cart.clearLocal();
        if (res.payment?.requires_action) {
            await payOnline(orderNumber, res.payment.payload);
            return;
        }
        router.replace({ name: 'order-success', params: { orderNumber } });
    } catch (e) {
        if (orderNumber) {
            // The order exists; the payment step failed (script blocked, verification error...). Pay again from the order page.
            toast.error(errorMessage(e, t('checkout.payFailed')));
            router.replace({ name: 'account.order', params: { orderNumber } });
            return;
        }
        const serverErrors = e.response?.data?.errors || {};
        errors.value = Object.fromEntries(Object.entries(serverErrors).map(([k, v]) => [k, Array.isArray(v) ? v.join(' ') : v]));
        toast.error(errorMessage(e));
        if (serverErrors.cart) await cart.load(); // refresh stock issues
    } finally {
        placing.value = false;
    }
}

/** Razorpay Checkout for the order just placed (stock is held for a limited time). */
async function payOnline(orderNumber, options) {
    const result = await razorpay.payOrder(orderNumber, options);
    if (result.status === 'paid') {
        router.replace({ name: 'order-success', params: { orderNumber } });
    } else {
        toast.info(t('checkout.payNotCompleted'));
        router.replace({ name: 'account.order', params: { orderNumber } });
    }
}

function orderPayload() {
    const base = { address_id: addressId.value, payment_method: paymentMethod.value, notes: notes.value || null };
    if (!isManualUpi.value) return base;

    const form = new FormData();
    Object.entries(base).forEach(([k, v]) => v !== null && form.append(k, v));
    form.append('payment_proof', upiProof.value);
    if (upiReference.value) form.append('payment_reference', upiReference.value);
    return form;
}
</script>

<template>
    <div class="container-page py-8">
        <h1 class="section-title mb-6">{{ $t('checkout.title') }}</h1>
        <LoadingSpinner v-if="loading" block />

        <div v-else class="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
            <div class="space-y-6">
                <!-- Address -->
                <section class="card p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="flex items-center gap-2 text-lg"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-600 text-sm text-white">1</span> {{ $t('checkout.deliveryAddress') }}</h2>
                        <button v-if="addresses.length" type="button" class="btn-outline btn-sm" @click="showAddressForm = true"><AppIcon name="plus" :size="14" /> {{ $t('checkout.addNewAddress') }}</button>
                    </div>
                    <p v-if="!addresses.length" class="mb-4 text-sm text-stone-500">{{ $t('checkout.noAddress') }}</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label
                            v-for="a in addresses"
                            :key="a.id"
                            class="relative cursor-pointer rounded-xl border-2 p-4 transition"
                            :class="addressId === a.id ? 'border-brand-600 bg-brand-50/50' : 'border-stone-200 hover:border-stone-300'"
                        >
                            <input v-model="addressId" type="radio" name="address" :value="a.id" class="sr-only" />
                            <span v-if="a.is_default" class="absolute top-3 right-3 rounded-full bg-plum-100 px-2 py-0.5 text-[10px] font-semibold text-plum-700">{{ $t('account.defaultAddress') }}</span>
                            <AddressBlock :address="a" />
                        </label>
                    </div>
                    <p v-if="errors.address_id" class="field-error">{{ errors.address_id }}</p>
                </section>

                <!-- Payment -->
                <section class="card p-6">
                    <h2 class="mb-4 flex items-center gap-2 text-lg"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand-600 text-sm text-white">2</span> {{ $t('checkout.payment') }}</h2>
                    <div class="space-y-3" :class="{ 'opacity-60': optionsLoading }" :aria-busy="optionsLoading">
                        <label
                            v-for="m in paymentMethods"
                            :key="m.method"
                            class="flex items-start gap-3 rounded-xl border-2 p-4 transition"
                            :class="[
                                paymentMethod === m.method ? 'border-brand-600 bg-brand-50/50' : 'border-stone-200',
                                m.available ? 'cursor-pointer hover:border-stone-300' : 'cursor-not-allowed opacity-60',
                            ]"
                        >
                            <input v-model="paymentMethod" type="radio" name="payment" :value="m.method" :disabled="!m.available" class="mt-1 accent-brand-600" />
                            <AppIcon :name="m.method === 'cod' ? 'cash' : 'qr'" class="mt-0.5 text-plum-600" />
                            <span>
                                <span class="block font-semibold">{{ $t(`checkout.methods.${m.method}.title`) }}</span>
                                <span class="block text-sm text-stone-500">{{ m.available ? methodDesc(m) : noMethod && m.method === 'upi' ? $t('checkout.upiSoonTitle') : m.reason }}</span>
                            </span>
                            <span v-if="m.method === 'upi' && !m.available" class="ml-auto shrink-0 rounded-full bg-leaf-100 px-2.5 py-1 text-[11px] font-semibold text-leaf-700">{{ $t('checkout.comingSoon') }}</span>
                        </label>
                    </div>
                    <p v-if="errors.payment_method" class="field-error">{{ errors.payment_method }}</p>
                    <div v-if="noMethod" class="mt-4 flex gap-3 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900" role="alert">
                        <AppIcon name="alert" class="mt-0.5 shrink-0" />
                        <p>{{ $t('checkout.noMethodForAddress', { phone: settings.store_phone }) }}</p>
                    </div>

                    <div v-if="upiOption && !upiOption.available && !noMethod" class="mt-4 flex gap-3 rounded-xl border border-leaf-200 bg-leaf-50 p-4 text-sm text-leaf-800" role="note">
                        <AppIcon name="info" class="mt-0.5 shrink-0" />
                        <p><strong>{{ $t('checkout.upiSoonTitle') }}</strong> {{ $t('checkout.upiSoonBody') }}</p>
                    </div>
                    <div v-if="isOnlineUpi" class="mt-4 flex gap-3 rounded-xl border border-plum-200 bg-plum-50 p-4 text-sm text-plum-800">
                        <AppIcon name="shield" class="mt-0.5 shrink-0" />
                        <p>{{ $t('checkout.onlineUpiNote') }}</p>
                    </div>

                    <template v-if="isManualUpi">
                        <LoadingSpinner v-if="upiLoading && !upiDetails" block />
                        <UpiPayPanel v-else-if="upiDetails" v-model:proof="upiProof" v-model:reference="upiReference" :details="upiDetails" :errors="errors" />
                    </template>
                </section>

                <!-- Notes -->
                <section class="card p-6">
                    <label for="notes" class="label">{{ $t('checkout.notes') }}</label>
                    <textarea id="notes" v-model="notes" rows="2" maxlength="500" class="input" :placeholder="$t('checkout.notesPlaceholder')" />
                    <p v-if="errors.notes" class="field-error">{{ errors.notes }}</p>
                </section>
            </div>

            <!-- Summary -->
            <aside class="card h-fit p-6 lg:sticky lg:top-32">
                <h2 class="mb-4 text-lg">{{ $t('checkout.summary') }}</h2>
                <ul class="mb-4 max-h-72 space-y-3 overflow-y-auto">
                    <li v-for="item in cart.items" :key="item.variant_id" class="flex gap-3">
                        <div class="relative h-14 w-14 shrink-0 overflow-hidden rounded-lg">
                            <ProductImage :src="item.product.image_url" :name="item.product.name" :category="item.product.category_slug" compact />
                        </div>
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-medium leading-snug">{{ tr(item.product.name) }}</p>
                            <p class="text-stone-500">{{ item.variant.label }} × {{ item.quantity }}</p>
                            <p v-if="item.issue" class="text-xs text-red-600">{{ item.issue }}</p>
                        </div>
                        <p class="text-sm font-semibold">{{ formatMoney(item.line_total) }}</p>
                    </li>
                </ul>
                <div class="border-t border-stone-100 pt-4">
                    <OrderSummary :totals="cart.totals" />
                </div>
                <p v-if="errors.cart" class="field-error">{{ errors.cart }}</p>
                <button type="button" class="btn-primary mt-5 w-full py-3 text-base" :disabled="placing || optionsLoading || noMethod || !addresses.length || (isManualUpi && !upiDetails)" @click="placeOrder">
                    {{ placing ? $t('checkout.placing') : isOnlineUpi ? $t('checkout.placeOrderPay', { amount: formatMoney(cart.totals.total) }) : isManualUpi ? $t('checkout.placeOrderUpi') : $t('checkout.placeOrder') }}
                </button>
                <p v-if="paymentMethod === 'cod'" class="mt-3 text-center text-xs text-stone-500">{{ $t(cart.totals.shipping_fee == null ? 'checkout.agreeNoFee' : 'checkout.agree', { amount: cart.totals.total }) }}</p>
                <p v-else-if="isOnlineUpi" class="mt-3 text-center text-xs text-stone-500">{{ $t('checkout.agreeOnline') }}</p>
                <p v-else-if="isManualUpi" class="mt-3 text-center text-xs text-stone-500">{{ $t('checkout.agreeUpi') }}</p>
                <i18n-t keypath="checkout.policies" tag="p" class="mt-2 text-center text-xs text-stone-500">
                    <template #terms><RouterLink :to="{ name: 'policy', params: { page: 'terms' } }" class="underline hover:text-brand-600">{{ $t('policy.titles.terms') }}</RouterLink></template>
                    <template #refund><RouterLink :to="{ name: 'policy', params: { page: 'refund' } }" class="underline hover:text-brand-600">{{ $t('policy.titles.refund') }}</RouterLink></template>
                </i18n-t>
            </aside>
        </div>

        <ModalDialog :open="showAddressForm && !loading" :title="$t('address.new')" size="lg" @close="showAddressForm = false">
            <AddressForm :default-name="auth.user?.name" :default-phone="auth.user?.phone" @saved="onAddressSaved" @cancel="showAddressForm = false" />
        </ModalDialog>
    </div>
</template>
