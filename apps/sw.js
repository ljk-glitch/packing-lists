// Offline cache for the app launcher: network first, cached copy when offline.
const CACHE = "apps-hub-v5";
const FILES = ["./", "index.html", "../icon-192.png", "../gels/icon-192.png", "../voice-notes/icon-192.png", "../apple-touch-icon.png"];
self.addEventListener("install", e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll(FILES))); self.skipWaiting(); });
self.addEventListener("activate", e => { e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x.startsWith("apps-hub-") && x !== CACHE).map(x => caches.delete(x))))); self.clients.claim(); });
self.addEventListener("fetch", e => {
  if (e.request.method !== "GET" || new URL(e.request.url).origin !== location.origin) return;
  const cache = caches.open(CACHE);
  const network = fetch(e.request, {cache: "no-cache"}).catch(() => null);
  // Clone before the browser consumes the response. Keep the worker alive for the write.
  e.waitUntil(network.then(r => {
    if (!r || !r.ok || r.status === 206) return;
    const copy = r.clone();
    return cache.then(c => c.put(e.request, copy));
  }).catch(() => {}));
  e.respondWith(network.then(async r => {
    if (r && r.status < 500) return r;
    const c = await cache;
    const hit = await c.match(e.request, {ignoreSearch: true});
    if (hit) return hit;
    if (e.request.mode === "navigate") {
      const shell = await c.match("index.html");
      if (shell) return shell;
    }
    return r || Response.error();
  }));
});
