import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Vite bundles ONE thing: the landing-page flythrough (Three.js needs npm packages).
// Every other page keeps plain CSS/JS from public/ with no build step.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/flythrough/main.js'],
            refresh: ['resources/views/dev/**'],
        }),
    ],
});
