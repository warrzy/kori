<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    session: { uuid: string; reference: string; status: string };
    type: 'x' | 'z';
    width: number;
    preview: string[];
    escpos: string;
    can: { reprint: boolean };
}>();

const form = useForm({
    width: String(props.width),
    duplicate: false,
});

const title = computed(() => (props.type === 'x' ? 'Rapport X' : 'Rapport Z'));

function changeWidth(width: 58 | 80): void {
    router.get(route('hardware.reports.show', props.session.uuid), { width }, { preserveState: true, replace: true });
}

function print(duplicate = false): void {
    form.duplicate = duplicate;
    form.width = String(props.width);
    form.post(route('hardware.reports.print', props.session.uuid), { preserveScroll: true });
}

function downloadEscpos(): void {
    const binary = atob(props.escpos);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }
    const blob = new Blob([bytes], { type: 'application/octet-stream' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `rapport-${props.type}-${props.session.reference}-${props.width}mm.bin`;
    a.click();
    URL.revokeObjectURL(url);
}
</script>

<template>
    <AppLayout :title="title">
        <PageHeader
            :title="title"
            :subtitle="`Session ${session.reference} · aperçu virtuel ${width} mm — aucune imprimante réelle n’est requise.`"
        >
            <template #actions>
                <AppButton variant="secondary" :href="route('cash.sessions.show', session.uuid)">Session</AppButton>
            </template>
        </PageHeader>

        <div class="mb-4 flex flex-wrap gap-2">
            <AppButton size="sm" :variant="width === 80 ? 'primary' : 'secondary'" @click="changeWidth(80)"
                >80 mm</AppButton
            >
            <AppButton size="sm" :variant="width === 58 ? 'primary' : 'secondary'" @click="changeWidth(58)"
                >58 mm</AppButton
            >
            <AppButton size="sm" :loading="form.processing" @click="print(false)">Imprimer (virtuel)</AppButton>
            <AppButton v-if="can.reprint" size="sm" variant="secondary" :loading="form.processing" @click="print(true)"
                >Réimprimer (duplicata)</AppButton
            >
            <AppButton size="sm" variant="ghost" @click="downloadEscpos">Télécharger ESC/POS</AppButton>
        </div>

        <AppCard title="Aperçu">
            <pre
                class="overflow-x-auto rounded-lg bg-slate-900 p-4 font-mono text-xs leading-relaxed whitespace-pre text-emerald-100"
                >{{ preview.join('\n') }}</pre>
        </AppCard>
    </AppLayout>
</template>
