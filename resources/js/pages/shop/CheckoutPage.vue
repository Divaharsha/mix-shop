<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/components/ui/AppIcon.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import ProductImage from '@/components/shop/ProductImage.vue';
import AddressForm from '@/components/shop/AddressForm.vue';
import AddressBlock from '@/components/shop/AddressBlock.vue';
import OrderSummary from '@/components/shop/OrderSummary.vue';
import { accountApi, checkoutApi } from '@/api/services';
import { errorMessage } from '@/api/http';
import { useCart } from '@/stores/cart';
import { useAuth } from '@/stores/auth';
import { useToast } from '@/stores/toast';
import { useLocaleText } from '@/composables/useLocaleText';
import { formatMoney } from '@/utils/format';

const router = useRouter();
const { t } = useI18n();
const { tr } = useLocaleText();
const cart = useCart();
const auth = useAuth();
const toast = useToast();

const loading = ref(true);
const addresses = ref([]);
const paymentMethods = ref([]);
const addressId = ref(null);
const paymentMethod = ref('cod');
const notes = ref('');
const placing = ref(false);
const showAddressForm = ref(false);
const errors = ref({});

const selectedMethod = computed(() => paymentMethods.value.find((m) => m.method === paymentMethod.value));

onMounted(async () => {
    try {
        await cart.load();
        if (!cart.items.length) {
            router.replace({ name: 'cart' });
            return;
        }
        const [addrRes, optRes] = await Promise.all([accountApi.addresses.list(), checkoutApi.options()]);
        addresses.value = addrRes.data;
        paymentMethods.value = optRes.payment_methods;
        addressId.value = (addresses.value.find((a) => a.is_default) || addresses.value[0])?.id ?? null;
        paymentMethod.value = paymentMethods.value.find((m) => m.available)?.method ?? null;
        showAddressForm.value = !addresses.value.length;
    } catch (e) {
        toast.error(errorMessage(e));
    } finally {
        loading.value = false;
    }
});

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
    if (cart.hasIssues) errors.value.cart = t('checkout.fixCart');
    if (Object.keys(errors.value).length) {
        toast.error(Object.values(errors.value)[0]);
        return;
    }

    placing.value = true;
    try {
        const res = await checkoutApi.place({ address_id: addressId.value, payment_method: paymentMethod.value, notes: notes.value || null });
        cart.clearLocal();
        router.replace({ name: 'order-success', params: { orderNumber: res.order.order_number } });
    } catch (e) {
        const serverErrors = e.response?.data?.errors || {};
        errors.value = Object.fromEntries(Object.entries(serverErrors).map(([k, v]) => [k, Array.isArray(v) ? v.join(' ') : v]));
        toast.error(errorMessage(e));
        if (serverErrors.cart) await cart.load(); // refresh stock issues
    } finally {
        placing.value = false;
    }
}
</script>

<template>
    <div class="container-page py-8">
        <h1 class="section-title mb-6">{{ $t('checkout.title') }}</h1>
        <LoadingSpinner v-if="loading" block />

        <div v-else class="grid gap-6 lg:grid-cols-[1fr_380px]">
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
                    <div class="space-y-3">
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
                            <AppIcon :name="m.method === 'cod' ? 'cash' : 'phone'" class="mt-0.5 text-plum-600" />
                            <span>
                                <span class="block font-semibold">{{ $t(`checkout.methods.${m.method}.title`) }}</span>
                                <span class="block text-sm text-stone-500">{{ m.available ? $t(`checkout.methods.${m.method}.desc`) : m.reason }}</span>
                            </span>
                        </label>
                    </div>
                    <p v-if="errors.payment_method" class="field-error">{{ errors.payment_method }}</p>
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
                            <p class="truncate font-medium">{{ tr(item.product.name) }}</p>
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
                <button type="button" class="btn-primary mt-5 w-full py-3 text-base" :disabled="placing || !addresses.length" @click="placeOrder">
                    {{ placing ? $t('checkout.placing') : $t('checkout.placeOrder') }}
                </button>
                <p v-if="paymentMethod === 'cod'" class="mt-3 text-center text-xs text-stone-500">{{ $t('checkout.agree', { amount: cart.totals.total }) }}</p>
            </aside>
        </div>

        <ModalDialog :open="showAddressForm && !loading" :title="$t('address.new')" size="lg" @close="showAddressForm = false">
            <AddressForm :default-name="auth.user?.name" :default-phone="auth.user?.phone" @saved="onAddressSaved" @cancel="showAddressForm = false" />
        </ModalDialog>
    </div>
</template>
