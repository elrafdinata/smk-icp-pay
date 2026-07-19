const CACHE_NAME = 'smk-icp-pay-v3';
const ASSETS = [
  './',
  './assets/css/bootstrap.min.css',
  './assets/css/style.css',
  './assets/css/dashboard.css',
  './assets/css/table.css',
  './assets/js/bootstrap.bundle.min.js',
  './assets/js/sweetalert2.all.min.js',
  './assets/js/script.js',
  './assets/images/logo/icp-logo.svg'
];
self.addEventListener('install', event => event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS))));
self.addEventListener('activate', event => event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))))));
self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  event.respondWith(caches.match(event.request).then(cached => cached || fetch(event.request).then(response => {
    const clone = response.clone();
    caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
    return response;
  }).catch(() => cached)));
});
