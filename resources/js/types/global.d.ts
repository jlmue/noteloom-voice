import type { Directive } from 'vue';
import type { Auth } from '@/types/auth';
import type { FlashToast } from '@/types/ui';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        flashDataType: {
            toast?: FlashToast;
        };
        sharedPageProps: {
            name: string;
            auth: Auth;
            /** The language of the page, as in its address. */
            locale: string;
            /** Every language of the app with its own name, for the language menu. */
            locales: Record<string, string>;
            /** The texts of the current language, keyed by their English wording. */
            translations: Record<string, string>;
            /** Days around today (YYYY-MM-DD) on which an open task is due. */
            openDueDates: string[];
            voice: {
                maxRecordingSeconds: number;
                maxUploadKilobytes: number;
            };
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
