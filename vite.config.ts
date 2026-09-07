import {defineConfig, loadEnv} from 'vite'
import vue from '@vitejs/plugin-vue'
import bitrix24UIPluginVite from '@bitrix24/b24ui-nuxt/vite'
import laravel from "laravel-vite-plugin"
import path from 'path'
import basicSsl from '@vitejs/plugin-basic-ssl'


// https://vitejs.dev/config/
export default defineConfig(({mode}): any => {
    let env = loadEnv(mode, process.cwd(), '');
    const isVitest = Boolean(process.env.VITEST);
    const publicDirectory = env.PUBLIC_DIRECTORY || 'public';
    const buildDirectory = env.BUILD_DIRECTORY || 'build';
    const appBaseUrl = env.BASE_URL || '/';
    const normalizedAppBaseUrl = appBaseUrl.endsWith('/') ? appBaseUrl : `${appBaseUrl}/`;
    const assetBaseUrl = `${normalizedAppBaseUrl}${publicDirectory}/${buildDirectory}/`;

    return {
        appType: 'custom',
        base: mode === 'development' ? normalizedAppBaseUrl : assetBaseUrl,
        define: {
            'import.meta.env.APP_BASE_URL': JSON.stringify(normalizedAppBaseUrl),
        },
        build: {
            manifest: 'manifest.json',
            outDir: `${publicDirectory}/${buildDirectory}`,
            emptyOutDir: true,
            rollupOptions: {
                input: ['resources/js/main.ts'],
            },
        },
        plugins: [
            vue(),
            bitrix24UIPluginVite({}),
            ...(!isVitest
                ? [laravel({
                    input: ['resources/js/main.ts'],
                    refresh: true,
                    publicDirectory,
                    buildDirectory,
                })]
                : []),
            ...(mode === 'development'
                ? [basicSsl({
                    name: env.HOST || 'localhost',
                    domains: [env.HOST || 'localhost'],
                    certDir: 'cert',
                })]
                : []),
        ],
        server: {
            // важно для доступа извне ВМ
            host: '0.0.0.0',
            port: env.PORT,
            strictPort: true,
            https: env.PROTOCOL === 'https',
            cors: true,
            origin: `${env.APP_URL}:${env.PORT}`,
            hmr: {
                host: env.HOST,
                port: env.PORT,
                protocol: env.PROTOCOL === 'https' ? 'wss' : 'ws',
            },
        },
        resolve: {
            alias: {
                '@': path.resolve(import.meta.dirname, './resources/js'),
            },
        },
    }
})
