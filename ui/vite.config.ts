import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import path from 'path';

/**
 * ZERYON Dashboard — Vite Build Config
 *
 * Output: single bundle at dist/dashboard.bundle.js
 * WordPress: enqueued by zeryon-dashboard.php via wp_enqueue_script()
 */
export default defineConfig({
  plugins: [react()],

  resolve: {
    alias: {
      '@': path.resolve(__dirname, './'),
    },
  },

  build: {
    // Single file output — WordPress enqueues one JS bundle
    lib: {
      entry:    path.resolve(__dirname, 'index.tsx'),
      name:     'ZeryonDashboard',
      fileName: 'dashboard.bundle',
      formats:  ['iife'],   // IIFE = runs immediately in browser, no module loader needed
    },

    rollupOptions: {
      // Externalize React — loaded via WordPress wp_enqueue_script('react', ...)
      external: ['react', 'react-dom'],
      output: {
        globals: {
          'react':     'React',
          'react-dom': 'ReactDOM',
        },
        // Inline all CSS into the JS bundle
        assetFileNames: 'dashboard.[ext]',
      },
    },

    outDir:    '../plugins/zeryon-dashboard/dist',
    emptyOutDir: true,
    sourcemap:   true,
    minify:      'esbuild',

    target: ['es2020', 'chrome90', 'firefox88', 'safari14'],
  },

  // Dev server — proxies WordPress REST API during local development
  server: {
    port: 5173,
    proxy: {
      '/wp-json': {
        target:      'http://localhost:8080',
        changeOrigin: true,
        rewrite:     (p) => p,
      },
    },
  },
});
