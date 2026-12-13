-- =====================================================================
--  UniBus - University Bus Booking System
--  Database schema + demo data (SQLite)
--
--  This file is run automatically the first time the app starts
--  (see includes/db.php). Trips, bookings and feedback are then generated
--  from today's date by includes/seed.php, so the demo always has upcoming
--  trips. To reset the demo, delete database/unibus.sqlite and refresh.
--
--  Demo accounts
--    Student : student@unibus.test / Student@123   (other demo students use the same password)
--    Staff   : staff@unibus.test   / Staff@123
--    Admin   : admin               / Admin@123
--    Driver  : Salim Al-Balushi    / 95123456   (driver name / phone)
-- =====================================================================

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------
-- Administrators
-- ---------------------------------------------------------------------
CREATE TABLE admin (
    admin_id    INTEGER PRIMARY KEY AUTOINCREMENT,
    admin_name  TEXT    NOT NULL UNIQUE,
    password    TEXT    NOT NULL                -- bcrypt hash
);

-- ---------------------------------------------------------------------
-- Students and staff
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id     INTEGER PRIMARY KEY AUTOINCREMENT,
    username    TEXT    NOT NULL,
    email       TEXT    NOT NULL UNIQUE,
    password    TEXT    NOT NULL,               -- bcrypt hash
    phone       TEXT    NOT NULL,
    created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- Bus drivers
-- ---------------------------------------------------------------------
CREATE TABLE drivers (
    driver_id   INTEGER PRIMARY KEY AUTOINCREMENT,
    driver_name TEXT    NOT NULL,
    phone       TEXT    NOT NULL UNIQUE
);

-- ---------------------------------------------------------------------
-- Trips (one bus, one destination, one date/time)
-- ---------------------------------------------------------------------
CREATE TABLE trips (
    trip_id         INTEGER PRIMARY KEY AUTOINCREMENT,
    admin_id        INTEGER REFERENCES admin(admin_id)    ON DELETE SET NULL,
    bus_number      TEXT    NOT NULL,
    date            TEXT    NOT NULL,          -- YYYY-MM-DD
    destination     TEXT    NOT NULL,
    driver_id       INTEGER REFERENCES drivers(driver_id) ON DELETE SET NULL,
    seats_available INTEGER NOT NULL CHECK (seats_available >= 0),
    seats_total     INTEGER NOT NULL CHECK (seats_total > 0),
    time            TEXT    NOT NULL,          -- HH:MM
    CHECK (seats_available <= seats_total)
);
CREATE INDEX idx_trips_date   ON trips(date);
CREATE INDEX idx_trips_driver ON trips(driver_id);

-- ---------------------------------------------------------------------
-- Bookings
-- ---------------------------------------------------------------------
CREATE TABLE booking (
    booking_id      INTEGER PRIMARY KEY AUTOINCREMENT,
    booking_date    TEXT    NOT NULL DEFAULT (date('now')),
    user_id         INTEGER NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    trip_id         INTEGER NOT NULL REFERENCES trips(trip_id) ON DELETE CASCADE,
    seats           INTEGER NOT NULL DEFAULT 1 CHECK (seats > 0),
    pickup_location TEXT,
    payment_method  TEXT    NOT NULL DEFAULT 'cash' CHECK (payment_method IN ('cash','card')),
    total_price     REAL    NOT NULL DEFAULT 0,
    status          TEXT    NOT NULL DEFAULT 'confirmed' CHECK (status IN ('confirmed','cancelled'))
);
CREATE INDEX idx_booking_user ON booking(user_id);
CREATE INDEX idx_booking_trip ON booking(trip_id);

-- ---------------------------------------------------------------------
-- Feedback
-- ---------------------------------------------------------------------
CREATE TABLE feedback (
    feedback_id   INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id       INTEGER NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
    message       TEXT    NOT NULL,
    feedback_date TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- App information (used to know when the demo data was created)
-- ---------------------------------------------------------------------
CREATE TABLE app_meta (
    meta_key   TEXT PRIMARY KEY,
    meta_value TEXT NOT NULL
);

-- =====================================================================
--  Demo accounts (trips, bookings and feedback are added by seed.php)
-- =====================================================================

INSERT INTO admin (admin_id, admin_name, password) VALUES
(1, 'admin', '$2y$10$aF3k2K.gCRyl7GpZdBiFnuY1qNNxFlFUlJgOKpoy5bVxDMjCCBJ5y');

-- All demo students use the password Student@123 (staff: Staff@123)
INSERT INTO users (user_id, username, email, password, phone) VALUES
(1,  'Demo Student',      'student@unibus.test', '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000001'),
(2,  'Demo Staff',        'staff@unibus.test',   '$2y$10$qoh8gm2hS6ATrf88Zm0sX.cc7EJ1Bn/LfS/BfOI.UC6n4PyCiw4sG', '90000002'),
(3,  'Aisha Al-Harthi',   'aisha@unibus.test',   '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000003'),
(4,  'Omar Al-Kindi',     'omar@unibus.test',    '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000004'),
(5,  'Maryam Al-Saadi',   'maryam@unibus.test',  '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000005'),
(6,  'Hussain Al-Lawati', 'hussain@unibus.test', '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000006'),
(7,  'Fatma Al-Busaidi',  'fatma@unibus.test',   '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000007'),
(8,  'Yaqoob Al-Riyami',  'yaqoob@unibus.test',  '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000008'),
(9,  'Reem Al-Zadjali',   'reem@unibus.test',    '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000009'),
(10, 'Noor Al-Habsi',     'noor@unibus.test',    '$2y$10$T2xAZXs/reaiNG1.mR8jl.86buDs5K610zN1AATIXWWal/Zc0D/xS', '90000010');

INSERT INTO drivers (driver_id, driver_name, phone) VALUES
(1,  'Salim Al-Balushi',  '95123456'),
(2,  'Ahmed Al-Aufi',     '95234567'),
(3,  'Khalid Al-Maamari', '95345678'),
(4,  'Maher Al-Hosni',    '95456789'),
(5,  'Nasser Al-Sheedi',  '95567890'),
(6,  'Fahad Al-Hinai',    '95678901'),
(7,  'Hamed Al-Rashdi',   '95789012'),
(8,  'Mansoor Al-Farsi',  '95890123'),
(9,  'Talib Al-Kiyumi',   '95901234'),
(10, 'Yousef Al-Saadi',   '95012345');
