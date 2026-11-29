<?php

define("STUDYMATE_ACCESS", true);

require_once __DIR__ . "/../config/telegram.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/handle_update.php";

$secret = $_SERVER["HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN"] ?? "";

if (!is_string($secret) || !hash_equals(TELEGRAM_WEBHOOK_SECRET, $secret)) {
    http_response_code(403);
    exit("Akses ditolak");
}

$input = file_get_contents("php://input");
$update = json_decode($input, true);

if (!is_array($update)) {
    http_response_code(400);
    exit("Permintaan Telegram tidak valid.");
}

try {
    telegramProsesUpdate($koneksi, $update);
} catch (Throwable $e) {
    error_log("StudyMate Telegram webhook failed: " . $e->getMessage());
    http_response_code(500);
    exit("Gagal memproses update.");
}

http_response_code(200);
echo "OK";

?>
