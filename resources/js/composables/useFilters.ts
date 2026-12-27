import { router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { reactive } from 'vue';

/** Search and filter values that reload the page as they change. */
export function useFilters<T extends Record<string, string>>(
    url: string,
    initial: T,
) {
    const filters = reactive({ ...initial }) as T;

    watchDebounced(
        () => ({ ...filters }),
        (values) =>
            router.get(
                url,
                Object.fromEntries(
                    Object.entries(values).filter(([, value]) => value.trim()),
                ),
                { preserveState: true, preserveScroll: true, replace: true },
            ),
        { debounce: 300 },
    );

    return filters;
}
