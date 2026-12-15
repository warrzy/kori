<script setup lang="ts">
import { X } from '@lucide/vue';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps<{ show: boolean; title: string; size?: 'md' | 'lg' }>();
const emit = defineEmits<{ close: [] }>();
const panel = ref<HTMLElement | null>(null);

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        emit('close');
    }
}

watch(
    () => props.show,
    async (show) => {
        if (show) {
            document.addEventListener('keydown', onKeydown);
            await nextTick();
            panel.value?.querySelector<HTMLElement>('input, select, textarea, button')?.focus();
        } else {
            document.removeEventListener('keydown', onKeydown);
        }
    },
);

onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Teleport to="body">
        <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4">
            <div
                class="absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]"
                aria-hidden="true"
                @click="emit('close')"
            />
            <div
                ref="panel"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
                class="animate-slide-up relative max-h-[90vh] w-full overflow-y-auto rounded-t-2xl bg-white shadow-xl sm:rounded-2xl"
                :class="size === 'lg' ? 'sm:max-w-2xl' : 'sm:max-w-lg'"
            >
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                    <h2 class="text-lg font-semibold text-slate-900">{{ title }}</h2>
                    <button
                        type="button"
                        class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100"
                        aria-label="Fermer"
                        @click="emit('close')"
                    >
                        <X class="size-5" />
                    </button>
                </div>
                <div class="px-5 py-4"><slot /></div>
            </div>
        </div>
    </Teleport>
</template>
