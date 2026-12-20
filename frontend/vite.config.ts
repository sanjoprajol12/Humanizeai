import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import tailwindcss from "@tailwindcss/vite";
// Point tests at a separate backend so they never touch the real database.
const api = process.env.API_URL ?? "http://127.0.0.1:8000";
export default defineConfig({
  plugins: [vue(), tailwindcss()],
  server: {
    host: "127.0.0.1",
    port: 5197,
    strictPort: true,
    proxy: {
      "/api": api,
      "/sanctum": api,
    },
  },
});
