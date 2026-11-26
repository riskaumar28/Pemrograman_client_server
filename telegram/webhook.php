
<?php

define("STUDYMATE_ACCESS", true);

require_once __DIR__ . "/../config/telegram.php";
require_once __DIR__ . "/../config/database.php";

// Periksa keamanan webhook
$secret = $_SERVER["HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN"] ?? "";

if (!hash_equals(TELEGRAM_WEBHOOK_SECRET, $secret)) {
    http_response_code(403);
    exit("Akses ditolak");
}

// Ambil pesan Telegram
$input = file_get_contents("php://input");
$update = json_decode($input, true);

$message = $update["message"] ?? null;

if (!$message) {
    http_response_code(200);
    exit("OK");
}

$chatId = $message["chat"]["id"] ?? null;
$text = trim($message["text"] ?? "");
$username = $message["from"]["username"] ?? null;

if (!$chatId) {
    http_response_code(200);
    exit("OK");
}

// Fungsi mengirim balasan
function kirimPesan($chatId, $pesan) {
    $url = "https://api.telegram.org/bot"
         . TELEGRAM_BOT_TOKEN
         . "/sendMessage";

    $data = [
        "chat_id" => $chatId,
        "text" => $pesan
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20
    ]);

    curl_exec($ch);
    curl_close($ch);
}

// Proses perintah /start
if (preg_match('/^\/start(?:@\w+)?(?:\s+([a-f0-9]{32}))?$/i', $text, $matches)) {

    $code = $matches[1] ?? "";

    if ($code === "") {
        kirimPesan(
            $chatId,
            "Halo! Selamat datang di StudyMate. 🌿\n\n"
            . "Untuk menghubungkan akun, buka halaman Telegram "
            . "di dashboard StudyMate dan tekan tombol Buka Bot Telegram."
        );

    } else {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id, user_id, code_hash
             FROM telegram_link_codes
             WHERE expires_at > NOW()
             AND used_at IS NULL"
        );

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $kodeCocok = null;

        while ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($code, $row["code_hash"])) {
                $kodeCocok = $row;
                break;
            }
        }

        mysqli_stmt_close($stmt);

        if (!$kodeCocok) {
            kirimPesan(
                $chatId,
                "Kode penghubung tidak valid atau sudah kedaluwarsa. "
                . "Silakan buat kode baru melalui StudyMate."
            );

        } else {
            $userId = (int) $kodeCocok["user_id"];
            $codeId = (int) $kodeCocok["id"];

            mysqli_begin_transaction($koneksi);

            try {
                // Simpan hubungan akun Telegram
                $stmt = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO telegram_users
                    (user_id, telegram_chat_id, username)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    user_id = VALUES(user_id),
                    telegram_chat_id = VALUES(telegram_chat_id),
                    username = VALUES(username)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "iis",
                    $userId,
                    $chatId,
                    $username
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Gagal menyimpan akun Telegram.");
                }

                mysqli_stmt_close($stmt);

                // Tandai kode sudah digunakan
                $stmt = mysqli_prepare(
                    $koneksi,
                    "UPDATE telegram_link_codes
                     SET used_at = NOW()
                     WHERE id = ? AND used_at IS NULL"
                );

                mysqli_stmt_bind_param($stmt, "i", $codeId);

                if (!mysqli_stmt_execute($stmt)
                    || mysqli_stmt_affected_rows($stmt) !== 1) {
                    throw new Exception("Kode sudah digunakan.");
                }

                mysqli_stmt_close($stmt);

                mysqli_commit($koneksi);

                kirimPesan(
                    $chatId,
                    "Yeay! 🎉 Akun Telegram kamu berhasil terhubung "
                    . "dengan StudyMate.\n\n"
                    . "Sekarang kamu bisa menerima pengingat akademik "
                    . "melalui Telegram."
                );

            } catch (Throwable $e) {
                mysqli_rollback($koneksi);

                kirimPesan(
                    $chatId,
                    "Maaf, akun belum berhasil dihubungkan. "
                    . "Silakan coba kembali."
                );
            }
        }
    }

} elseif ($text === "/help") {
    kirimPesan(
        $chatId,
        "Perintah StudyMate:\n"
        . "/start - Menghubungkan akun\n"
        . "/help - Melihat bantuan"
    );

} else {
    kirimPesan(
        $chatId,
        "Ketik /help untuk melihat bantuan StudyMate. 🌿"
    );
}

http_response_code(200);
echo "OK";

?>
