import os from 'node:os';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

function lanIp() {
    const candidates = [];
    for (const addresses of Object.values(os.networkInterfaces())) {
        for (const address of addresses || []) {
            if (address.family === 'IPv4' && !address.internal) {
                candidates.push(address.address);
            }
        }
    }
    // Utamakan WiFi rumah/kantor (192.168.x.x) daripada adapter virtual.
    return candidates.find((ip) => ip.startsWith('192.168.'))
        ?? candidates.find((ip) => ip.startsWith('10.'))
        ?? candidates.find((ip) => /^172\.(1[6-9]|2\d|3[01])\./.test(ip))
        ?? candidates[0]
        ?? '127.0.0.1';
}

const lanHost = lanIp();
const appOrigin = `http://${lanHost}:5173`;
const escapedLanHost = lanHost.replace(/\./g, '\\.');
const webOriginPattern = new RegExp(`^https?://${escapedLanHost}:8000$`);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/theme.css', 'resources/js/app.js'],
            refresh: true,
        }),
        {
            // Brand icons are not used; keep their class names out of the built CSS.
            name: 'drop-unused-brand-icons',
            generateBundle(_options, bundle) {
                for (const file of Object.values(bundle)) {
                    if (file.type === 'asset' && typeof file.source === 'string' && file.fileName.endsWith('.css')) {
                        file.source = file.source.replace(/\.bi-goo(?:gle|gle-play)::?before\s*\{[^}]*\}\s*/g, '');
                    }
                    // Never rewrite JS chunks: vendor code and API URLs must stay intact.
                }
            },
        },
    ],
    server: {
        // Asset URL (font, gambar, HMR) harus memakai IP WiFi, bukan 0.0.0.0,
        // supaya bisa dimuat dari perangkat lain di jaringan yang sama.
        origin: appOrigin,
        // Laravel berada di port 8000 dengan origin yang berbeda, sehingga
        // modul ES (@vite/client, app.js) butuh izin CORS untuk perangkat LAN.
        cors: {
            origin: [
                /^https?:\/\/(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/,
                webOriginPattern,
            ],
            credentials: true,
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
