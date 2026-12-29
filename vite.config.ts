import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { local } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

const fonts = 'resources/fonts';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            // The three typefaces of the portfolio, served from this app.
            fonts: [
                local('Nunito Sans', {
                    variants: [
                        {
                            src: `${fonts}/nunito-sans-v18-latin-regular.woff2`,
                            weight: 400,
                        },
                        {
                            src: `${fonts}/nunito-sans-v18-latin-500.woff2`,
                            weight: 500,
                        },
                        {
                            src: `${fonts}/nunito-sans-v18-latin-600.woff2`,
                            weight: 600,
                        },
                        {
                            src: `${fonts}/nunito-sans-v18-latin-700.woff2`,
                            weight: 700,
                        },
                    ],
                    preload: [{ weight: 400 }],
                }),
                local('Tenor Sans', {
                    variants: [
                        {
                            src: `${fonts}/tenor-sans-v20-cyrillic_latin_latin-ext-regular.woff2`,
                            weight: 400,
                        },
                    ],
                }),
                local('Libre Caslon Text', {
                    variants: [
                        {
                            src: `${fonts}/libre-caslon-text-v5-latin-regular.woff2`,
                            weight: 400,
                        },
                        {
                            src: `${fonts}/libre-caslon-text-v5-latin-italic.woff2`,
                            weight: 400,
                            style: 'italic',
                        },
                    ],
                    preload: [{ weight: 400 }],
                }),
            ],
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            'LICENSE.md',
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
