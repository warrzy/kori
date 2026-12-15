import { onMounted, onUnmounted, ref } from 'vue';

/** Indicateur réseau navigateur (PWA / hors ligne). */
export function useNetwork() {
    const online = ref(typeof navigator === 'undefined' ? true : navigator.onLine);

    function sync(): void {
        online.value = navigator.onLine;
    }

    onMounted(() => {
        window.addEventListener('online', sync);
        window.addEventListener('offline', sync);
        sync();
    });

    onUnmounted(() => {
        window.removeEventListener('online', sync);
        window.removeEventListener('offline', sync);
    });

    return { online };
}
