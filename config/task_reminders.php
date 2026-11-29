<?php

function taskReminderSiapkanTabel($koneksi)
{
    $created = mysqli_query(
        $koneksi,
        "CREATE TABLE IF NOT EXISTS task_reminder_settings (
            user_id INT NOT NULL PRIMARY KEY,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            interval_minutes INT UNSIGNED NOT NULL DEFAULT 1440,
            repeat_count TINYINT UNSIGNED NOT NULL DEFAULT 3,
            reminder_started_at DATETIME NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB"
    );

    if (!$created) {
        throw new RuntimeException(
            "Gagal menyiapkan pengaturan pengingat tugas: "
            . mysqli_error($koneksi)
        );
    }

    $columnResult = mysqli_query(
        $koneksi,
        "SHOW COLUMNS FROM task_reminder_settings LIKE 'reminder_started_at'"
    );

    if (!$columnResult) {
        throw new RuntimeException(
            "Gagal memeriksa kolom awal pengingat: " . mysqli_error($koneksi)
        );
    }

    $column = mysqli_fetch_assoc($columnResult);
    mysqli_free_result($columnResult);

    if (!$column && !mysqli_query(
        $koneksi,
        "ALTER TABLE task_reminder_settings
         ADD COLUMN reminder_started_at DATETIME NULL"
    )) {
        $columnResult = mysqli_query(
            $koneksi,
            "SHOW COLUMNS FROM task_reminder_settings LIKE 'reminder_started_at'"
        );

        if (!$columnResult || mysqli_num_rows($columnResult) === 0) {
            $error = mysqli_error($koneksi);
            if ($columnResult) {
                mysqli_free_result($columnResult);
            }
            throw new RuntimeException(
                "Gagal menambahkan waktu mulai pengingat: " . $error
            );
        }

        $column = mysqli_fetch_assoc($columnResult);
        mysqli_free_result($columnResult);
    }

    $columnDefault = strtolower(
        str_replace(
            ["(", ")"],
            "",
            (string) ($column["Default"] ?? "")
        )
    );

    if (!$column
        || $column["Null"] === "YES"
        || $columnDefault === "current_timestamp") {
        if (!mysqli_query(
            $koneksi,
            "UPDATE task_reminder_settings
             SET reminder_started_at = UTC_TIMESTAMP()"
        ) || !mysqli_query(
            $koneksi,
            "ALTER TABLE task_reminder_settings
             MODIFY COLUMN reminder_started_at DATETIME NOT NULL"
        )) {
            throw new RuntimeException(
                "Gagal menginisialisasi waktu mulai pengingat: "
                . mysqli_error($koneksi)
            );
        }
    } elseif (!mysqli_query(
        $koneksi,
        "UPDATE task_reminder_settings
         SET reminder_started_at = UTC_TIMESTAMP()
         WHERE reminder_started_at IS NULL"
    )) {
        throw new RuntimeException(
            "Gagal memperbarui waktu mulai pengingat: "
            . mysqli_error($koneksi)
        );
    }

    if (!mysqli_query(
        $koneksi,
        "INSERT IGNORE INTO task_reminder_settings
            (user_id, reminder_started_at)
         SELECT DISTINCT tasks.user_id
              , UTC_TIMESTAMP()
         FROM tasks
         INNER JOIN telegram_users
            ON telegram_users.user_id = tasks.user_id
         WHERE COALESCE(LOWER(tasks.status), '')
            NOT IN ('selesai', 'completed', 'done')"
    )) {
        throw new RuntimeException(
            "Gagal menyiapkan pengaturan awal pengingat: "
            . mysqli_error($koneksi)
        );
    }
}

function taskReminderPengaturanAmbil($koneksi, $userId)
{
    taskReminderSiapkanTabel($koneksi);

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT enabled, interval_minutes, repeat_count, reminder_started_at
         FROM task_reminder_settings
         WHERE user_id = ?"
    );

    if (!$stmt) {
        throw new RuntimeException(
            "Gagal menyiapkan pengambilan pengaturan pengingat."
        );
    }

    mysqli_stmt_bind_param($stmt, "i", $userId);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException(
            "Gagal mengambil pengaturan pengingat: " . $error
        );
    }

    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException(
            "Gagal membaca pengaturan pengingat: " . $error
        );
    }

    $settings = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return $settings ?: [
        "enabled" => 1,
        "interval_minutes" => 1440,
        "repeat_count" => 3
    ];
}

function taskReminderPengaturanSimpan(
    $koneksi,
    $userId,
    $enabled,
    $intervalMinutes,
    $repeatCount
) {
    taskReminderSiapkanTabel($koneksi);

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO task_reminder_settings
            (user_id, enabled, interval_minutes, repeat_count, reminder_started_at)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            enabled = VALUES(enabled),
            interval_minutes = VALUES(interval_minutes),
            repeat_count = VALUES(repeat_count),
            reminder_started_at = VALUES(reminder_started_at)"
    );

    if (!$stmt) {
        throw new RuntimeException(
            "Gagal menyiapkan penyimpanan pengaturan pengingat."
        );
    }

    $reminderStartedAt = gmdate("Y-m-d H:i:s");

    mysqli_stmt_bind_param(
        $stmt,
        "iiiis",
        $userId,
        $enabled,
        $intervalMinutes,
        $repeatCount,
        $reminderStartedAt
    );

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException(
            "Gagal menyimpan pengaturan pengingat: " . $error
        );
    }

    mysqli_stmt_close($stmt);
}
