<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../telegram/index.php");
    exit;
}

$csrfToken = $_POST["csrf_token"] ?? "";

if (!is_string($csrfToken)
    || !isset($_SESSION["csrf_token"])
    || !hash_equals($_SESSION["csrf_token"], $csrfToken)) {
    http_response_code(403);
    exit("Sesi tidak valid. Muat ulang halaman Telegram.");
}

$user_id = (int) $_SESSION["user_id"];

define("STUDYMATE_ACCESS", true);

try {
    require_once __DIR__ . "/../config/telegram.php";
} catch (RuntimeException $e) {
    header("Location: ../telegram/index.php?status=config");
    exit;
}

if (TELEGRAM_BOT_TOKEN === ""
    || strpos(TELEGRAM_BOT_TOKEN, "REPLACE_WITH_") === 0
    || TELEGRAM_WEBHOOK_SECRET === ""
    || strpos(TELEGRAM_WEBHOOK_SECRET, "REPLACE_WITH_") === 0
    || TELEGRAM_BOT_USERNAME === ""
    || strpos(TELEGRAM_BOT_USERNAME, "REPLACE_WITH_") === 0
    || !preg_match('/^[A-Za-z0-9_]{5,32}$/', ltrim(TELEGRAM_BOT_USERNAME, '@'))) {
    header("Location: ../telegram/index.php?status=config");
    exit;
}

// Buat kode acak
$code = bin2hex(random_bytes(16));
$code_hash = password_hash($code, PASSWORD_DEFAULT);

if (!mysqli_begin_transaction($koneksi)) {
    error_log("StudyMate Telegram link-code transaction could not start.");
    http_response_code(500);
    die("Gagal membuat kode penghubung Telegram. Silakan coba kembali.");
}

$delete = mysqli_prepare(
    $koneksi,
    "DELETE FROM telegram_link_codes WHERE user_id = ?"
);
$insert = mysqli_prepare(
    $koneksi,
    "INSERT INTO telegram_link_codes
     (user_id, code_hash, expires_at)
     VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))"
);

if (!$delete || !$insert) {
    if ($delete) {
        mysqli_stmt_close($delete);
    }
    if ($insert) {
        mysqli_stmt_close($insert);
    }
    mysqli_rollback($koneksi);
    error_log("StudyMate Telegram link-code query preparation failed: " . mysqli_error($koneksi));
    http_response_code(500);
    die("Gagal membuat kode penghubung Telegram. Silakan coba kembali.");
}

mysqli_stmt_bind_param($delete, "i", $user_id);
$deleted = mysqli_stmt_execute($delete);
$deleteError = mysqli_stmt_error($delete);
mysqli_stmt_close($delete);

mysqli_stmt_bind_param($insert, "is", $user_id, $code_hash);
$inserted = $deleted && mysqli_stmt_execute($insert);
$insertError = mysqli_stmt_error($insert);
mysqli_stmt_close($insert);

if ($inserted && mysqli_commit($koneksi)) {
    $botUsername = ltrim(TELEGRAM_BOT_USERNAME, "@");
    header(
        "Location: https://t.me/"
        . rawurlencode($botUsername)
        . "?start="
        . rawurlencode($code)
    );
    exit;
}

mysqli_rollback($koneksi);
error_log(
    "StudyMate Telegram link-code creation failed: "
    . ($deleted ? $insertError : $deleteError)
);
http_response_code(500);
die("Gagal membuat kode penghubung Telegram. Silakan coba kembali.");
?>
