/*
 * Installable app (PWA): registers the service worker (public/sw.js) and powers "Install the app" buttons.
 *
 * <div x-data="pwaInstall()">
 *   <button x-show="canInstall" x-on:click="install()">Install</button>      Android / desktop Chrome, Edge
 *   <p x-show="isIos && ! installed">Tap Share → Add to Home Screen</p>     iPhone / iPad Safari
 * </div>
 */
let deferredPrompt = null;
const listeners = new Set();
const notify = () => listeners.forEach((fn) => fn());

const isStandalone = () =>
    window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true;

if ('serviceWorker' in navigator && (location.protocol === 'https:' || ['localhost', '127.0.0.1'].includes(location.hostname))) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => { /* the site works without it */ });
    });
}

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault(); // show our own button instead of the browser mini-infobar
    deferredPrompt = event;
    notify();
});

window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    notify();
});

export function pwaInstall() {
    return {
        canInstall: false,
        installed: isStandalone(),
        isIos: /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream,

        init() {
            const sync = () => {
                this.canInstall = !!deferredPrompt;
                this.installed = isStandalone();
            };
            sync();
            listeners.add(sync);
        },

        async install() {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            await deferredPrompt.userChoice.catch(() => null);
            deferredPrompt = null;
            notify();
        },
    };
}
