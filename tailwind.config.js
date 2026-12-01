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
                brand: { DEFAULT: '#16324F', dark: '#0F2540', deep: '#0D1F33', soft: '#E8EEF5', tint: '#D6DEE8' },
                mint: '#F7F6F2',
                ink: '#141B26',
                muted: '#5A6A7F',
                line: { DEFAULT: '#E4E1DA', strong: '#D5D1C8' },
                sand: '#EAE8E2',
                accent: { DEFAULT: '#F26B1D', dark: '#C2410C', light: '#FDBA8C' },
            },
            boxShadow: {
                soft: '0 1px 3px rgba(20,27,38,.15)',
                card: '0 1px 3px rgba(20,27,38,.15)',
                float: '0 4px 12px rgba(13,31,51,.2)',
                hero: '0 16px 40px rgba(13,31,51,.25)',
                bar: '0 -6px 20px rgba(20,27,38,.06)',
            },
        },
    },
    plugins: [forms],
};
