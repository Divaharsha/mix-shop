import { reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { errorMessage } from '@/api/http';
import { useToast } from '@/stores/toast';

/**
 * Paginated + filterable list bound to the URL query string.
 * Reused by every admin listing page.
 *
 *   const list = useResourceList(adminApi.orders, { status: '', search: '' });
 */
export function useResourceList(resource, defaultFilters = {}) {
    const route = useRoute();
    const router = useRouter();
    const toast = useToast();

    const filters = reactive({ ...defaultFilters });
    const items = ref([]);
    const meta = ref(null);
    const loading = ref(true);

    const syncFromQuery = () => {
        Object.keys(defaultFilters).forEach((k) => { filters[k] = route.query[k] ?? defaultFilters[k]; });
    };

    async function load() {
        loading.value = true;
        try {
            const params = Object.fromEntries(Object.entries({ ...route.query }).filter(([, v]) => v !== '' && v != null));
            const res = await resource.list(params);
            items.value = res.data;
            meta.value = res.meta ?? null;
        } catch (e) {
            toast.error(errorMessage(e));
        } finally {
            loading.value = false;
        }
    }

    function apply(extra = {}) {
        const query = { ...filters, ...extra };
        Object.keys(query).forEach((k) => (query[k] === '' || query[k] == null) && delete query[k]);
        router.push({ query });
    }

    const goTo = (page) => apply({ page });

    const routeName = route.name;
    watch(() => route.query, () => {
        if (route.name !== routeName) return; // navigating away
        syncFromQuery();
        load();
    }, { immediate: true });

    return reactive({ filters, items, meta, loading, load, apply, goTo });
}
