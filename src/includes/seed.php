<?php
/**
 * Demo data generator.
 *
 * Creates trips for today and the next 6 days (following the daily
 * schedule), plus sample bookings and feedback. Because the dates are
 * based on the current day, the demo never runs out of upcoming trips.
 */

function seed_demo_data(PDO $pdo): void
{
    $destinations = ['Sohar', 'Suwaiq', 'Liwa', 'Shinas', 'Al Khaboura'];
    $times        = ['08:00', '10:00', '12:00', '14:00', '16:00', '18:00'];
    $pickups      = [
        'Sohar'       => ['Al Hambar, near the mosque', 'Falaj Al Qabail, main street', 'Sohar souq', 'Al Tareef roundabout'],
        'Suwaiq'      => ['Suwaiq hospital', 'Al Khadra, near the school', 'Suwaiq fort'],
        'Liwa'        => ['Liwa fort', 'Harmool, main road', 'Liwa health center'],
        'Shinas'      => ['Shinas souq', 'Shinas corniche', 'Al Aqr, near the mosque'],
        'Al Khaboura' => ['Al Khaboura hospital', 'Al Khaboura souq', 'Al Hajir roundabout'],
    ];
    $today = new DateTimeImmutable('today');
    $day   = fn(int $offset) => $today->modify(($offset >= 0 ? '+' : '') . $offset . ' day')->format('Y-m-d');

    $pdo->beginTransaction();

    /* ---------- Trips ---------- */
    $insTrip = $pdo->prepare(
        'INSERT INTO trips (admin_id, bus_number, date, destination, driver_id, seats_available, seats_total, time)
         VALUES (1, ?, ?, ?, ?, 30, 30, ?)'
    );
    // Two past trips (so "My bookings" shows completed trips)
    $insTrip->execute(['BUS-101', $day(-3), 'Sohar', 1, '08:00']);
    $insTrip->execute(['BUS-102', $day(-3), 'Suwaiq', 2, '14:00']);
    $pastIds = [1, 2];

    // Today + next 6 days, 6 trips per day
    $trips = [];   // trip_id => [destination, date, time, driver]
    for ($d = 0; $d < 7; $d++) {
        foreach ($times as $slot => $time) {
            $dest   = $destinations[($d + $slot) % count($destinations)];
            $driver = (($d * count($times) + $slot) % 10) + 1;
            $bus    = 'BUS-' . (101 + ($d * count($times) + $slot) % 10);
            $insTrip->execute([$bus, $day($d), $dest, $driver, $time]);
            $trips[(int) $pdo->lastInsertId()] = ['dest' => $dest, 'date' => $day($d), 'time' => $time, 'driver' => $driver];
        }
    }

    /* ---------- Bookings ---------- */
    $insBook = $pdo->prepare(
        "INSERT INTO booking (booking_date, user_id, trip_id, seats, pickup_location, payment_method, total_price, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $book = function (int $user, int $trip, int $seats, string $dest, string $status, int $daysAgo, int $k) use ($insBook, $pickups, $day) {
        $pick = $pickups[$dest][$k % count($pickups[$dest])];
        $insBook->execute([$day(-$daysAgo), $user, $trip, $seats, $pick, $k % 2 ? 'card' : 'cash', $seats * SEAT_PRICE, $status]);
    };

    // Demo student and staff: completed trips
    $book(1, $pastIds[0], 1, 'Sohar', 'confirmed', 5, 0);
    $book(2, $pastIds[1], 2, 'Suwaiq', 'confirmed', 5, 1);

    // Other passengers on upcoming trips (deterministic, looks realistic)
    $i = 0;
    $taken = [];
    foreach ($trips as $id => $t) {
        $passengers = ($i * 7 + 3) % 5;          // 0..4 passengers per trip
        for ($p = 0; $p < $passengers; $p++) {
            $user = 3 + (($i + $p * 3) % 8);     // users 3..10
            if (isset($taken["$user-$id"])) continue;
            $taken["$user-$id"] = true;
            $book($user, $id, 1 + ($i + $p) % 3, $t['dest'], 'confirmed', 1 + ($i + $p) % 3, $i + $p);
        }
        $i++;
    }

    // Demo student: one upcoming booking with driver Salim (driver 1), and one cancelled
    $salim = array_keys(array_filter($trips, fn($t) => $t['driver'] === 1 && $t['date'] > $day(0)));
    if ($salim) {
        $book(1, $salim[0], 1, $trips[$salim[0]]['dest'], 'confirmed', 1, 0);
        $book(2, $salim[0], 2, $trips[$salim[0]]['dest'], 'confirmed', 1, 1);
    }
    $later = array_keys(array_filter($trips, fn($t) => $t['date'] === $day(4)));
    if ($later) {
        $book(1, $later[2], 1, $trips[$later[2]]['dest'], 'cancelled', 2, 2);
    }

    // Seats left = total - confirmed seats
    $pdo->exec("UPDATE trips SET seats_available = seats_total - COALESCE(
        (SELECT SUM(b.seats) FROM booking b WHERE b.trip_id = trips.trip_id AND b.status = 'confirmed'), 0)");

    /* ---------- Feedback ---------- */
    $insFb = $pdo->prepare('INSERT INTO feedback (user_id, message, feedback_date) VALUES (?, ?, ?)');
    $now = new DateTimeImmutable();
    foreach ([
        [1, 'Booking was quick and easy. Please add more morning trips to Sohar.', 3],
        [3, 'The driver called me before arriving. Great service!', 2],
        [5, 'It would be nice to get a reminder message one hour before the trip.', 2],
        [2, 'Very useful system for staff too. Thank you!', 1],
    ] as [$user, $msg, $ago]) {
        $insFb->execute([$user, $msg, $now->modify("-$ago day")->format('Y-m-d H:i:s')]);
    }

    /* ---------- Remember when the demo data was created ---------- */
    $pdo->prepare("INSERT OR REPLACE INTO app_meta (meta_key, meta_value) VALUES ('created_at', ?)")
        ->execute([(string) time()]);

    $pdo->commit();
}
