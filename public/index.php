<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/database.php';

header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');

if (!@session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
])) {
    http_response_code(503);
    exit('Der KauzShop ist gerade nicht erreichbar.');
}

$projects = ['lightkauz' => 'LightKauz', 'pyrokauz' => 'PyroKauz'];
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);

function escape(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $key): string
{
    $value = $_POST[$key] ?? null;
    return is_string($value) ? trim($value) : '';
}

try {
    $db = database();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = post('action');
        $email = post('email');
        $section = $action === 'reserve' ? 'tickets' : 'module';
        $error = true;

        if (!hash_equals($csrf, post('csrf'))) {
            $notice = 'Das Formular ist abgelaufen. Bitte versuche es erneut.';
        } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $notice = 'Bitte gib eine gültige E-Mail-Adresse ein.';
        } elseif ($action === 'interest') {
            $project = post('project');
            if (!isset($projects[$project]) || post('consent') !== 'yes') {
                $notice = 'Bitte wähle ein Projekt und bestätige den Wunsch nach Projektupdates.';
            } else {
                $statement = $db->prepare(<<<'SQL'
                    INSERT INTO interests (project, email) VALUES (?, ?)
                    ON CONFLICT(project, email) DO NOTHING
                    SQL);
                $statement->execute([$project, $email]);
                $notice = 'Dein Interesse an ' . $projects[$project] . ' ist vorgemerkt.';
                $error = false;
            }
        } elseif ($action === 'reserve') {
            $eventId = filter_var(post('event'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var(post('quantity'), FILTER_VALIDATE_INT, ['options' => [
                'min_range' => 1, 'max_range' => 6,
            ]]);
            if ($eventId === false || $quantity === false) {
                $notice = 'Bitte wähle einen Termin und eine gültige Ticketanzahl.';
            } else {
                $reference = reserve($db, $eventId, $email, $quantity);
                $notice = $reference === null
                    ? 'Die Reservierung war nicht möglich. Prüfe das Kontingent oder ob deine Adresse bereits reserviert hat.'
                    : 'Reserviert. Deine Buchungsnummer lautet ' . $reference . '.';
                $error = $reference === null;
            }
        } else {
            $notice = 'Das Formular konnte nicht verarbeitet werden.';
        }

        $_SESSION['message'] = ['text' => $notice, 'error' => $error, 'section' => $section];
        header('Location: ./#' . $section, true, 303);
        exit;
    }

    $events = $db->query(<<<'SQL'
        SELECT event.id, event.title, event.venue, event.starts_at,
               event.capacity - COALESCE(SUM(reservation.quantity), 0) AS remaining
          FROM events AS event
          LEFT JOIN reservations AS reservation ON reservation.event_id = event.id AND reservation.cancelled_at IS NULL
         WHERE event.starts_at > unixepoch()
         GROUP BY event.id
         ORDER BY event.starts_at, event.id
        SQL)->fetchAll();
} catch (RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    exit('Der KauzShop ist gerade nicht erreichbar.');
}

$localZone = new DateTimeZone('Europe/Berlin');
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>KauzShop · Bitkauz</title>
  <link rel="stylesheet" href="shop.css">
</head>
<body>
<header class="wrap top">
  <a class="brand" href="./">Kauz<span>Shop</span></a>
  <nav aria-label="Hauptnavigation">
    <a href="#module">Module</a>
    <a href="#tickets">Tickets</a>
  </nav>
</header>
<main class="wrap">
  <h1>Module und Veranstaltungstickets</h1>
  <section id="module">
    <h2>Interesse an Modulen vormerken</h2>
    <div class="grid">
      <?php foreach ($projects as $project => $label): ?>
        <form class="card" method="post">
          <h3><?= escape($label) ?></h3>
          <input type="hidden" name="action" value="interest">
          <input type="hidden" name="project" value="<?= escape($project) ?>">
          <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
          <label>E-Mail-Adresse
            <input name="email" type="email" autocomplete="email" maxlength="254" required>
          </label>
          <label class="check">
            <input name="consent" type="checkbox" value="yes" required>
            Ich möchte per E-Mail Neuigkeiten zu den Modulen von <?= escape($label) ?> erhalten.
          </label>
          <button>Interesse vormerken</button>
        </form>
      <?php endforeach; ?>
    </div>
    <?php if (($message['section'] ?? '') === 'module'): ?>
      <p class="notice" role="<?= $message['error'] ? 'alert' : 'status' ?>"><?= escape($message['text']) ?></p>
    <?php endif; ?>
  </section>
  <section id="tickets">
    <h2>Ticketshop</h2>
    <?php if (($message['section'] ?? '') === 'tickets'): ?>
      <p class="notice" role="<?= $message['error'] ? 'alert' : 'status' ?>"><?= escape($message['text']) ?></p>
    <?php endif; ?>
    <?php if (!$events): ?>
      <p>Aktuell sind keine Veranstaltungen zur Reservierung freigegeben.</p>
    <?php endif; ?>
    <div class="grid">
      <?php foreach ($events as $event): ?>
        <?php $startsAt = (new DateTimeImmutable('@' . $event['starts_at']))->setTimezone($localZone); ?>
        <article class="card">
          <h3><?= escape($event['title']) ?></h3>
          <p><time datetime="<?= escape($startsAt->format(DATE_ATOM)) ?>"><?= escape($startsAt->format('d.m.Y · H:i')) ?></time> Uhr · <?= escape($event['venue']) ?></p>
          <?php if ($event['remaining'] > 0): ?>
            <p>Verfügbare Plätze <?= escape($event['remaining']) ?></p>
            <form method="post">
              <input type="hidden" name="action" value="reserve">
              <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
              <input type="hidden" name="event" value="<?= escape($event['id']) ?>">
              <label>E-Mail-Adresse
                <input name="email" type="email" autocomplete="email" maxlength="254" required>
              </label>
              <label>Ticketanzahl
                <input name="quantity" type="number" min="1" max="<?= min(6, $event['remaining']) ?>" value="1" required>
              </label>
              <button>Tickets reservieren</button>
            </form>
          <?php else: ?>
            <p>Ausgebucht</p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</main>
</body>
</html>
