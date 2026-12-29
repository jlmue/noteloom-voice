import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Translates interface texts: the English wording is the key, `t('Edit “:title”', { title })`.
 */
export function useTranslation() {
    const page = usePage();

    function t(
        text: string,
        replacements: Record<string, string | number> = {},
    ): string {
        let translated = page.props.translations[text] ?? text;

        for (const [name, value] of Object.entries(replacements)) {
            translated = translated.replaceAll(`:${name}`, String(value));
        }

        return translated;
    }

    return { t, locale: computed(() => page.props.locale) };
}
