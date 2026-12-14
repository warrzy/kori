import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Dates affichées dans le fuseau de l'entreprise (R-GEN-04). */
export function useFormat() {
    const page = usePage();
    const timeZone = computed(() => page.props.auth.company?.timezone ?? 'Africa/Abidjan');

    function dateTime(iso: string | null | undefined): string {
        if (!iso) {
            return '—';
        }
        return new Intl.DateTimeFormat('fr-FR', {
            dateStyle: 'short',
            timeStyle: 'short',
            timeZone: timeZone.value,
        }).format(new Date(iso));
    }

    function date(iso: string | null | undefined): string {
        if (!iso) {
            return '—';
        }
        return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'short', timeZone: timeZone.value }).format(new Date(iso));
    }

    return { dateTime, date };
}
