<script setup lang="ts">
import { iconPaths, type IconName } from './icons';

defineProps<{ name: IconName; class?: string }>();
</script>

<template>
    <svg
        :class="$props.class ?? 'size-5'"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path :d="iconPaths[name]" />
    </svg>
</template>
