<?php
/**
 * UniBus - application settings.
 * Change these values to customise the system.
 */

define('APP_NAME', 'UniBus');
define('APP_TAGLINE', 'University Bus Booking System');
define('CONTACT_EMAIL', 'support@unibus.com');
define('CAMPUS', 'UTAS - Suhar Campus');

// Price of one seat (OMR)
define('SEAT_PRICE', 1.0);

// Maximum seats a user can book in one booking
define('MAX_SEATS_PER_BOOKING', 5);

// Running inside the visitor's browser (live demo on GitHub Pages, see live-demo/)?
// There, PHP runs in WebAssembly and /persist is saved in the browser's storage.
define('IN_BROWSER', is_dir('/persist') && is_dir('/preload'));

// SQLite database file (created automatically from database/schema.sql)
define('DB_FILE', IN_BROWSER ? '/persist/unibus.sqlite' : __DIR__ . '/../database/unibus.sqlite');

// In the browser demo, keep login sessions in saved storage so they survive a reload
if (IN_BROWSER) {
    if (!is_dir('/persist/sessions')) {
        @mkdir('/persist/sessions', 0777, true);
    }
    ini_set('session.save_path', '/persist/sessions');
}
define('DB_SCHEMA', __DIR__ . '/../database/schema.sql');

date_default_timezone_set('Asia/Muscat');

// Demo mode: the database is rebuilt with fresh demo data (trips for the
// next 7 days) every DEMO_RESET_HOURS, and the demo accounts are protected.
// Set DEMO_MODE to false to keep all data permanently.
define('DEMO_MODE', true);
define('DEMO_RESET_HOURS', 24);
define('DEMO_ADMIN_ID', 1);    // admin / Admin@123
define('DEMO_DRIVER_ID', 1);   // Salim Al-Balushi / 95123456

// Show PHP errors only on your own computer (localhost), never on a live website
define('DEBUG', !IN_BROWSER && in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1'], true));
ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(E_ALL);
