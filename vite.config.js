import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.jsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    build: {
        rolldownOptions: {
            output: {
                // Framework code changes rarely, so it gets its own long-cached file instead of being
                // downloaded again whenever the app's own code changes.
                codeSplitting: {
                    groups: [{ name: 'vendor', test: /node_modules/ }],
                },
            },
        },
    },
});
