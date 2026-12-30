<?php
// Receives the request form and forwards it to Telegram. Same approach as mayatechplus.com.
// Settings live OUTSIDE the web root, in contact-config.php next to the site folder.
// See README.md, "Request form".

declare(strict_types=1);

function respond(bool $ok, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $ok]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(false, 405);
}

// Honeypot: bots fill the hidden "website" field. Pretend it worked.
if (($_POST['website'] ?? '') !== '') {
    respond(true);
}

$clean = static function (string $key, int $max): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? mb_substr(trim(str_replace(["\r", "\0"], '', $value)), 0, $max) : '';
};

$name    = $clean('name', 120);
$company = $clean('company', 160);
$contact = $clean('contact', 160);
$message = $clean('message', 3000); // Telegram rejects messages over 4096 characters.

if ($name === '' || $contact === '' || $message === '') {
    respond(false, 422);
}

// Without Telegram settings nobody would see the request, so report an error
// and let the page offer the email address instead.
$configFile = dirname(__DIR__) . '/contact-config.php';
$config = is_file($configFile) ? require $configFile : [];
if (empty($config['telegram_bot_token']) || empty($config['telegram_chat_id'])) {
    error_log('contact.php: Telegram settings are missing in ' . $configFile);
    respond(false, 503);
}

$dataDir = $config['data_dir'] ?? dirname(__DIR__) . '/contact-data';
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0750, true);
}

// Rate limit: 5 requests per IP per hour.
$rateFile = $dataDir . '/rate-' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json';
$hits = is_file($rateFile) ? (json_decode((string)file_get_contents($rateFile), true) ?: []) : [];
$hits = array_values(array_filter($hits, static fn($time) => $time > time() - 3600));
if (count($hits) >= 5) {
    respond(false, 429);
}
$hits[] = time();
@file_put_contents($rateFile, json_encode($hits), LOCK_EX);

$text = 'New request from tibebu.net (' . date('Y-m-d H:i') . ")\n\n"
    . "Name: $name\nCompany: " . ($company ?: '-') . "\nEmail or phone: $contact\n\n$message\n";
$entry = $text . "\n----------------------------------------\n";

// Time check: the page reports how many seconds passed before sending. Bots send at once, or
// post straight here without it. Blocked requests are kept in case a real one is caught.
$elapsed = $clean('elapsed', 12);
if (!ctype_digit($elapsed) || (int)$elapsed < 4) {
    @file_put_contents($dataDir . '/blocked.log', $entry, FILE_APPEND | LOCK_EX);
    respond(false, 422);
}

// Keep a copy on the server, so a request survives a Telegram outage.
$saved = @file_put_contents($dataDir . '/messages.log', $entry, FILE_APPEND | LOCK_EX) !== false;

$context = stream_context_create(['http' => [
    'method'  => 'POST',
    'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
    'content' => http_build_query(['chat_id' => $config['telegram_chat_id'], 'text' => $text]),
    'timeout' => 8,
]]);
$delivered = @file_get_contents(
    'https://api.telegram.org/bot' . $config['telegram_bot_token'] . '/sendMessage',
    false,
    $context
) !== false;
if (!$delivered) {
    error_log('contact.php: Telegram did not accept a request' . ($saved ? ', it is in messages.log' : ''));
}

respond($saved || $delivered, $saved || $delivered ? 200 : 502);
