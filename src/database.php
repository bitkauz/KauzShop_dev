<?php

declare(strict_types=1);

function database(): PDO
{
    $directory = dirname(__DIR__) . '/var';
    if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
        throw new RuntimeException('Das Datenverzeichnis konnte nicht angelegt werden.');
    }

    $db = new PDO('sqlite:' . $directory . '/kauzshop.sqlite', options: [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS interests (
            project TEXT NOT NULL CHECK (project IN ('lightkauz', 'pyrokauz')),
            email TEXT NOT NULL COLLATE NOCASE,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (project, email)
        );

        CREATE TABLE IF NOT EXISTS events (
            id INTEGER PRIMARY KEY,
            title TEXT NOT NULL,
            venue TEXT NOT NULL,
            starts_at INTEGER NOT NULL,
            capacity INTEGER NOT NULL CHECK (capacity > 0)
        );

        CREATE TABLE IF NOT EXISTS reservations (
            reference TEXT PRIMARY KEY NOT NULL,
            event_id INTEGER NOT NULL REFERENCES events(id),
            email TEXT NOT NULL COLLATE NOCASE,
            quantity INTEGER NOT NULL CHECK (quantity BETWEEN 1 AND 6),
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            cancelled_at TEXT
        );
        CREATE UNIQUE INDEX IF NOT EXISTS reservations_active_email
            ON reservations(event_id, email) WHERE cancelled_at IS NULL;

        CREATE TABLE IF NOT EXISTS booking_documents (
            id INTEGER PRIMARY KEY,
            reference TEXT NOT NULL REFERENCES reservations(reference),
            filename TEXT NOT NULL,
            pdf BLOB NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        SQL);
    return $db;
}

function reserve(PDO $db, int $eventId, string $email, int $quantity): ?string
{
    $reference = strtoupper(bin2hex(random_bytes(8)));
    // SQLite serialisiert die Schreibvorgänge. Prüfung und Buchung erfolgen gemeinsam.
    $statement = $db->prepare(<<<'SQL'
        INSERT INTO reservations (reference, event_id, email, quantity)
        SELECT :reference, event.id, :email, :quantity
          FROM events AS event
         WHERE event.id = :event_id
           AND event.starts_at > unixepoch()
           AND (SELECT COALESCE(SUM(quantity), 0)
                  FROM reservations
                 WHERE event_id = event.id AND cancelled_at IS NULL) + :quantity <= event.capacity
        ON CONFLICT(event_id, email) WHERE cancelled_at IS NULL DO NOTHING
        SQL);
    $statement->bindValue(':reference', $reference);
    $statement->bindValue(':event_id', $eventId, PDO::PARAM_INT);
    $statement->bindValue(':email', $email);
    $statement->bindValue(':quantity', $quantity, PDO::PARAM_INT);
    $statement->execute();
    if ($statement->rowCount() === 1) {
        return $reference;
    }

    return null;
}
