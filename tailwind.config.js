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
                logo: ['Sora', 'Poppins', 'Arial', ...defaultTheme.fontFamily.sans],
            },
            // Palet dari logo Roda Lokal: Aspal (navy) + Jingga (aksen), latar Warm White.
            colors: {
                brand: { DEFAULT: '#16324F', dark: '#0F2540', deep: '#0D1F33', soft: '#E7EDF4', tint: '#D6DEE8' },
                mint: '#F7F6F2',
                ink: '#141B26',
                muted: '#64748B',
                line: '#E2E8F0',
                accent: { DEFAULT: '#F26B1D', dark: '#C2410C' },
            },
            boxShadow: {
                soft: '0 1px 2px rgba(20,27,38,.05), 0 6px 20px rgba(20,27,38,.07)',
            },
        },
    },
    plugins: [forms],
};
