
import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';
import FullReload from 'vite-plugin-full-reload';
import { fileURLToPath } from 'node:url';
import { resolve, relative, basename } from 'node:path';
import { readdirSync } from 'node:fs';

const themeRoot = fileURLToPath(new URL('.', import.meta.url));
const blocksDir = resolve(themeRoot, 'assets/css/_blocks');

const blockEntries = Object.fromEntries(
    readdirSync(blocksDir)
        .filter((file) => file.endsWith('.scss'))
        .map((file) => [
            `blocks/${basename(file, '.scss')}`,
            resolve(blocksDir, file),
        ])
);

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
                main: resolve(themeRoot, 'assets/js/main.js'),
                tailwind: resolve(themeRoot, 'assets/css/tailwind.css'),
                styles: resolve(themeRoot, 'assets/css/main.scss'),
                editor: resolve(themeRoot, 'assets/css/editor.css'),
                ...blockEntries
            },
            output: {
                assetFileNames: (assetInfo) => {
                    if (assetInfo.name?.endsWith('.css')) {
                        return 'css/[name][extname]';
                    }

                    return 'assets/[name]-[hash][extname]';
                }
            }
        },
    },
});