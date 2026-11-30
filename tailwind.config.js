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
                sans: ['Poppins', 'Arial', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: { DEFAULT: '#0B7A5C', dark: '#075A44', deep: '#08402F', soft: '#E2F3ED', tint: '#D3EBE1' },
                mint: '#F1F8F5',
                ink: '#0F2A22',
                muted: '#64748B',
                line: '#E2E8F0',
                accent: '#F2A516',
            },
            boxShadow: {
                soft: '0 1px 2px rgba(15,42,34,.05), 0 6px 20px rgba(15,42,34,.06)',
            },
        },
    },
    plugins: [forms],
};
