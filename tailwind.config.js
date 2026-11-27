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
                sans: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Fraunces"', 'Georgia', 'serif'],
            },
            colors: {
                cafien: {
                    espresso: '#3B2418',
                    roast: '#5A3825',
                    caramel: '#B77945',
                    'caramel-dark': '#9C6234',
                    cream: '#F7F1E8',
                    'cream-deep': '#EAE0D2',
                    offwhite: '#FFFCF7',
                    ink: '#2B211B',
                    muted: '#88796D',
                    danger: '#B42318',
                    'danger-soft': '#FEF3F2',
                    success: '#166534',
                    'success-soft': '#ECFDF3',
                    warning: '#B45309',
                    'warning-soft': '#FEF3C7',
                },
            },
            boxShadow: {
                'cafien-sm': '0 1px 2px 0 rgba(59, 36, 24, 0.05)',
                'cafien-md': '0 8px 24px -6px rgba(59, 36, 24, 0.08), 0 2px 6px -2px rgba(59, 36, 24, 0.04)',
                'cafien-lg': '0 20px 44px -16px rgba(59, 36, 24, 0.16)',
            },
            borderRadius: {
                'cafien': '0.875rem',
            },
        },
    },

    plugins: [forms],
};
