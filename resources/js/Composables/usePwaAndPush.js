import { ref, computed, onMounted, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

const deferredPrompt = ref(null);
const isInstalled = ref(false);
const isPushSubscribed = ref(false);
const pushBusy = ref(false);
const iosGuideOpen = ref(false);
const onboardingOpen = ref(false);
const installGuideStepOpen = ref(false);
const onboardingSnoozed = ref(false);
const pushError = ref('');

let listenersAttached = false;
let onboardingTimer = null;

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

function getDeviceUuid() {
    try {
        let id = localStorage.getItem('laz_device_uuid');
        if (!id) {
            id = (crypto?.randomUUID ? crypto.randomUUID() : `dev-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`);
            localStorage.setItem('laz_device_uuid', id);
        }
        return id;
    } catch {
        return `dev-${Date.now()}`;
    }
}

function detectPlatformAndBrowser() {
    const ua = navigator.userAgent || '';
    let platform = 'Lainnya';
    if (/android/i.test(ua)) platform = 'Android';
    else if (/iphone|ipad|ipod/i.test(ua)) platform = 'iOS';
    else if (/windows/i.test(ua)) platform = 'Windows';
    else if (/macintosh|mac os x/i.test(ua)) platform = 'macOS';
    else if (/linux/i.test(ua)) platform = 'Linux';

    let browser = 'Lainnya';
    if (/edg\//i.test(ua)) browser = 'Edge';
    else if (/chrome|crios/i.test(ua)) browser = 'Chrome';
    else if (/firefox|fxios/i.test(ua)) browser = 'Firefox';
    else if (/safari/i.test(ua)) browser = 'Safari';

    return { platform, browser };
}

function reportInstall(source = 'standalone') {
    try {
        const flagKey = `laz_install_ping_${source}`;
        if (source === 'standalone' && sessionStorage.getItem(flagKey)) {
            return;
        }
        sessionStorage.setItem(flagKey, '1');
        const { platform, browser } = detectPlatformAndBrowser();
        axios.post('/api/pwa/track-install', {
            device_uuid: getDeviceUuid(),
            platform,
            browser,
            install_source: source,
        }).catch(() => {});
    } catch {
        // Ignore telemetry errors
    }
}

export function usePwaAndPush() {
    const page = usePage();

    const webpushEnabled = computed(() => Boolean(page.props.webpush?.enabled && page.props.webpush?.public_key));
    const pushSupported = computed(() =>
        typeof window !== 'undefined' &&
        'serviceWorker' in navigator &&
        'PushManager' in window &&
        'Notification' in window
    );

    const isIos = computed(() => {
        if (typeof navigator === 'undefined') return false;
        return /iphone|ipad|ipod/i.test(navigator.userAgent);
    });

    const browserPlatform = computed(() => {
        if (typeof navigator === 'undefined') return 'desktop';
        const ua = navigator.userAgent || '';
        if (/iphone|ipad|ipod/i.test(ua)) return 'ios';
        if (/android/i.test(ua)) return 'android';
        return 'desktop';
    });

    const hasNativePrompt = computed(() => Boolean(deferredPrompt.value));

    const canInstall = computed(() => {
        return !isInstalled.value;
    });

    async function bindDonorEndpoint(endpoint) {
        const donorId = page.props.auth?.donor?.id;
        if (!donorId || !endpoint) return;
        const cacheKey = `${donorId}:${endpoint}`;
        try {
            if (sessionStorage.getItem('laz_push_bound_key') === cacheKey) {
                return;
            }
            const res = await axios.post(route('push.bind-donor'), { endpoint });
            if (res.data?.status === 'bound') {
                sessionStorage.setItem('laz_push_bound_key', cacheKey);
            }
        } catch {
            // Ignore binding errors silently
        }
    }

    async function syncSubscriptionState() {
        if (!pushSupported.value) return;
        try {
            const reg = await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.getSubscription();
            isPushSubscribed.value = Boolean(sub);
            if (sub?.endpoint) {
                await bindDonorEndpoint(sub.endpoint);
            }
        } catch {
            // Ignore service worker readiness errors
        }
    }

    watch(
        () => page.props.auth?.donor?.id,
        (newDonorId) => {
            if (newDonorId) {
                syncSubscriptionState();
            }
        }
    );

    onMounted(() => {
        if (typeof window === 'undefined') return;

        isInstalled.value =
            window.matchMedia?.('(display-mode: standalone)').matches ||
            window.navigator.standalone === true ||
            localStorage.getItem('laz_pwa_installed_ack') === '1';

        if (isInstalled.value) {
            reportInstall('standalone');
        } else {
            const snoozeUntil = Number(localStorage.getItem('laz_pwa_onboarding_snooze_until') || '0');
            onboardingSnoozed.value = Date.now() < snoozeUntil;

            if (!onboardingSnoozed.value && !onboardingTimer) {
                onboardingTimer = setTimeout(() => {
                    if (!isInstalled.value) {
                        onboardingOpen.value = true;
                    }
                }, 1200);
            }
        }

        if (!listenersAttached) {
            listenersAttached = true;
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt.value = e;
            });
            window.addEventListener('appinstalled', () => {
                isInstalled.value = true;
                onboardingOpen.value = false;
                installGuideStepOpen.value = false;
                deferredPrompt.value = null;
                localStorage.setItem('laz_pwa_installed_ack', '1');
                reportInstall('appinstalled');
            });
        }

        syncSubscriptionState();
    });

    function openOnboarding() {
        installGuideStepOpen.value = false;
        onboardingOpen.value = true;
    }

    function snoozeOnboarding(hours = 12) {
        onboardingOpen.value = false;
        installGuideStepOpen.value = false;
        onboardingSnoozed.value = true;
        try {
            localStorage.setItem('laz_pwa_onboarding_snooze_until', String(Date.now() + hours * 3600 * 1000));
        } catch {
            // Ignore storage errors
        }
    }

    async function promptInstall(withPushSubscription = false) {
        if (withPushSubscription && pushSupported.value && webpushEnabled.value && !isPushSubscribed.value) {
            await togglePush().catch(() => {});
        }

        if (deferredPrompt.value) {
            deferredPrompt.value.prompt();
            const choice = await deferredPrompt.value.userChoice;
            if (choice?.outcome === 'accepted') {
                isInstalled.value = true;
                onboardingOpen.value = false;
                localStorage.setItem('laz_pwa_installed_ack', '1');
            }
            deferredPrompt.value = null;
            return;
        }

        if (isIos.value) {
            iosGuideOpen.value = true;
            onboardingOpen.value = true;
            installGuideStepOpen.value = true;
            return;
        }

        // Open tailored visual guide inside modal for browsers before heuristic triggers
        onboardingOpen.value = true;
        installGuideStepOpen.value = true;
    }

    async function togglePush() {
        pushError.value = '';
        if (!pushSupported.value || !webpushEnabled.value) {
            pushError.value = 'Browser atau konfigurasi VAPID belum mendukung Web Push.';
            return false;
        }

        pushBusy.value = true;
        try {
            const reg = await navigator.serviceWorker.ready;
            const existing = await reg.pushManager.getSubscription();

            if (existing) {
                await axios.post(route('push.unsubscribe'), { endpoint: existing.endpoint });
                await existing.unsubscribe();
                try {
                    sessionStorage.removeItem('laz_push_bound_key');
                } catch {}
                isPushSubscribed.value = false;
                return false;
            }

            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                pushError.value = 'Izin notifikasi ditolak oleh browser.';
                return false;
            }

            const sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(page.props.webpush.public_key),
            });

            const json = sub.toJSON();
            const res = await axios.post(route('push.subscribe'), {
                endpoint: json.endpoint,
                keys: json.keys,
                content_encoding: 'aes128gcm',
            });

            if (res.data?.donor_id && json.endpoint) {
                try {
                    sessionStorage.setItem('laz_push_bound_key', `${res.data.donor_id}:${json.endpoint}`);
                } catch {}
            }

            isPushSubscribed.value = true;
            return true;
        } catch (err) {
            pushError.value = err?.response?.data?.message || err?.message || 'Gagal mengaktifkan push notifikasi.';
            return false;
        } finally {
            pushBusy.value = false;
        }
    }

    return {
        canInstall,
        hasNativePrompt,
        browserPlatform,
        isInstalled,
        isIos,
        iosGuideOpen,
        onboardingOpen,
        installGuideStepOpen,
        onboardingSnoozed,
        openOnboarding,
        snoozeOnboarding,
        promptInstall,
        pushSupported,
        webpushEnabled,
        isPushSubscribed,
        pushBusy,
        pushError,
        togglePush,
    };
}
