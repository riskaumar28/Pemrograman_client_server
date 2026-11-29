<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

define("STUDYMATE_ACCESS", true);
require_once __DIR__ . "/../config/database.php";

$userId = (int) $_SESSION["user_id"];
$_SESSION["csrf_token"] = $_SESSION["csrf_token"] ?? bin2hex(random_bytes(32));
$csrfToken = $_SESSION["csrf_token"];
$telegramReady = false;
$botUsername = "";

try {
    require_once __DIR__ . "/../config/telegram.php";
    $telegramReady = TELEGRAM_BOT_TOKEN !== ""
        && strpos(TELEGRAM_BOT_TOKEN, "REPLACE_WITH_") !== 0
        && TELEGRAM_WEBHOOK_SECRET !== ""
        && strpos(TELEGRAM_WEBHOOK_SECRET, "REPLACE_WITH_") !== 0
        && TELEGRAM_BOT_USERNAME !== ""
        && strpos(TELEGRAM_BOT_USERNAME, "REPLACE_WITH_") !== 0;
    $botUsername = TELEGRAM_BOT_USERNAME;
} catch (RuntimeException $e) {
    $telegramReady = false;
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT username FROM telegram_users WHERE user_id = ? LIMIT 1"
);

if (!$stmt) {
    throw new RuntimeException("Gagal memeriksa status Telegram: " . mysqli_error($koneksi));
}

mysqli_stmt_bind_param($stmt, "i", $userId);

if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    throw new RuntimeException("Gagal memeriksa status Telegram: " . $error);
}

$result = mysqli_stmt_get_result($stmt);
$telegramAccount = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
mysqli_close($koneksi);

if ($telegramAccount) {
    unset($_SESSION["telegram_link_code"]);
    unset($_SESSION["telegram_link_expires_at"]);
}

$codeExpired = isset($_SESSION["telegram_link_expires_at"])
    && $_SESSION["telegram_link_expires_at"] <= time();

if ($codeExpired) {
    unset($_SESSION["telegram_link_code"]);
    unset($_SESSION["telegram_link_expires_at"]);
}

$code = $_SESSION["telegram_link_code"] ?? "";
$telegramLink = $telegramReady && $code !== ""
    ? "https://t.me/" . $botUsername . "?start=" . urlencode($code)
    : "";
$notice = $_GET["status"] ?? "";

function telegramAman($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungkan Telegram - StudyMate</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/telegram.css?v=1">
</head>
<body>
<main class="telegram-setup">
    <a class="telegram-back" href="../dashboard.php">← Kembali ke StudyMate</a>
    <section class="telegram-card">
        <div class="telegram-heading-icon">♧</div>
        <p class="telegram-eyebrow">PENGINGAT LANGSUNG KE PONSEL</p>
        <h1>Hubungkan Telegram</h1>
        <p class="telegram-lead">
            Hubungkan bot sekali untuk menerima pengingat jadwal kuliah dan
            tenggat tugas, serta bertanya kepada StudyMate AI lewat Telegram.
        </p>

        <?php if ($telegramAccount): ?>
            <div class="telegram-status connected" role="status">
                <span class="status-dot"></span>
                <div>
                    <strong>Telegram sudah terhubung</strong>
                    <span>
                        <?= $telegramAccount["username"]
                            ? "@" . telegramAman($telegramAccount["username"])
                            : "Akun Telegram kamu aktif" ?>
                    </span>
                </div>
            </div>
            <ol class="telegram-steps">
                <li>Buka chat dengan bot yang sama jika belum terbuka.</li>
                <li>Kirim pesan untuk bertanya atau ketik <code>/help</code>.</li>
                <li>Di XAMPP, biarkan worker polling Telegram tetap berjalan agar pengingat otomatis diperiksa.</li>
            </ol>
            <a class="telegram-secondary" href="../tecnotif.php">
                Cek notifikasi Telegram
            </a>
            <a class="telegram-primary" href="../dashboard.php">Selesai</a>
        <?php elseif (!$telegramReady): ?>
            <div class="telegram-status warning" role="alert">
                <strong>Bot belum dikonfigurasi</strong>
                <span>
                    Admin perlu mengatur token, username bot, dan webhook secret
                    di <code>config/telegram.local.php</code>.
                </span>
            </div>
            <a class="telegram-secondary" href="../dashboard.php">Kembali ke dashboard</a>
        <?php elseif ($telegramLink !== ""): ?>
            <?php if ($codeExpired || $notice === "expired"): ?>
                <div class="telegram-status warning" role="alert">
                    Kode taut sudah kedaluwarsa. Buat kode baru untuk melanjutkan.
                </div>
            <?php endif; ?>
            <div class="telegram-status pending" role="status">
                <span class="status-dot"></span>
                <div>
                    <strong>Menunggu kamu menekan Start</strong>
                    <span>Kode ini hanya berlaku selama 10 menit.</span>
                </div>
            </div>
            <a class="telegram-primary" href="<?= telegramAman($telegramLink) ?>"
               target="_blank" rel="noopener noreferrer">
                Buka Telegram dan tekan Start
            </a>
            <p class="telegram-hint">
                Setelah menekan Start, kembali ke halaman ini dan periksa status.
            </p>
            <a class="telegram-secondary" href="index.php">Saya sudah menekan Start</a>
            <form action="../process/telegram_link_process.php" method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= telegramAman($csrfToken) ?>">
                <button class="telegram-text-button" type="submit">
                    Buat kode baru
                </button>
            </form>
        <?php elseif ($codeExpired): ?>
            <div class="telegram-status warning" role="alert">
                Kode taut sudah kedaluwarsa. Buat kode baru untuk melanjutkan.
            </div>
            <form action="../process/telegram_link_process.php" method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= telegramAman($csrfToken) ?>">
                <button class="telegram-primary" type="submit">
                    Buat kode penghubung baru
                </button>
            </form>
        <?php else: ?>
            <div class="telegram-status ready">
                <span class="status-dot"></span>
                <div>
                    <strong>Bot siap dihubungkan</strong>
                    <span>Prosesnya hanya perlu beberapa langkah.</span>
                </div>
            </div>
            <ol class="telegram-steps">
                <li>Tekan tombol di bawah untuk membuat kode aman.</li>
                <li>Telegram akan terbuka; tekan tombol <strong>Start</strong>.</li>
                <li>Kembali ke StudyMate untuk memastikan statusnya terhubung.</li>
            </ol>
            <form action="../process/telegram_link_process.php" method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= telegramAman($csrfToken) ?>">
                <button class="telegram-primary" type="submit">
                    Hubungkan akun Telegram
                </button>
            </form>
        <?php endif; ?>

        <div class="telegram-requirement">
            <strong>Perlu diketahui</strong>
            <p>
                Untuk menerima pesan, webhook StudyMate harus dapat diakses
                melalui HTTPS publik. Alamat localhost saja tidak dapat menerima
                pesan dari Telegram.
            </p>
            <a href="../cron/README.md" target="_blank" rel="noopener noreferrer">
                Lihat panduan pengaturan bot
            </a>
        </div>
    </section>
</main>
</body>
</html>
