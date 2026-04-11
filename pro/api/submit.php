<?php
declare(strict_types=1);

$config = require __DIR__ . '/../config.php';
require __DIR__ . '/../lib/db.php';
require __DIR__ . '/../lib/security.php';

require_post();

// Basic anti-spam (optional honeypot field)
$website = $_POST['website'] ?? '';
if (is_string($website) && trim($website) !== '') {
    json_out(['ok' => true]); // pretend success
}

$kind = (string)($_POST['kind'] ?? '');
$allowed = ['contact', 'reservation', 'newsletter'];
if (!in_array($kind, $allowed, true)) {
    json_out(['ok' => false, 'error' => 'Invalid form type'], 400);
}

// Shared fields
$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$subject = trim((string)($_POST['subject'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));
$consent = (string)($_POST['consent_marketing'] ?? '') === '1' ? 1 : 0;

// Reservation fields
$guestsRaw = (string)($_POST['guests'] ?? '');
$guests = $guestsRaw === '' ? null : (int)$guestsRaw;
$date = trim((string)($_POST['date'] ?? ''));
$time = trim((string)($_POST['time'] ?? ''));

// Validation
if ($kind === 'newsletter') {
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['ok' => false, 'error' => 'Please enter a valid email'], 422);
    }
} elseif ($kind === 'contact') {
    if ($name === '') json_out(['ok' => false, 'error' => 'Please enter your name'], 422);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please enter a valid email'], 422);
    if ($message === '') json_out(['ok' => false, 'error' => 'Please enter a message'], 422);
} elseif ($kind === 'reservation') {
    if ($name === '') json_out(['ok' => false, 'error' => 'Please enter your name'], 422);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please enter a valid email'], 422);
    if ($phone === '') json_out(['ok' => false, 'error' => 'Please enter a phone number'], 422);
    if ($guests === null || $guests < 1 || $guests > 20) json_out(['ok' => false, 'error' => 'Guests must be between 1 and 20'], 422);
    if ($date === '') json_out(['ok' => false, 'error' => 'Please choose a date'], 422);
    if ($time === '') json_out(['ok' => false, 'error' => 'Please choose a time'], 422);
}

$pdo = db($config);
$stmt = $pdo->prepare(
    'INSERT INTO submissions (
        kind, name, email, phone, subject, message, guests, date, time, consent_marketing, created_at
     ) VALUES (
        :kind, :name, :email, :phone, :subject, :message, :guests, :date, :time, :consent, :created_at
     )'
);

$stmt->execute([
    ':kind' => $kind,
    ':name' => $name !== '' ? $name : null,
    ':email' => $email !== '' ? $email : null,
    ':phone' => $phone !== '' ? $phone : null,
    ':subject' => $subject !== '' ? $subject : null,
    ':message' => $message !== '' ? $message : null,
    ':guests' => $guests,
    ':date' => $date !== '' ? $date : null,
    ':time' => $time !== '' ? $time : null,
    ':consent' => $consent,
    ':created_at' => gmdate('c'),
]);

json_out(['ok' => true]);

