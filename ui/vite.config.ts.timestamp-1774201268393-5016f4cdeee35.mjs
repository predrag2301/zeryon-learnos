// vite.config.ts
import { defineConfig } from "file:///sessions/awesome-confident-dirac/mnt/ROI%20und%20Business%20Impact/ui/node_modules/vite/dist/node/index.js";
import react from "file:///sessions/awesome-confident-dirac/mnt/ROI%20und%20Business%20Impact/ui/node_modules/@vitejs/plugin-react/dist/index.js";
import path from "path";
var __vite_injected_original_dirname = "/sessions/awesome-confident-dirac/mnt/ROI und Business Impact/ui";
var vite_config_default = defineConfig({
  plugins: [react()],
  resolve: {
    alias: {
      "@": path.resolve(__vite_injected_original_dirname, "./")
    }
  },
  build: {
    // Single file output — WordPress enqueues one JS bundle
    lib: {
      entry: path.resolve(__vite_injected_original_dirname, "index.tsx"),
      name: "ZeryonDashboard",
      fileName: "dashboard.bundle",
      formats: ["iife"]
      // IIFE = runs immediately in browser, no module loader needed
    },
    rollupOptions: {
      // Externalize React — loaded via WordPress wp_enqueue_script('react', ...)
      external: ["react", "react-dom"],
      output: {
        globals: {
          "react": "React",
          "react-dom": "ReactDOM"
        },
        // Inline all CSS into the JS bundle
        assetFileNames: "dashboard.[ext]"
      }
    },
    outDir: "../plugins/zeryon-dashboard/dist",
    emptyOutDir: true,
    sourcemap: true,
    minify: "esbuild",
    target: ["es2020", "chrome90", "firefox88", "safari14"]
  },
  // Dev server — proxies WordPress REST API during local development
  server: {
    port: 5173,
    proxy: {
      "/wp-json": {
        target: "http://localhost:8080",
        changeOrigin: true,
        rewrite: (p) => p
      }
    }
  }
});
export {
  vite_config_default as default
};
//# sourceMappingURL=data:application/json;base64,ewogICJ2ZXJzaW9uIjogMywKICAic291cmNlcyI6IFsidml0ZS5jb25maWcudHMiXSwKICAic291cmNlc0NvbnRlbnQiOiBbImNvbnN0IF9fdml0ZV9pbmplY3RlZF9vcmlnaW5hbF9kaXJuYW1lID0gXCIvc2Vzc2lvbnMvYXdlc29tZS1jb25maWRlbnQtZGlyYWMvbW50L1JPSSB1bmQgQnVzaW5lc3MgSW1wYWN0L3VpXCI7Y29uc3QgX192aXRlX2luamVjdGVkX29yaWdpbmFsX2ZpbGVuYW1lID0gXCIvc2Vzc2lvbnMvYXdlc29tZS1jb25maWRlbnQtZGlyYWMvbW50L1JPSSB1bmQgQnVzaW5lc3MgSW1wYWN0L3VpL3ZpdGUuY29uZmlnLnRzXCI7Y29uc3QgX192aXRlX2luamVjdGVkX29yaWdpbmFsX2ltcG9ydF9tZXRhX3VybCA9IFwiZmlsZTovLy9zZXNzaW9ucy9hd2Vzb21lLWNvbmZpZGVudC1kaXJhYy9tbnQvUk9JJTIwdW5kJTIwQnVzaW5lc3MlMjBJbXBhY3QvdWkvdml0ZS5jb25maWcudHNcIjtpbXBvcnQgeyBkZWZpbmVDb25maWcgfSBmcm9tICd2aXRlJztcbmltcG9ydCByZWFjdCBmcm9tICdAdml0ZWpzL3BsdWdpbi1yZWFjdCc7XG5pbXBvcnQgcGF0aCBmcm9tICdwYXRoJztcblxuLyoqXG4gKiBaRVJZT04gRGFzaGJvYXJkIFx1MjAxNCBWaXRlIEJ1aWxkIENvbmZpZ1xuICpcbiAqIE91dHB1dDogc2luZ2xlIGJ1bmRsZSBhdCBkaXN0L2Rhc2hib2FyZC5idW5kbGUuanNcbiAqIFdvcmRQcmVzczogZW5xdWV1ZWQgYnkgemVyeW9uLWRhc2hib2FyZC5waHAgdmlhIHdwX2VucXVldWVfc2NyaXB0KClcbiAqL1xuZXhwb3J0IGRlZmF1bHQgZGVmaW5lQ29uZmlnKHtcbiAgcGx1Z2luczogW3JlYWN0KCldLFxuXG4gIHJlc29sdmU6IHtcbiAgICBhbGlhczoge1xuICAgICAgJ0AnOiBwYXRoLnJlc29sdmUoX19kaXJuYW1lLCAnLi8nKSxcbiAgICB9LFxuICB9LFxuXG4gIGJ1aWxkOiB7XG4gICAgLy8gU2luZ2xlIGZpbGUgb3V0cHV0IFx1MjAxNCBXb3JkUHJlc3MgZW5xdWV1ZXMgb25lIEpTIGJ1bmRsZVxuICAgIGxpYjoge1xuICAgICAgZW50cnk6ICAgIHBhdGgucmVzb2x2ZShfX2Rpcm5hbWUsICdpbmRleC50c3gnKSxcbiAgICAgIG5hbWU6ICAgICAnWmVyeW9uRGFzaGJvYXJkJyxcbiAgICAgIGZpbGVOYW1lOiAnZGFzaGJvYXJkLmJ1bmRsZScsXG4gICAgICBmb3JtYXRzOiAgWydpaWZlJ10sICAgLy8gSUlGRSA9IHJ1bnMgaW1tZWRpYXRlbHkgaW4gYnJvd3Nlciwgbm8gbW9kdWxlIGxvYWRlciBuZWVkZWRcbiAgICB9LFxuXG4gICAgcm9sbHVwT3B0aW9uczoge1xuICAgICAgLy8gRXh0ZXJuYWxpemUgUmVhY3QgXHUyMDE0IGxvYWRlZCB2aWEgV29yZFByZXNzIHdwX2VucXVldWVfc2NyaXB0KCdyZWFjdCcsIC4uLilcbiAgICAgIGV4dGVybmFsOiBbJ3JlYWN0JywgJ3JlYWN0LWRvbSddLFxuICAgICAgb3V0cHV0OiB7XG4gICAgICAgIGdsb2JhbHM6IHtcbiAgICAgICAgICAncmVhY3QnOiAgICAgJ1JlYWN0JyxcbiAgICAgICAgICAncmVhY3QtZG9tJzogJ1JlYWN0RE9NJyxcbiAgICAgICAgfSxcbiAgICAgICAgLy8gSW5saW5lIGFsbCBDU1MgaW50byB0aGUgSlMgYnVuZGxlXG4gICAgICAgIGFzc2V0RmlsZU5hbWVzOiAnZGFzaGJvYXJkLltleHRdJyxcbiAgICAgIH0sXG4gICAgfSxcblxuICAgIG91dERpcjogICAgJy4uL3BsdWdpbnMvemVyeW9uLWRhc2hib2FyZC9kaXN0JyxcbiAgICBlbXB0eU91dERpcjogdHJ1ZSxcbiAgICBzb3VyY2VtYXA6ICAgdHJ1ZSxcbiAgICBtaW5pZnk6ICAgICAgJ2VzYnVpbGQnLFxuXG4gICAgdGFyZ2V0OiBbJ2VzMjAyMCcsICdjaHJvbWU5MCcsICdmaXJlZm94ODgnLCAnc2FmYXJpMTQnXSxcbiAgfSxcblxuICAvLyBEZXYgc2VydmVyIFx1MjAxNCBwcm94aWVzIFdvcmRQcmVzcyBSRVNUIEFQSSBkdXJpbmcgbG9jYWwgZGV2ZWxvcG1lbnRcbiAgc2VydmVyOiB7XG4gICAgcG9ydDogNTE3MyxcbiAgICBwcm94eToge1xuICAgICAgJy93cC1qc29uJzoge1xuICAgICAgICB0YXJnZXQ6ICAgICAgJ2h0dHA6Ly9sb2NhbGhvc3Q6ODA4MCcsXG4gICAgICAgIGNoYW5nZU9yaWdpbjogdHJ1ZSxcbiAgICAgICAgcmV3cml0ZTogICAgIChwKSA9PiBwLFxuICAgICAgfSxcbiAgICB9LFxuICB9LFxufSk7XG4iXSwKICAibWFwcGluZ3MiOiAiO0FBQXdYLFNBQVMsb0JBQW9CO0FBQ3JaLE9BQU8sV0FBVztBQUNsQixPQUFPLFVBQVU7QUFGakIsSUFBTSxtQ0FBbUM7QUFVekMsSUFBTyxzQkFBUSxhQUFhO0FBQUEsRUFDMUIsU0FBUyxDQUFDLE1BQU0sQ0FBQztBQUFBLEVBRWpCLFNBQVM7QUFBQSxJQUNQLE9BQU87QUFBQSxNQUNMLEtBQUssS0FBSyxRQUFRLGtDQUFXLElBQUk7QUFBQSxJQUNuQztBQUFBLEVBQ0Y7QUFBQSxFQUVBLE9BQU87QUFBQTtBQUFBLElBRUwsS0FBSztBQUFBLE1BQ0gsT0FBVSxLQUFLLFFBQVEsa0NBQVcsV0FBVztBQUFBLE1BQzdDLE1BQVU7QUFBQSxNQUNWLFVBQVU7QUFBQSxNQUNWLFNBQVUsQ0FBQyxNQUFNO0FBQUE7QUFBQSxJQUNuQjtBQUFBLElBRUEsZUFBZTtBQUFBO0FBQUEsTUFFYixVQUFVLENBQUMsU0FBUyxXQUFXO0FBQUEsTUFDL0IsUUFBUTtBQUFBLFFBQ04sU0FBUztBQUFBLFVBQ1AsU0FBYTtBQUFBLFVBQ2IsYUFBYTtBQUFBLFFBQ2Y7QUFBQTtBQUFBLFFBRUEsZ0JBQWdCO0FBQUEsTUFDbEI7QUFBQSxJQUNGO0FBQUEsSUFFQSxRQUFXO0FBQUEsSUFDWCxhQUFhO0FBQUEsSUFDYixXQUFhO0FBQUEsSUFDYixRQUFhO0FBQUEsSUFFYixRQUFRLENBQUMsVUFBVSxZQUFZLGFBQWEsVUFBVTtBQUFBLEVBQ3hEO0FBQUE7QUFBQSxFQUdBLFFBQVE7QUFBQSxJQUNOLE1BQU07QUFBQSxJQUNOLE9BQU87QUFBQSxNQUNMLFlBQVk7QUFBQSxRQUNWLFFBQWE7QUFBQSxRQUNiLGNBQWM7QUFBQSxRQUNkLFNBQWEsQ0FBQyxNQUFNO0FBQUEsTUFDdEI7QUFBQSxJQUNGO0FBQUEsRUFDRjtBQUNGLENBQUM7IiwKICAibmFtZXMiOiBbXQp9Cg==
