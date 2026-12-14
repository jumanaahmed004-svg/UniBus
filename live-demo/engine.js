/**
 * UniBus live demo engine: PHP 8.3 + SQLite compiled to WebAssembly.
 * Used by sw.js (service worker) and by live-demo/page-worker.js (for in-app
 * browsers, such as LinkedIn's, that do not support service workers).
 *
 * If you add a new PHP file to src/, add its path to FILES below.
 */

import { PhpCgiWebBase } from './vendor/php-cgi-wasm/PhpCgiWebBase.js';
import Php83 from './vendor/php-cgi-wasm/php8.3-cgi-worker.js';
import sqlite from './vendor/php-wasm-sqlite/8.3.js';

export const FILES = [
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

/** PHP 8.3 CGI runtime (only this version is loaded, to keep the download small). */
class PhpCgi83 extends PhpCgiWebBase {
    constructor(args) {
        super(Promise.resolve({ default: Php83 }), { version: '8.3', ...args });
    }
}

/**
 * Creates the PHP engine for the website folder `site` (a URL ending in "src/").
 * Pages are served under site.pathname, e.g. "/UniBus/src/index.php".
 */
export function createPhp(site) {
    const base = site.pathname;
    return new PhpCgi83({
        prefix: base,
        docroot: '/preload/www',
        // Normal static files, served directly by the website
        exclude: [base + 'assets/'],
        sharedLibs: [sqlite],
        files: FILES.map(path => {
            const slash = path.lastIndexOf('/');
            return {
                parent: '/preload/www/' + (slash >= 0 ? path.slice(0, slash + 1) : ''),
                name: path.slice(slash + 1),
                url: new URL(path, site).href,
            };
        }),
        types: {
            css: 'text/css', js: 'text/javascript', png: 'image/png', jpg: 'image/jpeg',
            jpeg: 'image/jpeg', svg: 'image/svg+xml', ico: 'image/x-icon',
        },
    });
}
