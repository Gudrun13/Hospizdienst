<?php
// Versendet die Formulare der Website (Kontakt, Fördermitgliedschaft) per E-Mail ans Büro.
// Läuft nur auf dem Webserver (Strato, PHP 8), nicht auf GitHub Pages.

declare(strict_types=1);

date_default_timezone_set('Europe/Berlin');

const EMPFAENGER = 'info@hospiz-whv-fri.de';
const ABSENDER   = 'info@hospiz-whv-fri.de';

function zeile(string $wert): string {
    // Zeilenumbrüche entfernen, damit niemand zusätzliche Mail-Header einschleusen kann
    return trim(str_replace(["\r", "\n", "%0a", "%0d"], ' ', $wert));
}

function feld(string $name, bool $mehrzeilig = false): string {
    $wert = isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : '';
    $wert = mb_substr($wert, 0, $mehrzeilig ? 5000 : 200);
    return $mehrzeilig ? trim($wert) : zeile($wert);
}

function fehler(string $text): void {
    http_response_code(400);
    $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Nicht gesendet — Ambulanter Hospizdienst WHV-FRI</title>
<link rel="stylesheet" href="styles.css?v=27">
</head>
<body>
<main id="inhalt">
<section class="page-header">
  <div class="wrap">
    <span class="kicker">Nicht gesendet</span>
    <h1>Das hat leider nicht geklappt</h1>
    <p>{$text}</p>
    <p>Gehen Sie bitte zurück und versuchen Sie es noch einmal, oder rufen Sie uns an: <a href="tel:+494421745258">04421 745258</a>.</p>
  </div>
</section>
<section class="content-row">
  <div class="wrap">
    <div class="hero-actions">
      <a href="javascript:history.back()" class="btn-dark">Zurück zum Formular</a>
      <a href="index.html" class="btn-line">Zur Startseite</a>
    </div>
  </div>
</section>
</main>
</body>
</html>
HTML;
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.html', true, 303);
    exit;
}

// Unsichtbares Feld: Menschen lassen es leer, Spam-Programme füllen es aus
if (feld('website') !== '') {
    header('Location: danke.html', true, 303);
    exit;
}

$formular = feld('formular');
$email    = feld('email');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fehler('Die E-Mail-Adresse scheint nicht zu stimmen.');
}

if ($formular === 'kontakt') {
    $name     = feld('name');
    $anliegen = feld('anliegen', true);
    if ($name === '' || $anliegen === '') {
        fehler('Bitte füllen Sie Name und Anliegen aus.');
    }
    $betreff = 'Kontaktformular: Nachricht von ' . $name;
    $text    = "Neue Nachricht über das Kontaktformular der Website\n\n"
             . "Name:   $name\n"
             . "E-Mail: $email\n\n"
             . "Anliegen:\n$anliegen\n";
} elseif ($formular === 'mitglied') {
    $name    = feld('name');
    $geburt  = feld('geburtsdatum');
    $strasse = feld('strasse');
    $ort     = feld('plz_ort');
    $telefon = feld('telefon');
    $aktiv   = isset($_POST['aktiv_mitarbeit']) ? 'ja' : 'nein';
    if ($name === '' || $geburt === '' || $strasse === '' || $ort === '' || !isset($_POST['datenschutz_zustimmung'])) {
        fehler('Bitte füllen Sie alle Pflichtfelder aus und bestätigen Sie die Datenschutzhinweise.');
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $geburt, $t)) {
        $geburt = "$t[3].$t[2].$t[1]";
    }
    $betreff = 'Antrag Fördermitgliedschaft: ' . $name;
    $text    = "Neuer Antrag auf Fördermitgliedschaft über die Website\n\n"
             . "Name:          $name\n"
             . "Geburtsdatum:  $geburt\n"
             . "Straße:        $strasse\n"
             . "PLZ und Ort:   $ort\n"
             . "Telefon:       $telefon\n"
             . "E-Mail:        $email\n\n"
             . "Möchte sich aktiv im Verein einsetzen: $aktiv\n"
             . "Datenschutzhinweise für Mitglieder bestätigt: ja\n\n"
             . "Hinweis: Die Einzugsermächtigung läuft separat über den Aufnahmeantrag.\n";
} else {
    fehler('Das Formular wurde nicht erkannt.');
}

$text .= "\n--\nGesendet am " . date('d.m.Y \u\m H:i') . " Uhr über hospiz-whv-fri.de\n";

$kopf = [
    'From'         => 'Website Hospizdienst <' . ABSENDER . '>',
    'Reply-To'     => $email,
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'Content-Transfer-Encoding' => '8bit',
];

$ok = mail(
    EMPFAENGER,
    mb_encode_mimeheader($betreff, 'UTF-8', 'B'),
    $text,
    $kopf,
    '-f' . ABSENDER
);

if (!$ok) {
    fehler('Ihre Nachricht konnte gerade nicht gesendet werden.');
}

header('Location: danke.html', true, 303);
exit;
