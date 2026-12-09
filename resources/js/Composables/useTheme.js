import { ref, onMounted } from 'vue';

const isDark = ref(false);
let initialized = false;

function applyTheme(dark) {
    if (typeof document === 'undefined') return;
    document.documentElement.classList.toggle('dark', dark);
    try {
        localStorage.setItem('laz-theme', dark ? 'dark' : 'light');
    } catch {
        // Ignore storage errors
    }
}

export function useTheme() {
    onMounted(() => {
        if (initialized) return;
        initialized = true;
        try {
            const saved = localStorage.getItem('laz-theme');
            if (saved === 'dark') {
                isDark.value = true;
            } else if (saved === 'light') {
                isDark.value = false;
            } else {
                isDark.value = window.matchMedia?.('(prefers-color-scheme: dark)').matches || false;
            }
        } catch {
            isDark.value = false;
        }
        applyTheme(isDark.value);
    });

    function toggleTheme() {
        isDark.value = !isDark.value;
        applyTheme(isDark.value);
    }

    return {
        isDark,
        toggleTheme,
    };
}
