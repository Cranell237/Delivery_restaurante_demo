import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(), // Tailwind v4 se integra como plugin de Vite (sin PostCSS)
    ],
    // Ajustes para correr Vite dentro de Docker (servicio "vite", puerto 5175)
    server: {
        host: '0.0.0.0',                  // escuchar fuera del contenedor
        port: 5175,
        strictPort: true,                 // si 5175 está ocupado, fallar en vez de cambiar de puerto
        origin: 'http://localhost:5175',  // URL que Laravel usará para cargar los assets
        cors: true,                       // permitir que localhost:8002 y *.localhost:8002 pidan los assets
        hmr: {
            host: 'localhost',
            port: 5175,
        },
        watch: {
            usePolling: true,             // necesario en Windows: los eventos de archivos no cruzan el bind mount
            interval: 1000,
            ignored: [
                '**/vendor/**',
                '**/node_modules/**',
                '**/storage/**',
                '**/public/**',
            ],
        },
    },
});
