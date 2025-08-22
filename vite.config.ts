import {defineConfig} from 'vite';
import react from '@vitejs/plugin-react-swc';
import laravel from 'laravel-vite-plugin';
import {resolve} from 'path';

export default defineConfig({
  root: 'resources/client',
  plugins: [
    laravel({
      input: ['resources/client/main.tsx', 'resources/client/app.css'],
      refresh: true,
    }),
    react(),
  ],
  resolve: {
    alias: {
      '@app': resolve(__dirname, 'resources/client'),
      '@common': resolve(__dirname, 'common/foundation/resources/client'),
      '@ui': resolve(
        __dirname,
        'common/foundation/resources/client/ui/library',
      ),
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    hmr: {
      host: 'localhost',
    },
  },
});
