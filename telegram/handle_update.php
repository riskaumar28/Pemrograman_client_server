<?php

if (!defined("STUDYMATE_ACCESS")) {
    http_response_code(403);
    exit("Akses ditolak.");
}

require_once __DIR__ . "/api.php";
require_once __DIR__ . "/../ai/assistant.php";

function telegramAmbilPengguna($koneksi, $chatId)
{
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT user_id FROM telegram_users WHERE telegram_chat_id = ?"
    );

    if (!$stmt) {
        throw new RuntimeException("Gagal menyiapkan pencarian akun Telegram.");
    }

    $chatId = (string) $chatId;
    mysqli_stmt_bind_param($stmt, "s", $chatId);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException("Gagal mencari akun Telegram: " . $error);
    }

    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException("Gagal membaca akun Telegram: " . $error);
    }

    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return $user ?: null;
}

function telegramProsesUpdate($koneksi, array $update)
{
    $message = $update["message"] ?? null;

    if (!is_array($message)) {
        return;
    }

    $chatId = $message["chat"]["id"] ?? null;
    $rawText = $message["text"] ?? "";
    $text = is_string($rawText) ? trim($rawText) : "";
    $username = $message["from"]["username"] ?? null;

    if (!$chatId || ($username !== null && !is_string($username))) {
        return;
    }

    if (preg_match('/^\/start(?:@\w+)?(?:\s+([a-f0-9]{32}))?$/i', $text, $matches)) {
        $code = $matches[1] ?? "";

        if ($code === "") {
            try {
                $isLinked = telegramAmbilPengguna($koneksi, $chatId) !== null;
            } catch (Throwable $e) {
                error_log("StudyMate Telegram lookup failed: " . $e->getMessage());
                telegramKirimPesan(
                    $chatId,
                    "Maaf, StudyMate sedang mengalami kendala. Coba lagi nanti."
                );
                return;
            }

            telegramKirimPesan(
                $chatId,
                $isLinked
                    ? "Halo kembali! 🌿 Akunmu sudah terhubung.\n\n"
                        . "Kirim pesan apa saja untuk ngobrol dengan StudyMate AI.\n"
                        . "Ketik /help untuk melihat bantuan."
                    : "Halo! Selamat datang di StudyMate. 🌿\n\n"
                        . "Untuk menghubungkan akun, masuk ke StudyMate, buka menu "
                        . "Telegram, lalu tekan Buka Bot Telegram dan Start."
            );

            return;
        }

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id, user_id, code_hash
             FROM telegram_link_codes
             WHERE expires_at > NOW()
             AND used_at IS NULL"
        );

        if (!$stmt || !mysqli_stmt_execute($stmt)) {
            $error = $stmt ? mysqli_stmt_error($stmt) : mysqli_error($koneksi);
            if ($stmt) {
                mysqli_stmt_close($stmt);
            }
            error_log("StudyMate Telegram link-code lookup failed: " . $error);
            telegramKirimPesan(
                $chatId,
                "Maaf, StudyMate sedang mengalami kendala. Coba lagi nanti."
            );
            return;
        }

        $result = mysqli_stmt_get_result($stmt);
        $matchingCode = null;

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                if (password_verify($code, $row["code_hash"])) {
                    $matchingCode = $row;
                    break;
                }
            }
        }

        mysqli_stmt_close($stmt);

        if (!$matchingCode) {
            telegramKirimPesan(
                $chatId,
                "Kode penghubung tidak valid atau sudah kedaluwarsa. "
                . "Silakan buat kode baru melalui StudyMate."
            );
            return;
        }

        $userId = (int) $matchingCode["user_id"];
        $codeId = (int) $matchingCode["id"];

        if (!mysqli_begin_transaction($koneksi)) {
            error_log("StudyMate Telegram link transaction could not start.");
            telegramKirimPesan(
                $chatId,
                "Maaf, akun belum berhasil dihubungkan. Silakan coba kembali."
            );
            return;
        }

        try {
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

            if (!$stmt) {
                throw new RuntimeException(
                    "Gagal menyiapkan penyimpanan akun Telegram: "
                    . mysqli_error($koneksi)
                );
            }

            $telegramChatId = (string) $chatId;
            mysqli_stmt_bind_param(
                $stmt,
                "iss",
                $userId,
                $telegramChatId,
                $username
            );

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                throw new RuntimeException(
                    "Gagal menyimpan akun Telegram: " . $error
                );
            }

            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE telegram_link_codes
                 SET used_at = NOW()
                 WHERE id = ? AND used_at IS NULL AND expires_at > NOW()"
            );

            if (!$stmt) {
                throw new RuntimeException(
                    "Gagal menyiapkan validasi kode Telegram: "
                    . mysqli_error($koneksi)
                );
            }

            mysqli_stmt_bind_param($stmt, "i", $codeId);

            if (!mysqli_stmt_execute($stmt)
                || mysqli_stmt_affected_rows($stmt) !== 1) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                throw new RuntimeException(
                    "Kode Telegram sudah digunakan atau kedaluwarsa: " . $error
                );
            }

            mysqli_stmt_close($stmt);

            if (!mysqli_commit($koneksi)) {
                throw new RuntimeException("Gagal menyelesaikan tautan Telegram.");
            }

            telegramKirimPesan(
                $chatId,
                "Yeay! 🎉 Akun Telegram kamu berhasil terhubung "
                . "dengan StudyMate.\n\n"
                . "Kamu akan menerima pengingat jadwal kuliah sehari sebelumnya "
                . "serta pengingat tugas sesuai pengaturan di halaman Daftar Tugas. "
                . "Kirim pesan apa saja untuk bertanya kepada StudyMate AI."
            );
        } catch (Throwable $e) {
            mysqli_rollback($koneksi);
            error_log("StudyMate Telegram linking failed: " . $e->getMessage());
            telegramKirimPesan(
                $chatId,
                "Maaf, akun belum berhasil dihubungkan. Silakan coba kembali."
            );
        }

        return;
    }

    if (preg_match('/^\/help(?:@\w+)?$/i', $text)) {
        telegramKirimPesan(
            $chatId,
            "Perintah StudyMate:\n"
            . "/start - Menghubungkan akun\n"
            . "/help - Melihat bantuan\n\n"
            . "Setelah akun terhubung, kirim pesan untuk bertanya kepada "
            . "StudyMate AI. Jadwal kuliah diingatkan sehari sebelumnya dan "
            . "pengingat tugas dapat diatur di halaman Daftar Tugas."
        );
        return;
    }

    try {
        $linkedUser = telegramAmbilPengguna($koneksi, $chatId);
    } catch (Throwable $e) {
        error_log("StudyMate Telegram lookup failed: " . $e->getMessage());
        telegramKirimPesan(
            $chatId,
            "Maaf, StudyMate sedang mengalami kendala. Coba lagi nanti."
        );
        return;
    }

    if (!$linkedUser) {
        telegramKirimPesan(
            $chatId,
            "Akunmu belum terhubung. Masuk ke StudyMate, buka menu "
            . "Telegram, lalu tekan Hubungkan akun Telegram dan Start."
        );
        return;
    }

    if ($text === "") {
        telegramKirimPesan(
            $chatId,
            "Kirim pesan teks atau ketik /help untuk bantuan."
        );
        return;
    }

    $messageLength = preg_match_all("/./us", $text, $characters);

    if ($messageLength === false || $messageLength > 2000) {
        telegramKirimPesan(
            $chatId,
            "Pesan maksimal 2.000 karakter. Silakan ringkas pertanyaanmu."
        );
        return;
    }

    try {
        $reply = aiBuatBalasan(
            $koneksi,
            (int) $linkedUser["user_id"],
            $text
        );

        if (function_exists("mb_strlen") && mb_strlen($reply, "UTF-8") > 4000) {
            $reply = mb_substr($reply, 0, 3990, "UTF-8") . "…";
        } elseif (strlen($reply) > 4000) {
            $reply = substr($reply, 0, 3990) . "...";
        }

        telegramKirimPesan($chatId, $reply);
    } catch (AIConfigurationException $e) {
        error_log("StudyMate Telegram AI configuration: " . $e->getMessage());
        telegramKirimPesan(
            $chatId,
            "Chatbot AI belum siap. Admin StudyMate perlu memeriksa "
            . "konfigurasi layanan AI."
        );
    } catch (Throwable $e) {
        error_log("StudyMate Telegram AI failed: " . $e->getMessage());
        telegramKirimPesan(
            $chatId,
            "Maaf, StudyMate AI belum dapat menjawab saat ini. "
            . "Coba lagi beberapa saat."
        );
    }
}

?>
