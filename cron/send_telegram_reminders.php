<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit("Not found.");
}

date_default_timezone_set(getenv("APP_TIMEZONE") ?: "Asia/Jakarta");

define("STUDYMATE_ACCESS", true);
require_once __DIR__ . "/../config/telegram.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../telegram/api.php";

function reminderAmbilTarget($koneksi, $sql) {
    $stmt = mysqli_prepare($koneksi, $sql);

    if (!$stmt) {
        throw new RuntimeException("Gagal menyiapkan query pengingat.");
    }

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException("Gagal mengambil target pengingat: " . $error);
    }

    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException("Gagal membaca target pengingat: " . $error);
    }

    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    return $rows;
}

function reminderKirimSekali($koneksi, $chatId, $reminderKey, $pesan) {
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT IGNORE INTO telegram_reminders (reminder_key) VALUES (?)"
    );

    if (!$stmt) {
        throw new RuntimeException("Gagal menyiapkan pencatatan pengingat.");
    }

    mysqli_stmt_bind_param($stmt, "s", $reminderKey);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException("Gagal mencatat pengingat: " . $error);
    }

    $claimed = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);

    if (!$claimed) {
        return false;
    }

    if (telegramKirimPesan($chatId, $pesan)) {
        return true;
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "DELETE FROM telegram_reminders WHERE reminder_key = ?"
    );

    if (!$stmt) {
        throw new RuntimeException(
            "Pengingat gagal dikirim dan catatan pengulangannya tidak dapat disiapkan."
        );
    }

    mysqli_stmt_bind_param($stmt, "s", $reminderKey);
    $deleted = mysqli_stmt_execute($stmt);
    $deleteError = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    if (!$deleted) {
        throw new RuntimeException(
            "Pengingat gagal dikirim dan catatan pengulangannya gagal dihapus: "
            . $deleteError
        );
    }

    throw new RuntimeException(
        "Pengingat gagal dikirim ke Telegram; lihat log untuk detail respons API."
    );
}

$lockResult = mysqli_query(
    $koneksi,
    "SELECT GET_LOCK('studymate_telegram_reminders', 0) AS lock_acquired"
);

if (!$lockResult) {
    throw new RuntimeException("Gagal memeriksa lock worker pengingat.");
}

$lockRow = mysqli_fetch_assoc($lockResult);
mysqli_free_result($lockResult);

if ((int) $lockRow["lock_acquired"] !== 1) {
    fwrite(STDOUT, "Worker pengingat lain masih berjalan; tidak ada pekerjaan baru." . PHP_EOL);
    exit(0);
}

$sent = 0;

try {
    if (!mysqli_query(
        $koneksi,
        "CREATE TABLE IF NOT EXISTS telegram_reminders (
            reminder_key VARCHAR(191)
                CHARACTER SET ascii
                COLLATE ascii_bin
                NOT NULL PRIMARY KEY,
            sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB"
    )) {
        throw new RuntimeException(
            "Gagal menyiapkan tabel pencatatan pengingat: " . mysqli_error($koneksi)
        );
    }

    if (!mysqli_query(
        $koneksi,
        "DELETE FROM telegram_reminders
         WHERE sent_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 90 DAY)"
    )) {
        throw new RuntimeException(
            "Gagal membersihkan catatan pengingat lama: " . mysqli_error($koneksi)
        );
    }

    $timezone = new DateTimeZone(getenv("APP_TIMEZONE") ?: "Asia/Jakarta");
    $now = new DateTimeImmutable("now", $timezone);
    $windowStart = $now->modify("-5 minutes");

    $schedules = reminderAmbilTarget(
        $koneksi,
        "SELECT schedules.id, schedules.day_of_week, schedules.start_time,
                schedules.room, courses.course_name,
                telegram_users.telegram_chat_id
         FROM schedules
         INNER JOIN courses ON courses.id = schedules.course_id
         INNER JOIN telegram_users ON telegram_users.user_id = schedules.user_id"
    );

    foreach ($schedules as $schedule) {
        $today = $now->setTime(0, 0);
        $scheduleDay = (int) $schedule["day_of_week"];
        $daysAhead = ($scheduleDay - (int) $now->format("N") + 7) % 7;
        $classDate = $today->modify("+" . $daysAhead . " days");
        $classStart = new DateTimeImmutable(
            $classDate->format("Y-m-d") . " " . $schedule["start_time"],
            $timezone
        );

        if ($classStart <= $now) {
            $classStart = $classStart->modify("+7 days");
        }

        $reminderAt = $classStart->modify("-24 hours");

        if ($reminderAt < $windowStart || $reminderAt > $now) {
            continue;
        }

        $reminderKey = "schedule:"
                     . (int) $schedule["id"]
                     . ":"
                     . $classStart->format("Y-m-d-H-i-s");
        $room = trim((string) ($schedule["room"] ?? ""));
        $message = "Pengingat jadwal kuliah untuk besok 🌿\n\n"
                 . $schedule["course_name"] . "\n"
                 . "Mulai pukul " . $classStart->format("H:i");

        if ($room !== "") {
            $message .= "\nRuang: " . $room;
        }

        if (reminderKirimSekali(
            $koneksi,
            $schedule["telegram_chat_id"],
            $reminderKey,
            $message
        )) {
            $sent++;
        }
    }

    $tasks = reminderAmbilTarget(
        $koneksi,
        "SELECT tasks.id, tasks.title, tasks.deadline, courses.course_name,
                telegram_users.telegram_chat_id
         FROM tasks
         INNER JOIN courses ON courses.id = tasks.course_id
         INNER JOIN telegram_users ON telegram_users.user_id = tasks.user_id
         WHERE COALESCE(LOWER(tasks.status), '') NOT IN ('selesai', 'completed', 'done')"
    );

    foreach ($tasks as $task) {
        $deadline = new DateTimeImmutable($task["deadline"], $timezone);
        $reminderAt = $deadline->modify("-24 hours");

        if ($deadline <= $now || $reminderAt < $windowStart || $reminderAt > $now) {
            continue;
        }

        $reminderKey = "task:"
                     . (int) $task["id"]
                     . ":"
                     . $deadline->format("YmdHis");
        $message = "Pengingat tenggat tugas 📝\n\n"
                 . $task["title"] . "\n"
                 . "Mata kuliah: " . $task["course_name"] . "\n"
                 . "Tenggat: " . $deadline->format("d-m-Y H:i");

        if (reminderKirimSekali(
            $koneksi,
            $task["telegram_chat_id"],
            $reminderKey,
            $message
        )) {
            $sent++;
        }
    }
} finally {
    mysqli_query($koneksi, "SELECT RELEASE_LOCK('studymate_telegram_reminders')");
    mysqli_close($koneksi);
}

fwrite(STDOUT, "Pengingat terkirim: " . $sent . PHP_EOL);

?>
