import { computed } from 'vue';
import { useSettings } from '@/stores/settings';

/** Store details in the shape the policy texts expect (see content/policies.js). */
export function useStoreInfo() {
    const s = useSettings();

    return computed(() => ({
        store: s.store_name,
        legal: s.legal_name || s.store_name,
        phone: s.store_phone,
        email: s.store_email,
        address: s.store_address,
        hours: s.store_hours,
        feesEnabled: s.shipping_fees_enabled,
        fee: s.shipping_fee,
        free: s.free_shipping_threshold,
        codEnabled: s.cod_enabled,
        codMax: s.cod_max_order_value,
        codAreas: s.cod_areas,
        upiEnabled: s.upi_enabled,
        upiOnline: s.upi_driver === 'razorpay',
        upiManual: s.upi_driver === 'manual',
        grievance: s.grievance_officer,
        fssai: s.fssai_number,
        gstin: s.gstin,
    }));
}
