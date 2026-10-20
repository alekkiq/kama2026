
import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';
import FullReload from 'vite-plugin-full-reload';
import { fileURLToPath } from 'node:url';
import { resolve } from 'node:path';

const themeRoot = fileURLToPath(new URL('.', import.meta.url));

export default defineConfig({
    plugins: [
        tailwindcss(),
        FullReload([
            '**/*.php',
            'templates/**/*.twig',
            'views/**/*.twig',
        ]),
    ],
    base: '',

    server: {
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        cors: true,
    },

    build: {
        outDir: 'assets/dist',
        emptyOutDir: true,
        manifest: true,
        rollupOptions: {
            input: {
                main: resolve(themeRoot, 'assets/js/app.js'),
                tailwind: resolve(themeRoot, 'assets/css/tailwind.css'),
                styles: resolve(themeRoot, 'assets/css/main.scss'),
            },
        },
    },
});