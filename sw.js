/**
 * UniBus live demo: a service worker that runs the real UniBus PHP files
 * inside the visitor's browser (PHP 8.3 + SQLite compiled to WebAssembly).
 *
 * This lets the project run on static hosting such as GitHub Pages, with no server.
 * The PHP files are loaded from this repository, so the demo always matches the code.
 *
 * If you add a new PHP file to the project, add its path to FILES below.
 */

import { PhpCgiWebBase } from './live-demo/vendor/php-cgi-wasm/PhpCgiWebBase.js';
import Php83 from './live-demo/vendor/php-cgi-wasm/php8.3-cgi-worker.js';
import sqlite from './live-demo/vendor/php-wasm-sqlite/8.3.js';

const FILES = [
    'index.php', 'login.php', 'register.php', 'logout.php',
    'welcome.php', 'view_trip.php', 'booking.php', 'confirm_booking.php', 'thanks.php',
    'history.php', 'cancel_booking.php', 'feedback.php',
    'driver_login.php', 'driver_view.php',
    'admin_login.php', 'dashboard.php', 'admin_view.php', 'insert.php', 'update.php', 'delete.php',
    'admin_bookings.php', 'admin_feedback.php', 'admin_drivers.php', 'admin_admins.php',
    'includes/config.php', 'includes/db.php', 'includes/functions.php', 'includes/seed.php',
    'includes/header.php', 'includes/footer.php', 'includes/auth_side.php', 'includes/trip_form.php',
    'database/schema.sql',
];

// The folder this demo is published in, e.g. "/UniBus/" on GitHub Pages
const scope = new URL(self.registration.scope);
const base = scope.pathname;

/** PHP 8.3 CGI runtime (only this version is loaded, to keep the download small). */
class PhpCgi83 extends PhpCgiWebBase {
    constructor(args) {
        super(Promise.resolve({ default: Php83 }), { version: '8.3', ...args });
    }
}

const php = new PhpCgi83({
    prefix: base,
    docroot: '/preload/www',
    // These are normal static files, served directly by the website
    exclude: [
        base + 'assets/', base + 'live-demo/', base + 'docs/',
        base + 'index.html', base + 'sw.js', base + 'README.md',
    ],
    sharedLibs: [sqlite],
    files: FILES.map(path => {
        const slash = path.lastIndexOf('/');
        return {
            parent: '/preload/www/' + (slash >= 0 ? path.slice(0, slash + 1) : ''),
            name: path.slice(slash + 1),
            url: new URL(path, scope).href,
        };
    }),
    types: {
        css: 'text/css', js: 'text/javascript', png: 'image/png', jpg: 'image/jpeg',
        jpeg: 'image/jpeg', svg: 'image/svg+xml', ico: 'image/x-icon',
    },
});

self.addEventListener('install',  event => { self.skipWaiting(); php.handleInstallEvent(event); });
self.addEventListener('activate', event => { event.waitUntil(self.clients.claim()); php.handleActivateEvent(event); });
self.addEventListener('fetch',    event => php.handleFetchEvent(event));
self.addEventListener('message',  event => php.handleMessageEvent(event));
