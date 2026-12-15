import '../css/app.css';
import './bootstrap';

// Lets Blade reference these files through Vite::asset() (fingerprinted, CDN-aware).
import.meta.glob(['../fonts/**']);

import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { ConfirmProvider } from './Components/ConfirmDialog';

const appName = import.meta.env.VITE_APP_NAME || 'Pingo';

// Sessions last 5 minutes. A form left open longer has a stale security token (HTTP 419),
// so reload to get a fresh page instead of showing a "Page expired" error.
router.on('invalid', (event) => {
    if (event.detail.response?.status === 419) {
        event.preventDefault();
        window.location.reload();
    }
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(
            <ConfirmProvider>
                <App {...props} />
            </ConfirmProvider>,
        );
    },
    progress: {
        color: 'var(--primary)',
    },
});
