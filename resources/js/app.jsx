import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import AdminLayout from '@/layouts/AdminLayout';
import AuthLayout from '@/layouts/AuthLayout';
import SiteLayout from '@/layouts/SiteLayout';

const appName = import.meta.env.VITE_APP_NAME || 'AtmosMonitor';

/** Default layout by page namespace; a page may override via `Page.layout`. */
function layoutFor(name) {
    if (name.startsWith('Admin/Auth/')) return AuthLayout;
    if (name.startsWith('Admin/')) return AdminLayout;
    return SiteLayout;
}

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob('./pages/**/*.jsx', { eager: true });
        const page = pages[`./pages/${name}.jsx`];

        if (!page) {
            throw new Error(`Inertia page not found: ${name}`);
        }

        const Layout = layoutFor(name);
        page.default.layout ??= (content) => <Layout>{content}</Layout>;

        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#0ea5e9',
    },
});
