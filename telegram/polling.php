<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit("Not found.");
}

date_default_timezone_set(getenv("APP_TIMEZONE") ?: "Asia/Jakarta");
set_time_limit(0);

define("STUDYMATE_ACCESS", true);
require_once __DIR__ . "/../config/telegram.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/handle_update.php";
require_once __DIR__ . "/../cron/send_telegram_reminders.php";

$lockResult = mysqli_query(
    $koneksi,
    "SELECT GET_LOCK('studymate_telegram_polling', 0) AS lock_acquired"
);

if (!$lockResult) {
    throw new RuntimeException("Gagal memeriksa lock Telegram polling.");
}

$lockRow = mysqli_fetch_assoc($lockResult);
mysqli_free_result($lockResult);

if ((int) $lockRow["lock_acquired"] !== 1) {
    fwrite(STDERR, "Polling Telegram lain sudah berjalan untuk database ini." . PHP_EOL);
    exit(1);
}

try {
    $webhookInfo = telegramApiRequest("getWebhookInfo");

    if (!empty($webhookInfo["url"])) {
        $parts = parse_url($webhookInfo["url"]);
        $host = is_array($parts) ? ($parts["host"] ?? "tidak diketahui") : "tidak diketahui";
        throw new RuntimeException(
            "Bot masih memakai webhook di " . $host . ". "
            . "Hapus webhook terlebih dahulu sebelum memakai polling lokal."
        );
    }

    telegramApiRequest(
        "setMyCommands",
        [
            "commands" => json_encode([
                ["command" => "start", "description" => "Menghubungkan akun StudyMate"],
                ["command" => "akun", "description" => "Melihat akun yang terhubung"],
                ["command" => "jadwal", "description" => "Melihat jadwal kuliah hari ini"],
                ["command" => "lepaskan", "description" => "Melepaskan tautan akun"],
                ["command" => "help", "description" => "Melihat bantuan bot"],
            ], JSON_UNESCAPED_UNICODE)
        ]
    );

    if (in_array("--check", $argv, true)) {
        fwrite(STDOUT, "Telegram polling siap; tidak ada webhook terdaftar." . PHP_EOL);
    } else {
        fwrite(
            STDOUT,
            "Polling Telegram dan pengingat aktif. Kirim /start atau pesan ke bot. "
            . "Tekan Ctrl+C untuk berhenti." . PHP_EOL
        );

        $offset = 0;
        $nextReminderCheck = 0;

        while (true) {
            if (time() >= $nextReminderCheck) {
                $nextReminderCheck = time() + 60;

                try {
                    $sent = reminderJalankan($koneksi);

                    if ($sent > 0) {
                        fwrite(
                            STDOUT,
                            "Pengingat Telegram terkirim: " . $sent . PHP_EOL
                        );
                    }
                } catch (Throwable $e) {
                    error_log("StudyMate scheduled reminder failed: " . $e->getMessage());
                    fwrite(
                        STDERR,
                        "Pengingat gagal diperiksa: " . $e->getMessage() . PHP_EOL
                    );
                }
            }

            try {
                $updates = telegramApiRequest(
                    "getUpdates",
                    [
                        "offset" => $offset,
                        "timeout" => 25,
                        "allowed_updates" => json_encode(["message"])
                    ],
                    35
                );

                if (!is_array($updates)) {
                    throw new RuntimeException("Telegram mengirim daftar update yang tidak valid.");
                }

                foreach ($updates as $update) {
                    if (!is_array($update) || !isset($update["update_id"])) {
                        error_log("StudyMate Telegram polling received a malformed update.");
                        continue;
                    }

                    telegramProsesUpdate($koneksi, $update);
                    $offset = (int) $update["update_id"] + 1;
                }
            } catch (Throwable $e) {
                error_log("StudyMate Telegram polling error: " . $e->getMessage());
                fwrite(STDERR, $e->getMessage() . PHP_EOL);
                sleep(5);
            }
        }
    }
} finally {
    mysqli_query($koneksi, "SELECT RELEASE_LOCK('studymate_telegram_polling')");
    mysqli_close($koneksi);
}

?>
