import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Brand colors are CSS variables (space separated RGB triplets) set per
 * tenant at render time, so one compiled stylesheet serves every tenant.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: 'rgb(var(--brand-primary) / <alpha-value>)',
                accent: 'rgb(var(--brand-accent) / <alpha-value>)',
            },
        },
    },
    plugins: [forms],
};
