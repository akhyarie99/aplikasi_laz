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
    const isSecureOrigin = computed(() => (typeof window !== 'undefined' ? Boolean(window.isSecureContext) : true));

    const canInstall = computed(() => {
        return !isInstalled.value;
    });

    async function saveSubscriptionToServer(sub) {
        const json = sub.toJSON();
        if (!json?.endpoint || !json?.keys) return null;

        const res = await axios.post(route('push.subscribe'), {
            endpoint: json.endpoint,
            keys: json.keys,
            content_encoding: 'aes128gcm',
        });

        try {
            sessionStorage.setItem('laz_push_synced_ep', json.endpoint);
            if (res.data?.donor_id) {
                sessionStorage.setItem('laz_push_bound_key', `${res.data.donor_id}:${json.endpoint}`);
            }
        } catch {}

        return res.data;
    }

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
            let sub = await reg.pushManager.getSubscription();

            // Auto-resubscribe silently whenever browser notification permission is still 'granted'
            if (!sub && webpushEnabled.value && Notification.permission === 'granted') {
                try {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(page.props.webpush.public_key),
                    });
                    await saveSubscriptionToServer(sub);
                } catch {
                    // Browser or VAPID rejected silent re-subscribe
                }
            }

            isPushSubscribed.value = Boolean(sub);

            if (sub?.endpoint) {
                const alreadySynced = sessionStorage.getItem('laz_push_synced_ep') === sub.endpoint;
                if (!alreadySynced && webpushEnabled.value) {
                    await saveSubscriptionToServer(sub);
                } else {
                    await bindDonorEndpoint(sub.endpoint);
                }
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

        if (!deferredPrompt.value && window.__lazDeferredPrompt) {
            deferredPrompt.value = window.__lazDeferredPrompt;
        }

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
                window.__lazDeferredPrompt = e;
                deferredPrompt.value = e;
            });
            window.addEventListener('laz:installpromptready', () => {
                if (window.__lazDeferredPrompt) {
                    deferredPrompt.value = window.__lazDeferredPrompt;
                }
            });
            window.addEventListener('appinstalled', () => {
                isInstalled.value = true;
                onboardingOpen.value = false;
                installGuideStepOpen.value = false;
                deferredPrompt.value = null;
                window.__lazDeferredPrompt = null;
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
            await enablePush().catch(() => {});
        }

        const nativePrompt = deferredPrompt.value || (typeof window !== 'undefined' ? window.__lazDeferredPrompt : null);
        if (nativePrompt) {
            nativePrompt.prompt();
            const choice = await nativePrompt.userChoice;
            if (choice?.outcome === 'accepted') {
                isInstalled.value = true;
                onboardingOpen.value = false;
                localStorage.setItem('laz_pwa_installed_ack', '1');
            }
            deferredPrompt.value = null;
            if (typeof window !== 'undefined') window.__lazDeferredPrompt = null;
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

    async function subscribeBrowserPush(reg) {
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            pushError.value = permission === 'denied'
                ? 'Izin notifikasi diblokir browser. Klik ikon gembok/setelan di bilah alamat untuk mengizinkan Notifikasi.'
                : 'Izin notifikasi belum disetujui.';
            return false;
        }

        const sub = await reg.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(page.props.webpush.public_key),
        });

        await saveSubscriptionToServer(sub);
        isPushSubscribed.value = true;
        return true;
    }

    async function enablePush() {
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
                await saveSubscriptionToServer(existing);
                isPushSubscribed.value = true;
                return true;
            }

            return await subscribeBrowserPush(reg);
        } catch (err) {
            pushError.value = err?.response?.data?.message || err?.message || 'Gagal mengaktifkan push notifikasi.';
            return false;
        } finally {
            pushBusy.value = false;
        }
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
                    sessionStorage.removeItem('laz_push_synced_ep');
                } catch {}
                isPushSubscribed.value = false;
                return false;
            }

            return await subscribeBrowserPush(reg);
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
        isSecureOrigin,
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
        enablePush,
        togglePush,
    };
}
