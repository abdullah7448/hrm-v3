import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// One calm brand colour (deep teal). The old blue / indigo / violet / purple utilities are
// mapped onto it so every page shares the same accent instead of a rainbow of blues.
const brand = {
    50: '#f0f9f6',
    100: '#d9f0e8',
    200: '#b5e0d2',
    300: '#85c9b5',
    400: '#55ab94',
    500: '#358f79',
    600: '#267462',
    700: '#215e51',
    800: '#1e4c43',
    900: '#1b3f38',
    950: '#0d2420',
};

// Neutral, slightly warm grey (replaces Tailwind's blue-tinted gray).
const neutral = {
    50: '#fafaf9',
    100: '#f4f4f3',
    200: '#e7e6e4',
    300: '#d6d4d1',
    400: '#a8a5a0',
    500: '#78756f',
    600: '#5c5954',
    700: '#46443f',
    800: '#2c2b28',
    900: '#1c1b19',
    950: '#0e0e0d',
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand,
                gray: neutral,
                slate: neutral,
                zinc: neutral,
                blue: brand,
                indigo: brand,
                violet: brand,
                purple: brand,
            },
            boxShadow: {
                xs: '0 1px 2px 0 rgb(28 27 25 / 0.05)',
            },
        },
    },

    plugins: [forms],
};
