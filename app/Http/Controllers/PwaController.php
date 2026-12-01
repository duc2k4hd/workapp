<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\BrandingConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $branding = BrandingConfig::all();

        $payload = [
            'id' => '/',
            'name' => $branding['site_title'],
            'short_name' => $branding['brand_name'],
            'description' => 'Quản lý công việc hàng ngày, kế hoạch ngày/tuần/tháng, mục tiêu và thời gian tập trung cá nhân.',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#FFFFFF',
            'theme_color' => $branding['theme_color'],
            'lang' => 'vi',
            'icons' => [
                [
                    'src' => '/storage/pwa/icon-192x192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/storage/pwa/icon-512x512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/storage/pwa/icon-maskable-512x512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'Công việc hôm nay',
                    'short_name' => 'Hôm nay',
                    'url' => '/tasks?scope=today',
                    'icons' => [['src' => '/storage/pwa/icon-192x192.png', 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Kế hoạch ngày',
                    'short_name' => 'Kế hoạch',
                    'url' => '/daily-plan',
                    'icons' => [['src' => '/storage/pwa/icon-192x192.png', 'sizes' => '192x192']],
                ],
            ],
        ];

        return response()
            ->json($payload, 200, [
                'Content-Type' => 'application/manifest+json; charset=utf-8',
                'Cache-Control' => 'public, max-age=3600',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function serviceWorker(): Response
    {
        $staticAssets = [
            '/offline',
            '/manifest.webmanifest',
            '/favicon.ico',
            '/storage/branding/favicon.png',
            '/storage/pwa/icon-192x192.png',
            '/storage/pwa/icon-512x512.png',
            '/storage/pwa/apple-touch-icon-180x180.png',
            '/storage/pwa/favicon-32x32.png',
        ];

        $buildVersion = 'v1';
        $manifestPath = public_path('assets/build/manifest.json');
        if (is_file($manifestPath)) {
            $rawManifest = (string) file_get_contents($manifestPath);
            $buildVersion = substr(sha1($rawManifest), 0, 12);
            $decoded = json_decode($rawManifest, true);
            if (is_array($decoded)) {
                foreach ($decoded as $entry) {
                    if (is_array($entry) && ! empty($entry['file'])) {
                        $staticAssets[] = '/assets/build/'.ltrim((string) $entry['file'], '/');
                    }
                    if (is_array($entry) && ! empty($entry['css']) && is_array($entry['css'])) {
                        foreach ($entry['css'] as $cssFile) {
                            $staticAssets[] = '/assets/build/'.ltrim((string) $cssFile, '/');
                        }
                    }
                }
            }
        }

        $staticAssets = array_values(array_unique($staticAssets));
        $cacheName = 'workapp-static-'.$buildVersion;
        $precacheJson = json_encode($staticAssets, JSON_UNESCAPED_SLASHES);

        $script = <<<JS
const CACHE_NAME = '{$cacheName}';
const OFFLINE_URL = '/offline';
const PRECACHE_URLS = {$precacheJson};

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS))
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key.startsWith('workapp-') && key !== CACHE_NAME)
                .map((key) => caches.delete(key))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (!event.data || !event.data.type) {
        return;
    }

    if (event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
        return;
    }

    if (event.data.type === 'CLEAR_WORKAPP_CACHE') {
        event.waitUntil(
            caches.keys().then((keys) => Promise.all(keys.map((k) => caches.delete(k))))
        );
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Tuyệt đối không cache API, dữ liệu cá nhân hay các endpoint xác thực.
    if (url.pathname.startsWith('/api/') || url.pathname === '/login' || url.pathname === '/logout') {
        return;
    }

    const isStaticAsset = url.pathname.startsWith('/assets/')
        || url.pathname.startsWith('/storage/pwa/')
        || url.pathname === '/storage/branding/favicon.png'
        || url.pathname === '/favicon.ico'
        || url.pathname === '/manifest.webmanifest';

    if (isStaticAsset) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.ok) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    }
                    return networkResponse;
                });
            })
        );
        return;
    }

    // Điều hướng HTML: luôn đi mạng, không lưu HTML chứa dữ liệu người dùng vào Cache Storage.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
    }
});
JS;

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function offline(): View
    {
        return view('offline');
    }
}
