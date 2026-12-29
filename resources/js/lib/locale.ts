import { usePage } from '@inertiajs/vue3';
import { setUrlDefaults } from '@/wayfinder';

const ONE_YEAR_IN_SECONDS = 60 * 60 * 24 * 365;

/** The language of the page on screen, as in its address: "en", "de" or "ru". */
function currentLocale(): string {
    return usePage().props?.locale ?? document.documentElement.lang;
}

/**
 * Every page address starts with the language (/en/notes). This fills that
 * part in for all route helpers, so `index()` links to the current language.
 */
export function initializeLocale(): void {
    setUrlDefaults(() => ({ locale: currentLocale() }));
}

/**
 * Opens the page in another language with a full load, so texts and dates change together.
 */
export function switchLocale(locale: string): void {
    document.cookie = `locale=${locale}; path=/; max-age=${ONE_YEAR_IN_SECONDS}; SameSite=Lax`;

    const [, , ...rest] = window.location.pathname.split('/');

    window.location.assign(
        `/${[locale, ...rest].join('/')}${window.location.search}`,
    );
}
