/**
 * UniBus live demo: a service worker that runs the real UniBus PHP files
 * inside the visitor's browser (PHP 8.3 + SQLite compiled to WebAssembly).
 *
 * This lets the project run on static hosting such as GitHub Pages, with no server.
 * The PHP files are loaded from this repository, so the demo always matches the code.
 * The engine settings (and the list of PHP files) are in live-demo/engine.js.
 */

import { createPhp } from './live-demo/engine.js';

// The website code lives in src/, so the pages open at e.g. "/UniBus/src/index.php"
const php = createPhp(new URL('src/', self.registration.scope));

self.addEventListener('install',  event => { self.skipWaiting(); php.handleInstallEvent(event); });
self.addEventListener('activate', event => { event.waitUntil(self.clients.claim()); php.handleActivateEvent(event); });
self.addEventListener('fetch',    event => php.handleFetchEvent(event));
self.addEventListener('message',  event => php.handleMessageEvent(event));
