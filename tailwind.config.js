import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                cream: {
                    50: '#FFFDF9',
                    100: '#FBF7EF',
                    200: '#F3EBDC',
                    300: '#E7DAC3',
                },
                coffee: {
                    200: '#DFCFB9',
                    300: '#C8AE92',
                    400: '#AA856B',
                    500: '#8F6452',
                    600: '#7C4834',
                    700: '#632E21',
                    800: '#4D2719',
                    900: '#3B1E14',
                    950: '#26130B',
                },
                seaweed: {
                    50: '#F0F6F2',
                    100: '#E0ECE3',
                    200: '#C0D9C8',
                    500: '#3D7E58',
                    600: '#2B6243',
                    700: '#224E35',
                    800: '#1C3F2B',
                    900: '#142F1F',
                },
                espresso: {
                    600: '#543A2C',
                    700: '#3D291F',
                    800: '#2B1D16',
                    900: '#211611',
                    950: '#160E0A',
                },
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                serif: ['"Cormorant Garamond"', ...defaultTheme.fontFamily.serif],
            },
        },
    },

    plugins: [forms],
};
