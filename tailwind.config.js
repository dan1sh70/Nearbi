import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                'fk-blue': '#2874F0',
                'fk-blue-dark': '#1E5BC6',
                'fk-orange': '#FB641B',
                'fk-green': '#388E3C',
                'fk-ink': '#212121',
                'fk-muted': '#878787',
                'fk-border': '#E0E0E0',
                'fk-bg': '#F1F3F6',
            },
        },
    },
    plugins: [forms],
};
