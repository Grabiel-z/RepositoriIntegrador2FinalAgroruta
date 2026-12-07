import path from 'path';
import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import babel from '@rolldown/plugin-babel';
import tailwindcss from '@tailwindcss/vite';
import react, { reactCompilerPreset } from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
    resolve: {
        alias: [
            {
                find: '@/routes/password/confirm',
                replacement: path.resolve(
                    import.meta.dirname,
                    'resources/js/routes/password/confirm/index.ts',
                ),
            },
            {
                find: '@/routes/two-factor/login',
                replacement: path.resolve(
                    import.meta.dirname,
                    'resources/js/stubs/two-factor-login.ts',
                ),
            },
            {
                find: '@/routes/two-factor',
                replacement: path.resolve(
                    import.meta.dirname,
                    'resources/js/stubs/two-factor.ts',
                ),
            },
            {
                find: '@/routes/verification',
                replacement: path.resolve(
                    import.meta.dirname,
                    'resources/js/stubs/verification.ts',
                ),
            },
            {
                find: '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController',
                replacement: path.resolve(
                    import.meta.dirname,
                    'resources/js/stubs/passkey-confirmation.ts',
                ),
            },
            {
                find: '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController',
                replacement: path.resolve(
                    import.meta.dirname,
                    'resources/js/stubs/passkey-registration.ts',
                ),
            },
        ],
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        inertia({ ssr: false }),
        react(),
        babel({ presets: [reactCompilerPreset()] }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
            command:
                process.env.WAYFINDER_COMMAND ??
                'php artisan wayfinder:generate',
        }),
    ],
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        hmr: {
            host: 'localhost',
        },
        watch: {
            usePolling: process.env.VITE_USE_POLLING === 'true',
            interval: 1000,
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/.git/**',
                '**/node_modules/**',
                '**/storage/**',
                '**/tests/**',
                '**/database/**',
                '**/bootstrap/cache/**',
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
