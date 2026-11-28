import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,ts,js}',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Fraunces"', 'Georgia', 'serif'],
            },
            colors: {
                brand: {
                    50: '#F0FDF4',
                    100: '#DCFCE7',
                    200: '#BBF7D0',
                    300: '#86EFAC',
                    400: '#4ADE80',
                    500: '#22C55E',
                    600: '#16A34A',
                    700: '#15803D',
                    800: '#166534',
                    900: '#14532D',
                },
                // Semantic Cafien tokens remapped to the clean botanical-green & slate system
                // so every existing storefront, portal, and operations screen stays 100% cohesive.
                cafien: {
                    espresso: '#14532D',
                    roast: '#166534',
                    caramel: '#15803D',
                    'caramel-dark': '#166534',
                    cream: '#F4FBF6',
                    'cream-deep': '#DCECE2',
                    offwhite: '#FFFFFF',
                    ink: '#0F172A',
                    muted: '#475569',
                    danger: '#B42318',
                    'danger-soft': '#FEF3F2',
                    success: '#15803D',
                    'success-soft': '#F0FDF4',
                    warning: '#B45309',
                    'warning-soft': '#FFFBEB',
                },
            },
            boxShadow: {
                soft: '0 4px 14px rgba(20, 83, 45, 0.08)',
                lifted: '0 14px 32px -8px rgba(15, 23, 42, 0.12), 0 4px 12px -4px rgba(20, 83, 45, 0.06)',
                'cafien-sm': '0 1px 2px 0 rgba(15, 23, 42, 0.05)',
                'cafien-md': '0 8px 24px -6px rgba(15, 23, 42, 0.08), 0 2px 6px -2px rgba(20, 83, 45, 0.04)',
                'cafien-lg': '0 20px 44px -16px rgba(15, 23, 42, 0.16)',
            },
            borderRadius: {
                cafien: '0.875rem',
            },
        },
    },

    plugins: [forms],
};
