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

            if ($isLinked) {
                $linkedUser = telegramAmbilPengguna($koneksi, $chatId);
                $accountLabel = "akun lama";

                if ($linkedUser) {
                    $stmt = mysqli_prepare(
                        $koneksi,
                        "SELECT name, email FROM users WHERE id = ?"
                    );

                    if ($stmt) {
                        $linkedUserId = (int) $linkedUser["user_id"];
                        mysqli_stmt_bind_param($stmt, "i", $linkedUserId);

                        if (mysqli_stmt_execute($stmt)) {
                            $result = mysqli_stmt_get_result($stmt);
                            $account = $result ? mysqli_fetch_assoc($result) : null;

                            if ($account) {
                                $accountLabel = $account["name"] . " (" . $account["email"] . ")";
                            }
                        }

                        mysqli_stmt_close($stmt);
                    }
                }

                telegramKirimPesan(
                    $chatId,
                    "Halo kembali! 🌿 Akunmu masih terhubung sebagai:\n"
                    . $accountLabel
                    . "\n\nGunakan tombol tautan ulang di halaman Telegram StudyMate "
                    . "untuk menggantinya dengan akun web yang sedang login.\n"
                    . "Kirim /akun untuk melihat tautan atau /help untuk bantuan."
                );
            } else {
                telegramKirimPesan(
                    $chatId,
                    "Halo! Selamat datang di StudyMate. 🌿\n\n"
                        . "Untuk menghubungkan akun, masuk ke StudyMate, buka menu "
                        . "Telegram, lalu tekan Hubungkan Akun dan Start."
                );
            }

            return;
        }

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id, user_id, code_hash
             FROM telegram_link_codes"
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
            try {
                $alreadyLinked = telegramAmbilPengguna($koneksi, $chatId) !== null;
            } catch (Throwable $e) {
                error_log("StudyMate Telegram lookup failed: " . $e->getMessage());
                $alreadyLinked = false;
            }

            telegramKirimPesan(
                $chatId,
                $alreadyLinked
                    ? "Akun Telegram kamu sudah terhubung dengan StudyMate. "
                        . "Silakan kirim pesan atau ketik /help."
                    : "Kode penghubung tidak valid. Silakan buka kembali "
                        . "menu Telegram di StudyMate dan tekan tombol tautan akun terbaru."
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
            $telegramChatId = (string) $chatId;

            $stmt = mysqli_prepare(
                $koneksi,
                "DELETE FROM telegram_users
                 WHERE user_id = ? OR telegram_chat_id = ?"
            );

            if (!$stmt) {
                throw new RuntimeException(
                    "Gagal menyiapkan pembaruan tautan Telegram: "
                    . mysqli_error($koneksi)
                );
            }

            mysqli_stmt_bind_param($stmt, "is", $userId, $telegramChatId);

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                throw new RuntimeException("Gagal memperbarui tautan Telegram: " . $error);
            }

            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO telegram_users
                 (user_id, telegram_chat_id, username)
                 VALUES (?, ?, ?)"
            );

            if (!$stmt) {
                throw new RuntimeException(
                    "Gagal menyiapkan penyimpanan akun Telegram: "
                    . mysqli_error($koneksi)
                );
            }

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
                 WHERE id = ?"
            );

            if (!$stmt) {
                throw new RuntimeException(
                    "Gagal menyiapkan validasi kode Telegram: "
                    . mysqli_error($koneksi)
                );
            }

            mysqli_stmt_bind_param($stmt, "i", $codeId);

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                throw new RuntimeException(
                    "Kode Telegram tidak dapat divalidasi: " . $error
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

    if (preg_match('/^\/akun(?:@\w+)?$/i', $text)) {
        try {
            $linkedUser = telegramAmbilPengguna($koneksi, $chatId);
        } catch (Throwable $e) {
            error_log("StudyMate Telegram account lookup failed: " . $e->getMessage());
            telegramKirimPesan($chatId, "Maaf, data akun Telegram belum dapat dibaca.");
            return;
        }

        if (!$linkedUser) {
            telegramKirimPesan(
                $chatId,
                "Chat ini belum terhubung ke akun StudyMate. "
                . "Masuk ke akun web, buka menu Telegram, lalu gunakan tombol tautan."
            );
            return;
        }

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT name, email FROM users WHERE id = ?"
        );

        if ($stmt) {
            $linkedUserId = (int) $linkedUser["user_id"];
            mysqli_stmt_bind_param($stmt, "i", $linkedUserId);

            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
                $account = $result ? mysqli_fetch_assoc($result) : null;

                if ($account) {
                    telegramKirimPesan(
                        $chatId,
                        "Akun Telegram saat ini:\n"
                        . "Nama: " . $account["name"] . "\n"
                        . "Email: " . $account["email"]
                        . "\n\nUntuk mengganti akun, gunakan tombol tautan ulang di halaman Telegram StudyMate."
                    );
                    mysqli_stmt_close($stmt);
                    return;
                }
            }

            mysqli_stmt_close($stmt);
        }

        telegramKirimPesan($chatId, "Akun terhubung tidak dapat ditemukan. Silakan tautkan ulang dari StudyMate.");
        return;
    }

    if (preg_match('/^\/lepaskan(?:@\w+)?$/i', $text)) {
        $stmt = mysqli_prepare(
            $koneksi,
            "DELETE FROM telegram_users WHERE telegram_chat_id = ?"
        );

        if ($stmt) {
            $telegramChatId = (string) $chatId;
            mysqli_stmt_bind_param($stmt, "s", $telegramChatId);
            $deleted = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($deleted) {
                telegramKirimPesan(
                    $chatId,
                    "Tautan akun berhasil dilepaskan. "
                    . "Masuk ke akun web lalu gunakan tombol Hubungkan Telegram untuk menautkan akun baru."
                );
                return;
            }
        }

        telegramKirimPesan($chatId, "Tautan akun belum dapat dilepaskan. Coba lagi nanti.");
        return;
    }

    if (preg_match('/^\/help(?:@\w+)?$/i', $text)) {
        telegramKirimPesan(
            $chatId,
            "Perintah StudyMate:\n"
            . "/start - Menghubungkan akun\n"
            . "/akun - Melihat akun StudyMate yang terhubung\n"
            . "/lepaskan - Melepaskan tautan akun saat ini\n"
            . "/jadwal - Menampilkan jadwal kuliah hari ini\n"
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

    if (preg_match('/^\/jadwal(?:@\w+)?(?:\s+hari\s+ini)?$/i', $text)) {
        $timezone = new DateTimeZone(getenv("APP_TIMEZONE") ?: "Asia/Jakarta");
        $today = new DateTimeImmutable("now", $timezone);
        $dayOfWeek = (int) $today->format("N");
        $dayNames = [
            1 => "Senin", "Selasa", "Rabu", "Kamis",
            "Jumat", "Sabtu", "Minggu"
        ];

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT courses.course_name, schedules.start_time,
                    schedules.end_time, schedules.room
             FROM schedules
             INNER JOIN courses ON courses.id = schedules.course_id
             WHERE schedules.user_id = ? AND schedules.day_of_week = ?
             ORDER BY schedules.start_time, courses.course_name"
        );

        if (!$stmt) {
            error_log("StudyMate Telegram schedule lookup failed: " . mysqli_error($koneksi));
            telegramKirimPesan($chatId, "Maaf, jadwal hari ini belum dapat dibaca. Coba lagi nanti.");
            return;
        }

        $userId = (int) $linkedUser["user_id"];
        mysqli_stmt_bind_param($stmt, "ii", $userId, $dayOfWeek);

        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            error_log("StudyMate Telegram schedule lookup failed: " . $error);
            telegramKirimPesan($chatId, "Maaf, jadwal hari ini belum dapat dibaca. Coba lagi nanti.");
            return;
        }

        $result = mysqli_stmt_get_result($stmt);
        $schedules = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
        mysqli_stmt_close($stmt);

        $heading = "Jadwal hari " . $dayNames[$dayOfWeek]
            . " (" . $today->format("d-m-Y") . ")";

        if (!$schedules) {
            telegramKirimPesan(
                $chatId,
                $heading . "\n\nTidak ada jadwal kuliah hari ini."
            );
            return;
        }

        $message = $heading . "\n";
        foreach ($schedules as $index => $schedule) {
            $room = trim((string) ($schedule["room"] ?? ""));
            $message .= "\n" . ($index + 1) . ". " . $schedule["course_name"]
                . "\n   " . substr($schedule["start_time"], 0, 5)
                . "-" . substr($schedule["end_time"], 0, 5);

            if ($room !== "") {
                $message .= " | " . $room;
            }
        }

        telegramKirimPesan($chatId, $message);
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
