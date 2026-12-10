<?php
// Prima upit iz forme na stranama divizija i šalje ga mejlom.
// Radi na Beotel cPanel hostingu (PHP mail()).

const TO = 'pavle@paqitomedia.rs';
const FROM = 'noreply@paqitomedia.rs';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');

function out($ok, $msg, $code = 200) {
  http_response_code($code);
  echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Neispravan zahtev.', 405);

// Zamka za botove: polje koje ljudi ne vide mora ostati prazno,
// a forma ne može biti poslata za manje od 3 sekunde od otvaranja.
if (!empty($_POST['web'])) out(true, 'Hvala!');
$t = (int)($_POST['t'] ?? 0);
if ($t > 0 && (time() * 1000 - $t) < 3000) out(true, 'Hvala!');

function clean($v, $max) {
  $v = trim((string)$v);
  $v = str_replace(["\r", "\n", "%0a", "%0d"], ' ', $v);
  return mb_substr($v, 0, $max);
}

$ime = clean($_POST['ime'] ?? '', 120);
$firma = clean($_POST['firma'] ?? '', 160);
$email = clean($_POST['email'] ?? '', 160);
$tel = clean($_POST['tel'] ?? '', 60);
$div = clean($_POST['divizija'] ?? '', 80);
$poruka = mb_substr(trim((string)($_POST['poruka'] ?? '')), 0, 5000);

if ($ime === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  out(false, 'Potrebni su ime i ispravna email adresa.', 422);
}

$subject = 'Upit: ' . ($div !== '' ? $div : 'Paqito Media') . ' — ' . $ime;
$body = "Novi upit sa paqitomedia.rs\n\n"
  . "Divizija: $div\n"
  . "Ime: $ime\n"
  . "Kompanija / lokal: $firma\n"
  . "Email: $email\n"
  . "Telefon: $tel\n\n"
  . "Poruka:\n$poruka\n\n"
  . "—\nOdgovor na ovaj mejl ide direktno pošiljaocu.";

$headers = [
  'From: Paqito Media <' . FROM . '>',
  'Reply-To: ' . $ime . ' <' . $email . '>',
  'MIME-Version: 1.0',
  'Content-Type: text/plain; charset=UTF-8',
  'Content-Transfer-Encoding: 8bit',
];

$ok = mail(TO, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers), '-f' . FROM);

if ($ok) out(true, 'Hvala! Upit je poslat, odgovor stiže u roku od nekoliko radnih dana.');
out(false, 'Slanje nije uspelo. Upit možete poslati direktno na ' . TO . '.', 500);
