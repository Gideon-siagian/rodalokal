import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'Arial', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: { DEFAULT: '#0B7A5C', dark: '#086148', soft: '#E2F3ED' },
                ink: '#18222C',
                muted: '#5E6B77',
                line: '#E0E6EB',
                accent: '#F2A516',
            },
            boxShadow: {
                soft: '0 1px 2px rgba(16,30,40,.06), 0 4px 16px rgba(16,30,40,.06)',
            },
        },
    },
    plugins: [forms],
};
