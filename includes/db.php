<?php
/**
 * Database connection (PDO + SQLite).
 *
 * The first time the app runs, the database file is created
 * from database/schema.sql and filled with demo data (includes/seed.php),
 * so no manual import is needed.
 */

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    if (!extension_loaded('pdo_sqlite')) {
        http_response_code(500);
        exit('<h2>UniBus setup</h2><p>The PHP <b>pdo_sqlite</b> extension is not enabled.</p>'
            . '<p>Open your <code>php.ini</code>, remove the <code>;</code> in front of '
            . '<code>extension=pdo_sqlite</code>, save, and restart the server.</p>');
    }

    $pdo = open_database();

    // Demo mode: start again with fresh data (and fresh trip dates) every DEMO_RESET_HOURS
    if (DEMO_MODE && demo_data_expired($pdo)) {
        $pdo = null;
        @unlink(DB_FILE);
        @unlink(DB_FILE . '-journal');
        $pdo = open_database();
    }

    return $pdo;
}

/** Open the SQLite file; create tables and demo data if it does not exist yet. */
function open_database(): PDO
{
    $isNew = !file_exists(DB_FILE);

    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($isNew) {
        $pdo->exec(file_get_contents(DB_SCHEMA));
        require_once __DIR__ . '/seed.php';
        seed_demo_data($pdo);
    }
    return $pdo;
}

/** Time (Unix timestamp) when the current demo data was created, or 0 if unknown. */
function demo_created_at(PDO $pdo): int
{
    try {
        return (int) $pdo->query("SELECT meta_value FROM app_meta WHERE meta_key = 'created_at'")->fetchColumn();
    } catch (PDOException $e) {
        return 0;   // database from an older version without the app_meta table
    }
}

function demo_data_expired(PDO $pdo): bool
{
    return demo_created_at($pdo) < time() - DEMO_RESET_HOURS * 3600;
}

/** Time of the next automatic demo reset. */
function demo_next_reset(): int
{
    return demo_created_at(db()) + DEMO_RESET_HOURS * 3600;
}

/** Run a prepared query and return the statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Fetch one row (or null). */
function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** Fetch all rows. */
function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** Fetch a single value. */
function q_val(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}
