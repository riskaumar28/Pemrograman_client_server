<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

define("STUDYMATE_ACCESS", true);
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/telegram/api.php";

$userId = (int) $_SESSION["user_id"];
$_SESSION["csrf_token"] = $_SESSION["csrf_token"] ?? bin2hex(random_bytes(32));
$csrfToken = $_SESSION["csrf_token"];
$telegramReady = false;
$configurationError = false;

try {
    require_once __DIR__ . "/config/telegram.php";
    $telegramReady = TELEGRAM_BOT_TOKEN !== ""
        && strpos(TELEGRAM_BOT_TOKEN, "REPLACE_WITH_") !== 0
        && TELEGRAM_WEBHOOK_SECRET !== ""
        && strpos(TELEGRAM_WEBHOOK_SECRET, "REPLACE_WITH_") !== 0
        && TELEGRAM_BOT_USERNAME !== ""
        && strpos(TELEGRAM_BOT_USERNAME, "REPLACE_WITH_") !== 0;
} catch (RuntimeException $e) {
    $configurationError = true;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(403);
        exit("Sesi tidak valid. Muat ulang halaman lalu coba kembali.");
    }

    if (!$telegramReady) {
        $_SESSION["tecnotif_result"] = "config";
        header("Location: tecnotif.php");
        exit;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT telegram_chat_id
         FROM telegram_users
         WHERE user_id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        error_log("StudyMate test notification query preparation failed: " . mysqli_error($koneksi));
        http_response_code(500);
        exit("Gagal memeriksa akun Telegram. Silakan coba kembali.");
    }

    mysqli_stmt_bind_param($stmt, "i", $userId);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        error_log("StudyMate test notification account lookup failed: " . $error);
        http_response_code(500);
        exit("Gagal memeriksa akun Telegram. Silakan coba kembali.");
    }

    $result = mysqli_stmt_get_result($stmt);
    $telegramAccount = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$telegramAccount) {
        $_SESSION["tecnotif_result"] = "unlinked";
        header("Location: tecnotif.php");
        exit;
    }

    date_default_timezone_set(getenv("APP_TIMEZONE") ?: "Asia/Jakarta");
    $message = "🔔 Tes notifikasi StudyMate\n\n"
             . "Bot berhasil mengirim pesan ke akun Telegram kamu.\n"
             . "Waktu tes: " . date("d-m-Y H:i") . "\n\n"
             . "Ini hanya pesan uji coba, bukan pengingat jadwal.";

    if (telegramKirimPesan($telegramAccount["telegram_chat_id"], $message)) {
        $_SESSION["tecnotif_result"] = "sent";
    } else {
        $_SESSION["tecnotif_result"] = "failed";
    }

    header("Location: tecnotif.php");
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT username FROM telegram_users WHERE user_id = ? LIMIT 1"
);

if (!$stmt) {
    throw new RuntimeException("Gagal memeriksa akun Telegram: " . mysqli_error($koneksi));
}

mysqli_stmt_bind_param($stmt, "i", $userId);

if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    throw new RuntimeException("Gagal memeriksa akun Telegram: " . $error);
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    throw new RuntimeException("Gagal membaca akun Telegram: " . $error);
}

$telegramAccount = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
mysqli_close($koneksi);

$notificationResult = $_SESSION["tecnotif_result"] ?? "";
unset($_SESSION["tecnotif_result"]);

function tecnotifAman($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tes Notifikasi Telegram - StudyMate</title>
    <link rel="stylesheet" href="assets/css/dashboard.css?v=6">
    <link rel="stylesheet" href="assets/css/telegram.css?v=1">
</head>
<body>
<main class="telegram-setup">
    <a class="telegram-back" href="telegram/index.php">← Kembali ke Telegram</a>
    <section class="telegram-card">
        <div class="telegram-heading-icon">🔔</div>
        <p class="telegram-eyebrow">PEMERIKSAAN PENGINGAT</p>
        <h1>Tes Notifikasi Telegram</h1>
        <p class="telegram-lead">
            Kirim satu pesan uji coba ke Telegram yang sudah terhubung untuk
            memastikan bot dapat mengirim pesan.
        </p>

        <?php if ($notificationResult === "sent"): ?>
            <div class="telegram-status connected" role="status">
                <span class="status-dot"></span>
                <div>
                    <strong>Pesan uji berhasil dikirim</strong>
                    <span>Buka chat StudyMate di Telegram untuk memeriksanya.</span>
                </div>
            </div>
        <?php elseif ($notificationResult === "failed"): ?>
            <div class="telegram-status warning" role="alert">
                <strong>Pesan uji gagal dikirim</strong>
                <span>
                    Pastikan bot tidak diblokir dan periksa token bot serta log
                    error server.
                </span>
            </div>
        <?php elseif ($notificationResult === "config" || $configurationError || !$telegramReady): ?>
            <div class="telegram-status warning" role="alert">
                <strong>Konfigurasi bot belum lengkap</strong>
                <span>
                    Admin perlu memeriksa pengaturan Telegram di
                    <code>config/telegram.local.php</code>.
                </span>
            </div>
        <?php elseif ($notificationResult === "unlinked"): ?>
            <div class="telegram-status warning" role="alert">
                <strong>Akun Telegram belum terhubung</strong>
                <span>Hubungkan akun terlebih dahulu sebelum mengirim tes.</span>
            </div>
        <?php endif; ?>

        <?php if ($telegramAccount): ?>
            <div class="telegram-status connected">
                <span class="status-dot"></span>
                <div>
                    <strong>Akun Telegram terhubung</strong>
                    <span>
                        <?= $telegramAccount["username"]
                            ? "@" . tecnotifAman($telegramAccount["username"])
                            : "Penerima notifikasi StudyMate" ?>
                    </span>
                </div>
            </div>

            <?php if ($telegramReady): ?>
                <form method="POST" action="tecnotif.php">
                    <input type="hidden" name="csrf_token"
                           value="<?= tecnotifAman($csrfToken) ?>">
                    <button class="telegram-primary" type="submit">
                        Kirim tes notifikasi
                    </button>
                </form>
            <?php endif; ?>
        <?php else: ?>
            <div class="telegram-status warning">
                <strong>Belum ada akun Telegram yang terhubung</strong>
                <span>Hubungkan bot terlebih dahulu agar pesan uji bisa dikirim.</span>
            </div>
            <a class="telegram-primary" href="telegram/index.php">
                Hubungkan Telegram
            </a>
        <?php endif; ?>

        <div class="telegram-requirement">
            <strong>Catatan</strong>
            <p>
                Halaman ini hanya menguji pengiriman pesan Telegram. Pengingat
                jadwal dan tugas tetap memerlukan worker pengingat yang berjalan
                sesuai jadwal.
            </p>
            <a href="cron/README.md" target="_blank" rel="noopener noreferrer">
                Lihat panduan worker pengingat
            </a>
        </div>
    </section>
</main>
</body>
</html>
