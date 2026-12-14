<script setup lang="ts">
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import type { CashSessionStatus } from '@/types/cash';

defineProps<{ status: CashSessionStatus; label: string }>();

const tones = { open: 'info', closed: 'warning', validated: 'success' } as const;
</script>

<template>
    <StatusBadge :tone="tones[status]" :label="label" />
</template>
