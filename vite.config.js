import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', 'resources/scss/login.scss', 'resources/css/app.css', 'resources/js/app.js', 'resources/js/field.js'],
            refresh: true,
        }),
    ],
    server: {
        // IPv4: con [::1] el navegador puede no alcanzar los assets.
        host: '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
