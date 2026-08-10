import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/**
 * Petra design tokens — Meridian v1.0.
 *
 * The classic enterprise console, done properly: one brand accent
 * (Petra Gold, anchored at 600) with charcoal primary actions, cool
 * ink-based neutrals, semantic colour reserved for status meaning, and
 * a restrained elevation scale.
 * Type: Inter with tabular figures for all data; IBM Plex Mono for
 * references and bank narrations. Motion: 120ms controls on a single
 * easing. The full system is documented in
 * design-directions/meridian-components.html.
 */

/** @type {import('tailwindcss').Config} */
export default {
    // Class strategy so the public transparency page can toggle themes at
    // runtime; the console never sets .dark, so it is unaffected.
    darkMode: 'class',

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
                // Display type is Inter too — hierarchy comes from weight and
                // tracking, not a second family. Kept as an alias so existing
                // `font-display` usage stays valid.
                display: ['Inter', ...defaultTheme.fontFamily.sans],
                mono: ['"IBM Plex Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                // Brand — Petra Gold, sampled from the logo. 600 is the anchor
                // for text/links; 500 is the pure logo mustard.
                brand: {
                    25: '#FEFCF5',
                    50: '#FCF8EA',
                    100: '#F8EFCC',
                    200: '#F0DF99',
                    300: '#E8CD60',
                    400: '#DFBA3B',
                    500: '#D4A72C',
                    600: '#B78A21',
                    700: '#93691C',
                    800: '#78551E',
                    900: '#66471E',
                    950: '#4A3315',
                },
                // Ink neutrals — cool, blue-leaning. Surfaces, borders, text.
                neutral: {
                    25: '#F8FAFC',
                    50: '#F1F4F8',
                    100: '#E7ECF2',
                    150: '#DDE3EC',
                    200: '#CDD5E0',
                    300: '#A4AFC0',
                    400: '#7C8AA0',
                    500: '#5A6880',
                    600: '#3D4A61',
                    700: '#2A3549',
                    800: '#1B2537',
                    900: '#0D1526',
                    950: '#080D18',
                },
                // Night — warm charcoal surfaces for the public transparency
                // page (never pure black). The console keeps Meridian Blue.
                night: {
                    700: '#3B3936',
                    800: '#2C2B28',
                    900: '#232220',
                    950: '#191816',
                },
                // Petra brand — sampled from the logo. Gold 500 is the
                // "Age with dignity" mustard; charcoal 900 is the wordmark ink.
                gold: {
                    50: '#FCF8EA',
                    100: '#F8EFCC',
                    200: '#F0DF99',
                    300: '#E8CD60',
                    400: '#DFBA3B',
                    500: '#D4A72C',
                    600: '#B78A21',
                    700: '#93691C',
                    800: '#78551E',
                    900: '#66471E',
                },
                charcoal: {
                    50: '#F6F6F5',
                    100: '#E7E6E4',
                    200: '#D1D0CC',
                    300: '#B1AFA9',
                    400: '#8A8880',
                    500: '#6F6C64',
                    600: '#57554E',
                    700: '#454440',
                    800: '#3B3936',
                    900: '#33322F',
                    950: '#21201E',
                },
                // Semantic — status meaning only.
                success: {
                    50: '#ECFDF3',
                    100: '#D3F3DF',
                    500: '#17945B',
                    600: '#067647',
                    700: '#05603A',
                },
                warning: {
                    50: '#FFFAEB',
                    100: '#FEF0C7',
                    500: '#DC6803',
                    600: '#B54708',
                    700: '#93370D',
                },
                danger: {
                    50: '#FEF3F2',
                    100: '#FEE4E2',
                    500: '#D92D20',
                    600: '#B42318',
                    700: '#912018',
                },
                info: {
                    50: '#F6F6F5',
                    100: '#E7E6E4',
                    500: '#6F6C64',
                    600: '#57554E',
                    700: '#454440',
                },
            },
            boxShadow: {
                // Elevation scale: e1 resting, e2 raised, e3 overlay.
                card: '0 1px 2px rgb(13 21 38 / 0.05)',
                raised: '0 1px 2px rgb(13 21 38 / 0.04), 0 4px 10px -2px rgb(13 21 38 / 0.08)',
                overlay: '0 2px 4px -1px rgb(13 21 38 / 0.06), 0 14px 28px -6px rgb(13 21 38 / 0.16)',
                // Two-layer focus ring; pair with focus:outline-none.
                ring: '0 0 0 1px #B78A21, 0 0 0 4px rgb(212 167 44 / 0.2)',
                'ring-danger': '0 0 0 1px #D92D20, 0 0 0 4px rgb(217 45 32 / 0.14)',
                // Gradient-milled primary button inset highlight.
                'btn-pri': 'inset 0 1px 0 rgb(255 255 255 / 0.16), 0 1px 2px rgb(13 21 38 / 0.18)',
                // Public-page ambient glows (gold accent on night surfaces).
                glow: '0 0 40px -8px rgb(212 167 44 / 0.5), 0 0 80px -16px rgb(212 167 44 / 0.25)',
                'glow-sm': '0 0 24px -6px rgb(212 167 44 / 0.35)',
            },
            backgroundImage: {
                // Primary button — charcoal, matching the public page's pills.
                'btn-pri': 'linear-gradient(180deg, #3B3936, #21201E)',
                'btn-pri-hover': 'linear-gradient(180deg, #33322F, #191816)',
                'btn-danger': 'linear-gradient(180deg, #D93025, #C0281C)',
                'btn-danger-hover': 'linear-gradient(180deg, #C82A1E, #B12318)',
            },
            fontSize: {
                display: ['1.75rem', { lineHeight: '2.125rem', letterSpacing: '-0.02em' }],
                title: ['1.375rem', { lineHeight: '1.75rem', letterSpacing: '-0.02em' }],
            },
            transitionDuration: {
                DEFAULT: '120ms',
            },
            transitionTimingFunction: {
                DEFAULT: 'cubic-bezier(0.2, 0.6, 0.2, 1)',
                // Expo-out for the public page's entrance choreography.
                expo: 'cubic-bezier(0.16, 1, 0.3, 1)',
            },
            keyframes: {
                ticker: {
                    from: { transform: 'translateY(0)' },
                    to: { transform: 'translateY(-50%)' },
                },
            },
            animation: {
                ticker: 'ticker 24s linear infinite',
            },
        },
    },

    plugins: [forms, typography],
};
