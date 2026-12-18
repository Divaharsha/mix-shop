import { computed } from 'vue';
import { useSettings } from '@/stores/settings';

const telHref = (phone) => `tel:${String(phone).replace(/[^\d+]/g, '')}`;

/** Phone numbers, WhatsApp and social links from Admin → Settings; empty values are left out. */
export function useContacts() {
    const s = useSettings();

    const phones = computed(() => [s.store_phone, s.store_phone_2].filter((p) => p && String(p).trim()).map((p) => ({ label: p, href: telHref(p) })));

    const whatsapp = computed(() => {
        const digits = String(s.whatsapp_number || '').replace(/\D/g, '');
        if (digits.length < 10) return null;
        const full = digits.length === 10 ? `91${digits}` : digits;
        const shown = full.startsWith('91') && full.length === 12 ? `+91 ${full.slice(2, 7)} ${full.slice(7)}` : `+${full}`;
        return { label: shown, href: `https://wa.me/${full}` };
    });

    /** Order = order of the icons on the site. */
    const socials = computed(() => [
        { key: 'instagram', name: 'Instagram', url: s.social_instagram },
        { key: 'youtube', name: 'YouTube', url: s.social_youtube },
        { key: 'facebook', name: 'Facebook', url: s.social_facebook },
        { key: 'linkedin', name: 'LinkedIn', url: s.social_linkedin },
        { key: 'x', name: 'X (Twitter)', url: s.social_x },
    ].filter((n) => n.url));

    return { phones, whatsapp, socials };
}
