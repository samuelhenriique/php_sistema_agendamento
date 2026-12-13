// Painel como app: instalação (PWA) e notificações de novo agendamento (Web Push).
const toKey = (base64) => {
    const pad = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
};

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

const post = (url, body) => fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
    body: JSON.stringify(body ?? {}),
});

let deferredPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    window.dispatchEvent(new CustomEvent('admin-installable'));
});

export function registerAdminWorker() {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/painel-sw.js', { scope: '/admin' }).catch(() => {});
    }
}

export default (config) => ({
    ready: false,
    always: !!config.always,
    dismissed: localStorage.getItem('admin-app-card') === 'hidden',
    supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
    subscribed: false,
    busy: false,
    error: '',
    canInstall: !!deferredPrompt,
    ios: /iphone|ipad|ipod/i.test(navigator.userAgent),
    standalone: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,

    async init() {
        window.addEventListener('admin-installable', () => { this.canInstall = true; });
        if (this.supported) {
            const reg = await navigator.serviceWorker.getRegistration('/admin');
            const sub = reg ? await reg.pushManager.getSubscription() : null;
            this.subscribed = !!sub && Notification.permission === 'granted';
        }
        this.ready = true;
    },

    dismiss() {
        localStorage.setItem('admin-app-card', 'hidden');
        this.dismissed = true;
    },

    async install() {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        this.canInstall = false;
    },

    async enable() {
        this.error = '';
        this.busy = true;
        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                this.error = 'As notificações foram bloqueadas. Libere nas configurações do navegador para este site.';
                return;
            }
            const reg = await navigator.serviceWorker.register('/painel-sw.js', { scope: '/admin' });
            await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toKey(config.key) });
            const res = await post(config.subscribe, { ...sub.toJSON(), device: navigator.userAgent.slice(0, 120) });
            if (!res.ok) throw new Error();
            this.subscribed = true;
            post(config.test);
        } catch (e) {
            this.error = 'Não foi possível ativar neste aparelho. Tente de novo em instantes.';
        } finally {
            this.busy = false;
        }
    },

    async testPush() {
        const res = await post(config.test);
        const { sent } = await res.json().catch(() => ({ sent: 0 }));
        this.error = sent ? '' : 'O teste não chegou. Desligue e ligue os avisos de novo.';
    },

    async disable() {
        const reg = await navigator.serviceWorker.getRegistration('/admin');
        const sub = reg ? await reg.pushManager.getSubscription() : null;
        if (sub) {
            await post(config.unsubscribe, { endpoint: sub.endpoint });
            await sub.unsubscribe();
        }
        this.subscribed = false;
    },
});
