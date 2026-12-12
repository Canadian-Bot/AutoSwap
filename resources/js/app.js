import { heroSlider, registerAlpineComponents } from './alpine-components';
import { pwaInstall } from './pwa';

// Used as x-data="autoswapHeroSlider(count, intervalMs)" by the hero slider component.
window.autoswapHeroSlider = heroSlider;

// Used as x-data="pwaInstall()" by "Install the app" buttons (also registers the service worker).
window.pwaInstall = pwaInstall;

// Register the Alpine components exactly once. This bundle is a deferred module, so it normally runs
// before Livewire starts Alpine (on DOMContentLoaded). If Alpine is already on the page we register
// straight away; otherwise we wait for `alpine:init`. Either way it happens before Alpine walks the DOM.
// Pages reached with wire:navigate reuse these registrations, since the bundle is not re-executed.
let registered = false;
const register = () => {
    if (registered || !window.Alpine) return;
    registered = true;
    registerAlpineComponents(window.Alpine);
};

if (window.Alpine) {
    register();
} else {
    document.addEventListener('alpine:init', register);
}
