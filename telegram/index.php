
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_SESSION["telegram_link_code"])) {
    header("Location: ../dashboard.php");
    exit;
}

$code = $_SESSION["telegram_link_code"];

$botUsername = "StudyMateReminderBot";
$telegramLink = "https://t.me/" . $botUsername
              . "?start=" . urlencode($code);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungkan Telegram - StudyMate</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

    <main class="dashboard-content">
        <h1>Hubungkan Telegram 🌿</h1>

        <p>
            Hubungkan akun Telegram kamu dengan StudyMate
            agar bisa menerima pengingat jadwal dan tugas.
        </p>

        <h3>Kode Penghubung</h3>

        <p style="font-size: 24px; font-weight: bold;">
            <?php echo htmlspecialchars($code); ?>
        </p>

        <p>
            Kode ini hanya berlaku selama 10 menit.
        </p>

        <a href="<?php echo htmlspecialchars($telegramLink); ?>"
           target="_blank"
           rel="noopener noreferrer">
            Buka Bot Telegram
        </a>

        <p>
            Setelah Telegram terbuka, tekan tombol Start
            untuk mengirim kode penghubung.
        </p>

        <a href="../dashboard.php">Kembali ke Dashboard</a>
    </main>

</body>
</html>
