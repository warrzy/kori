<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types';

defineProps<{ links: PaginationLink[]; from: number | null; to: number | null; total: number }>();

function label(raw: string): string {
    return raw.replace('&laquo;', '«').replace('&raquo;', '»');
}
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="flex flex-col items-center justify-between gap-3 pt-4 sm:flex-row"
        aria-label="Pagination"
    >
        <p class="text-sm text-slate-500">{{ from }}–{{ to }} sur {{ total }}</p>
        <div class="flex flex-wrap gap-1">
            <template v-for="(link, index) in links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                    class="rounded-md px-3 py-1.5 text-sm"
                    :class="link.active ? 'bg-brand-700 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    >{{ label(link.label) }}</Link
                >
                <span v-else class="px-3 py-1.5 text-sm text-slate-300">{{ label(link.label) }}</span>
            </template>
        </div>
    </nav>
</template>
