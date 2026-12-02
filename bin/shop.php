<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/database.php';

$command = $argv[1] ?? '';
switch ($command) {
    case 'event:add':
        $title = trim($argv[2] ?? '');
        $venue = trim($argv[3] ?? '');
        $date = $argv[4] ?? '';
        $startsAt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date, new DateTimeZone('Europe/Berlin'));
        $capacity = filter_var($argv[5] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($argc !== 6 || $title === '' || $venue === '' || !$startsAt
            || $startsAt->format('Y-m-d H:i') !== $date || $startsAt->getTimestamp() <= time()
            || $capacity === false) {
            fwrite(STDERR, "Verwendung: php bin/shop.php event:add TITEL ORT 'JJJJ-MM-TT HH:MM' PLAETZE\n");
            exit(1);
        }

        $db = database();
        $statement = $db->prepare('INSERT INTO events (title, venue, starts_at, capacity) VALUES (?, ?, ?, ?)');
        $statement->execute([$title, $venue, $startsAt->getTimestamp(), $capacity]);
        echo 'Veranstaltung angelegt. ID ' . $db->lastInsertId() . PHP_EOL;
        break;

    case 'interest:list':
        foreach (database()->query('SELECT project, email, created_at FROM interests ORDER BY project, created_at') as $row) {
            echo implode("\t", $row) . PHP_EOL;
        }
        break;

    case 'reservation:list':
        $sql = <<<'SQL'
            SELECT reservation.reference, event.title, reservation.email,
                   reservation.quantity, reservation.created_at, reservation.cancelled_at
              FROM reservations AS reservation
              JOIN events AS event ON event.id = reservation.event_id
             ORDER BY event.starts_at, reservation.created_at
            SQL;
        foreach (database()->query($sql) as $row) {
            echo implode("\t", $row) . PHP_EOL;
        }
        break;

    case 'reservation:cancel':
        $db = database();
        $statement = $db->prepare(<<<'SQL'
            UPDATE reservations SET cancelled_at = CURRENT_TIMESTAMP
             WHERE reference = ? AND cancelled_at IS NULL
            SQL);
        $statement->execute([strtoupper($argv[2] ?? '')]);
        if ($statement->rowCount() !== 1) {
            fwrite(STDERR, "Buchungsnummer nicht gefunden.\n");
            exit(1);
        }
        echo "Reservierung aufgehoben. Die Plätze sind wieder verfügbar.\n";
        break;

    case 'document:add':
        $reference = strtoupper($argv[2] ?? '');
        $path = $argv[3] ?? '';
        if ($argc !== 4 || !is_file($path) || !is_readable($path)) {
            fwrite(STDERR, "Verwendung: php bin/shop.php document:add BUCHUNGSNUMMER DATEI.pdf\n");
            exit(1);
        }

        $pdf = file_get_contents($path, length: 10 * 1024 * 1024 + 1);
        if ($pdf === false || !str_starts_with($pdf, '%PDF-') || strlen($pdf) > 10 * 1024 * 1024) {
            fwrite(STDERR, "Bitte eine PDF-Datei mit maximal 10 MiB angeben.\n");
            exit(1);
        }

        $db = database();
        $statement = $db->prepare(<<<'SQL'
            INSERT INTO booking_documents (reference, filename, pdf)
            SELECT reference, :filename, :pdf
              FROM reservations WHERE reference = :reference
            SQL);
        $statement->bindValue(':reference', $reference);
        $statement->bindValue(':filename', basename($path));
        $statement->bindValue(':pdf', $pdf, PDO::PARAM_LOB);
        $statement->execute();
        if ($statement->rowCount() !== 1) {
            fwrite(STDERR, "Buchungsnummer nicht gefunden.\n");
            exit(1);
        }
        echo 'PDF hinterlegt. Dokument-ID ' . $db->lastInsertId() . PHP_EOL;
        break;

    case 'document:list':
        $statement = database()->prepare(<<<'SQL'
            SELECT id, filename, created_at FROM booking_documents
             WHERE reference = ? ORDER BY id
            SQL);
        $statement->execute([strtoupper($argv[2] ?? '')]);
        foreach ($statement as $row) {
            echo implode("\t", $row) . PHP_EOL;
        }
        break;

    case 'document:read':
        $statement = database()->prepare('SELECT pdf FROM booking_documents WHERE reference = ? AND id = ?');
        $statement->execute([strtoupper($argv[2] ?? ''), $argv[3] ?? '']);
        $pdf = $statement->fetchColumn();
        if ($pdf === false) {
            fwrite(STDERR, "Dokument zu dieser Buchung nicht gefunden.\n");
            exit(1);
        }
        echo $pdf;
        break;

    default:
        fwrite(STDERR, "Befehle: event:add, interest:list, reservation:list, reservation:cancel, document:add, document:list, document:read\n");
        exit(1);
}
