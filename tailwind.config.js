import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/**
 * Petra design tokens.
 *
 * A dignified, warm palette for an elder-care NGO: deep pine green as the
 * single brand colour, a clay accent used sparingly, and warm stone-based
 * neutrals. Semantic colours are reserved for status meaning only.
 * Type: Fraunces (display serif, warmth + dignity) over Inter (UI, tabular
 * figures for money). Spacing rides Tailwind's 4px base on an 8px rhythm;
 * radii and shadows stay restrained — borders do the structural work.
 */

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['Fraunces', 'Georgia', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                // Brand — deep pine. Muted and serious; never neon.
                brand: {
                    50: '#f3f8f5',
                    100: '#dfeee6',
                    200: '#c1dccd',
                    300: '#96c2ac',
                    400: '#68a287',
                    500: '#468568',
                    600: '#346a53',
                    700: '#2a5544',
                    800: '#244438',
                    900: '#1e392f',
                    950: '#0f201a',
                },
                // Clay accent — Tanzanian earth. Highlights only, never walls of it.
                clay: {
                    50: '#fbf6f1',
                    100: '#f5e9dd',
                    200: '#ead0b9',
                    300: '#dcb28e',
                    400: '#cd8f61',
                    500: '#c17643',
                    600: '#b26237',
                    700: '#944e2f',
                    800: '#78402b',
                    900: '#623626',
                    950: '#341a12',
                },
                // Warm neutrals (stone-leaning) for surfaces, borders and text.
                neutral: {
                    50: '#faf9f7',
                    100: '#f3f1ee',
                    200: '#e6e3dd',
                    300: '#d3cfc7',
                    400: '#a9a49b',
                    500: '#7b766d',
                    600: '#585349',
                    700: '#454138',
                    800: '#2f2c26',
                    900: '#211f1b',
                    950: '#161512',
                },
                // Semantic — status meaning only.
                success: {
                    50: '#f0faf3',
                    100: '#dcf3e3',
                    500: '#22a35c',
                    600: '#178a4c',
                    700: '#146e3f',
                },
                warning: {
                    50: '#fdf8ec',
                    100: '#faedcc',
                    500: '#d9930d',
                    600: '#b97708',
                    700: '#94590b',
                },
                danger: {
                    50: '#fdf3f2',
                    100: '#fbe2e0',
                    500: '#d64545',
                    600: '#bb3535',
                    700: '#9c2c2c',
                },
                info: {
                    50: '#f0f7fb',
                    100: '#dcecf5',
                    500: '#3186b2',
                    600: '#276e95',
                    700: '#225877',
                },
            },
            boxShadow: {
                // Restrained elevation: cards sit, they don't float.
                card: '0 1px 2px 0 rgb(22 21 18 / 0.04), 0 1px 3px 0 rgb(22 21 18 / 0.06)',
                raised: '0 2px 4px -1px rgb(22 21 18 / 0.05), 0 4px 10px -2px rgb(22 21 18 / 0.08)',
                overlay: '0 10px 32px -8px rgb(22 21 18 / 0.18), 0 2px 8px -2px rgb(22 21 18 / 0.08)',
            },
            fontSize: {
                // Considered scale (major second-ish, tuned line-heights).
                'display': ['1.75rem', { lineHeight: '2.25rem', letterSpacing: '-0.015em' }],
                'title': ['1.25rem', { lineHeight: '1.75rem', letterSpacing: '-0.01em' }],
            },
            transitionDuration: {
                DEFAULT: '150ms',
            },
        },
    },

    plugins: [forms, typography],
};
