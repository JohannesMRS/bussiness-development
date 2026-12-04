import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** URBANRA tokens live in resources/css/app.css; this file only maps them to Tailwind names (docs/design-system). */
const token = (name) => `rgb(var(--${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Manrope', ...defaultTheme.fontFamily.sans],
                heading: ['Archivo', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                background: token('background'),
                foreground: token('foreground'),
                card: { DEFAULT: token('card'), foreground: token('card-foreground') },
                popover: { DEFAULT: token('popover'), foreground: token('popover-foreground') },
                primary: { DEFAULT: token('primary'), foreground: token('primary-foreground') },
                secondary: { DEFAULT: token('secondary'), foreground: token('secondary-foreground') },
                muted: { DEFAULT: token('muted'), foreground: token('muted-foreground') },
                accent: { DEFAULT: token('accent'), foreground: token('accent-foreground') },
                destructive: { DEFAULT: token('destructive'), foreground: token('destructive-foreground') },
                success: { DEFAULT: token('success'), foreground: token('success-foreground') },
                border: token('border'),
                input: token('input'),
                ring: token('ring'),
                asphalt: token('asphalt'),
                'warm-white': token('warm-white'),
                lime: token('lime'),
                graphite: token('graphite'),
                signal: token('signal'),
            },
            borderRadius: {
                sm: 'calc(var(--radius) * 0.6)',
                md: 'calc(var(--radius) * 0.8)',
                lg: 'var(--radius)',
                xl: 'calc(var(--radius) * 1.4)',
            },
            boxShadow: {
                popover: '0 8px 24px -12px rgb(15 17 16 / 0.25)',
            },
        },
    },

    plugins: [forms],
};
