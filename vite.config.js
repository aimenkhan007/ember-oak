import { defineConfig } from 'vite';
import { resolve } from 'node:path';

const theme = resolve(import.meta.dirname, 'wordpress/wp-content/themes/ember-oak');

// Theme assets: fixed entry names (main/home/menu) so PHP can enqueue them; chunks load on demand.
export default defineConfig({
  root: resolve(theme, 'src'),
  base: './',
  publicDir: false,
  build: {
    outDir: resolve(theme, 'dist'),
    emptyOutDir: true,
    target: 'es2020',
    modulePreload: false,
    sourcemap: false,
    rollupOptions: {
      input: {
        main: resolve(theme, 'src/js/main.js'),
        home: resolve(theme, 'src/js/home.js'),
        menu: resolve(theme, 'src/js/menu.js'),
      },
      output: {
        entryFileNames: '[name].js',
        chunkFileNames: 'chunks/[name]-[hash].js',
        assetFileNames: '[name][extname]',
      },
    },
  },
});
