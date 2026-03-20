import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/themes/v0/theme-v0.css',
                'resources/css/theme-v1.css',
                'resources/css/theme-v2.css',
                'resources/css/context/guest.css',
                'resources/css/context/authenticated.css',
                'resources/css/context/admin.css',
                'resources/js/guest.js',
                'resources/js/app.js',
                'resources/js/visual-editor/index.js',
                'resources/css/visual-editor.css',
                'resources/css/builder.css',
                'resources/js/inline-toolbar.js',

                'resources/js/chat-app.js',
                'resources/css/chat.css',
                'resources/js/agent-builder.js',
                'resources/css/agent-builder.css',
                'resources/js/scene.js',

                'resources/js/editor/easy-form.js',
                'resources/js/video-editor/index.js',
                'resources/css/video-editor.css',
                'resources/css/global-chat.css'
            ],
            refresh: true,
        }),
    ],
    resolve: {
        alias: {
            '@immune': '/resources/js/immune',
        },
    },
});
