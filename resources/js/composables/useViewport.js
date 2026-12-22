import { ref, onMounted, onUnmounted } from 'vue';

const isMobile = ref(typeof window !== 'undefined' ? window.innerWidth < 768 : false);
let listeners = 0;

function handleResize() {
    isMobile.value = window.innerWidth < 768;
}

export function useViewport() {
    onMounted(() => {
        if (listeners === 0 && typeof window !== 'undefined') {
            window.addEventListener('resize', handleResize, { passive: true });
            handleResize();
        }
        listeners++;
    });

    onUnmounted(() => {
        listeners = Math.max(0, listeners - 1);
        if (listeners === 0 && typeof window !== 'undefined') {
            window.removeEventListener('resize', handleResize);
        }
    });

    return { isMobile };
}
