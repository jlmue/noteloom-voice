/**
 * Registers public/sw.js, which makes the app installable; only in a build, as Vite's dev server serves changing files.
 */
export function registerServiceWorker(): void {
    if (!import.meta.env.PROD || !('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        void navigator.serviceWorker.register('/sw.js');
    });
}
