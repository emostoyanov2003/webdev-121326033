import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(({ command }) => ({
    // Keep references inside built assets relative for subdirectory installs.
    base: command === 'build' ? './' : undefined,
    plugins: [laravel({
        input: ['resources/css/english_app.css', 'resources/js/app.js'],
        refresh: true,
    })],
}));
