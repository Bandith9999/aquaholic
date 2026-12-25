import '../css/app.css';
import '../css/admin.css';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

// window.AQUA_TR comes from public/assets/js/i18n.js (English / Khmer)
const translate = text => (window.AQUA_TR ? window.AQUA_TR(text) || text : text);

createInertiaApp({
    title: title => translate(title || 'Aquaholic Swim Club'),
    // each page loads on demand, so visitors never download the dashboard code
    resolve: name => {
        const pages = import.meta.glob('./pages/**/*.jsx');
        const page = pages[`./pages/${name}.jsx`];
        if (!page) throw new Error(`Page not found: ${name}`);
        return page();
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: { color: '#29b6f6' },
});
