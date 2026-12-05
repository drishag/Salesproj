const VERSION = 'sales-v2';
const STATIC_CACHE = VERSION + '-static';
const PAGE_CACHE = VERSION + '-pages';
const OFFLINE_URL = 'offline.html';

const PRECACHE = [
  OFFLINE_URL,
  'style.css',
  'icons/icon-192.png',
  'icons/icon-512.png'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(STATIC_CACHE).then(c => c.addAll(PRECACHE)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys()
      .then(keys => Promise.all(keys.filter(k => !k.startsWith(VERSION)).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET') return; // لا نتدخل في POST (حفظ الفواتير)

  const url = new URL(req.url);
  const sameOrigin = url.origin === self.location.origin;

  // الصفحات (PHP): الشبكة أولاً لأن البيانات متغيرة، ثم النسخة المخزنة، ثم صفحة بدون إنترنت
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req)
        .then(res => {
          if (res.ok && !res.redirected && !/delete_|clear_|print_|lang=|login|register|logout/.test(url.search + url.pathname)) {
            const copy = res.clone();
            caches.open(PAGE_CACHE).then(c => c.put(req, copy));
          }
          return res;
        })
        .catch(() => caches.match(req).then(r => r || caches.match(OFFLINE_URL)))
    );
    return;
  }

  // الملفات الثابتة (CSS/JS/خطوط/أيقونات من CDN أو محلية): من الكاش مع تحديث بالخلفية
  const isStatic = /\.(css|js|png|jpg|svg|woff2?|ttf)$/.test(url.pathname) ||
                   /fonts\.(googleapis|gstatic)\.com|cdn\.jsdelivr\.net/.test(url.hostname);
  if (isStatic || !sameOrigin) {
    event.respondWith(
      caches.match(req).then(cached => {
        const fetching = fetch(req).then(res => {
          if (res && (res.ok || res.type === 'opaque')) {
            const copy = res.clone();
            caches.open(STATIC_CACHE).then(c => c.put(req, copy));
          }
          return res;
        }).catch(() => cached);
        return cached || fetching;
      })
    );
  }
});
