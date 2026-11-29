<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";
require_once __DIR__ . "/../config/task_reminders.php";

$user_id = (int) $_SESSION["user_id"];
$_SESSION["csrf_token"] = $_SESSION["csrf_token"] ?? bin2hex(random_bytes(32));
$csrfToken = $_SESSION["csrf_token"];
$reminderSettings = taskReminderPengaturanAmbil($koneksi, $user_id);
$reminderIntervalMinutes = (int) $reminderSettings["interval_minutes"];

if ($reminderIntervalMinutes % 1440 === 0) {
    $reminderIntervalValue = (int) ($reminderIntervalMinutes / 1440);
    $reminderIntervalUnit = "days";
} elseif ($reminderIntervalMinutes % 60 === 0) {
    $reminderIntervalValue = (int) ($reminderIntervalMinutes / 60);
    $reminderIntervalUnit = "hours";
} else {
    $reminderIntervalValue = $reminderIntervalMinutes;
    $reminderIntervalUnit = "minutes";
}

$reminderStatus = $_GET["reminder_status"] ?? "";

// Mengambil daftar mata kuliah milik pengguna
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id, course_name FROM courses WHERE user_id = ? ORDER BY course_name"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$courses = mysqli_stmt_get_result($stmt);

// Mengambil daftar tugas milik pengguna
$stmt_tugas = mysqli_prepare(
    $koneksi,
    "SELECT tasks.*, courses.course_name
     FROM tasks
     JOIN courses ON tasks.course_id = courses.id
     WHERE tasks.user_id = ?
     ORDER BY tasks.deadline ASC"
);
mysqli_stmt_bind_param($stmt_tugas, "i", $user_id);
mysqli_stmt_execute($stmt_tugas);
$tugas = mysqli_stmt_get_result($stmt_tugas);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Tugas - StudyMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
        referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=7">
</head>
<body class="tasks-page">

<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">S</div>
            <div>
                <h2>StudyMate</h2>
                <span>Teman Kuliahmu</span>
            </div>
        </div>

        <p class="menu-label">MENU UTAMA</p>
        <nav class="sidebar-menu">
            <a href="../dashboard.php" class="menu-item">
                <span>⌂</span>
                Dashboard
            </a>
            <a href="jadwal.php" class="menu-item">
                <span>▦</span>
                Jadwal Kuliah
            </a>
            <a href="tugas.php" class="menu-item active" aria-current="page">
                <span>✓</span>
                Daftar Tugas
            </a>
            <a href="../dashboard.php#kalender" class="menu-item">
                <span>▣</span>
                Kalender Akademik
            </a>
        </nav>

        <p class="menu-label">LAINNYA</p>
        <nav class="sidebar-menu">
            <!-- <a href="../ai/index.php" class="menu-item">
                <span>✧</span>
                AI Chatbot
            </a> -->
            <a href="../telegram/index.php" class="menu-item">
                <span>♧</span>
                Telegram
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../logout.php" class="logout-link">↪ Keluar</a>
        </div>
    </aside>

    <main class="main-content task-page">
        <header class="top-header task-page-header">
            <div class="header-greeting">
                <p class="header-subtitle">RUANG BELAJARMU</p>
                <h1>Daftar Tugas</h1>
                <p>Catat tugas dan pantau tenggat waktunya.</p>
            </div>
            <a class="task-back-link" href="../dashboard.php">← Kembali ke Dashboard</a>
        </header>

        <section class="panel task-form-panel task-reminder-panel">
            <div class="panel-heading">
                <div>
                    <span class="section-kicker">PENGINGAT TELEGRAM</span>
                    <h2>Pengaturan Pengingat Tugas</h2>
                </div>
            </div>

            <?php if ($reminderStatus === "saved") : ?>
                <p class="task-reminder-status" role="status">
                    Pengaturan pengingat berhasil disimpan.
                </p>
            <?php elseif ($reminderStatus === "invalid") : ?>
                <p class="task-reminder-status task-reminder-error" role="alert">
                    Interval atau jumlah pengulangan tidak valid.
                </p>
            <?php endif; ?>

            <p class="task-reminder-description">
                Pengaturan ini berlaku untuk semua tugas akunmu yang belum selesai.
                Pengingat pertama dikirim setelah satu interval sejak pengaturan
                disimpan, lalu berulang sesuai interval sampai tugas selesai,
                tenggat lewat, atau mencapai jumlah maksimum. Contoh: setiap 1 menit,
                maksimal 3 kali. Pastikan akun Telegram sudah terhubung.
            </p>

            <form action="../process/task_reminder_settings_process.php" method="POST">
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">

                <div class="task-form-grid task-reminder-grid">
                    <div class="task-reminder-toggle">
                        <label class="task-reminder-toggle-label" for="task-reminder-enabled">
                        <input type="checkbox" id="task-reminder-enabled" name="enabled"
                            value="1" <?= (int) $reminderSettings["enabled"] === 1 ? "checked" : "" ?>>
                            <span class="task-reminder-check" aria-hidden="true">
                                <i class="fa-solid fa-check"></i>
                            </span>
                            <span class="task-reminder-toggle-copy">
                                <strong>Aktifkan pengingat</strong>
                                <small>Kirim notifikasi Telegram untuk tugas yang belum selesai.</small>
                            </span>
                        </label>
                    </div>

                    <div class="task-form-group">
                        <label for="task-reminder-interval">Ingatkan setiap</label>
                        <input type="number" id="task-reminder-interval"
                            name="interval_value" min="1" max="525600"
                            value="<?= $reminderIntervalValue ?>" required>
                    </div>

                    <div class="task-form-group">
                        <label for="task-reminder-unit">Satuan interval</label>
                        <select id="task-reminder-unit" name="interval_unit" required>
                            <option value="minutes" <?= $reminderIntervalUnit === "minutes" ? "selected" : "" ?>>
                                Menit
                            </option>
                            <option value="hours" <?= $reminderIntervalUnit === "hours" ? "selected" : "" ?>>
                                Jam
                            </option>
                            <option value="days" <?= $reminderIntervalUnit === "days" ? "selected" : "" ?>>
                                Hari
                            </option>
                        </select>
                    </div>

                    <div class="task-form-group">
                        <label for="task-reminder-count">Maksimum pengingat per tugas</label>
                        <input type="number" id="task-reminder-count" name="repeat_count"
                            min="1" max="30" value="<?= (int) $reminderSettings["repeat_count"] ?>"
                            required>
                    </div>
                </div>

                <button class="task-submit" type="submit">Simpan Pengaturan</button>
            </form>
        </section>

        <section class="panel task-form-panel">
            <div class="panel-heading">
                <div>
                    <span class="section-kicker">TETAP TERATUR</span>
                    <h2>Tambah Tugas</h2>
                </div>
            </div>

            <form class="task-form" action="../process/tugas_process.php" method="POST">
                <div class="task-form-grid">
                    <div class="task-form-group">
                        <label for="task-course">Mata Kuliah</label>
                        <select id="task-course" name="course_id" required>
                            <option value="">Pilih Mata Kuliah</option>
                            <?php while ($course = mysqli_fetch_assoc($courses)) : ?>
                                <option value="<?= (int) $course['id'] ?>">
                                    <?= htmlspecialchars($course['course_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="task-form-group">
                        <label for="task-title">Nama Tugas</label>
                        <input type="text" id="task-title" name="title" placeholder="Contoh: Ringkasan materi" required>
                    </div>

                    <div class="task-form-group task-description-group">
                        <label for="task-description">Deskripsi</label>
                        <textarea id="task-description" name="description" rows="4" placeholder="Tambahkan catatan tugas (opsional)"></textarea>
                    </div>

                    <div class="task-form-group">
                        <label for="task-deadline">Tenggat Waktu</label>
                        <input type="datetime-local" id="task-deadline" name="deadline" required>
                    </div>
                </div>

                <button class="task-submit" type="submit">Simpan Tugas</button>
            </form>
        </section>

        <section class="task-list-section">
            <div class="task-list-heading">
                <div>
                    <span class="section-kicker">RINGKASAN AKADEMIK</span>
                    <h2>Daftar Tugas Kamu</h2>
                </div>
            </div>

            <?php if (mysqli_num_rows($tugas) > 0) : ?>
                <div class="task-cards-grid">
                    <?php while ($item = mysqli_fetch_assoc($tugas)) : ?>
                        <article class="task-entry">
                            <div class="task-entry-heading">
                                <span class="task-entry-icon" aria-hidden="true">✎</span>
                                <span class="task-course-label"><?= htmlspecialchars($item['course_name']) ?></span>
                            </div>

                            <h3><?= htmlspecialchars($item['title']) ?></h3>

                            <?php if (!empty($item['description'])) : ?>
                                <p class="task-entry-description"><?= htmlspecialchars($item['description']) ?></p>
                            <?php else : ?>
                                <p class="task-entry-description task-no-description">Tidak ada deskripsi tambahan.</p>
                            <?php endif; ?>

                            <div class="task-entry-meta">
                                <p>
                                    <span aria-hidden="true">◷</span>
                                    <strong>Tenggat</strong>
                                    <?= date('d-m-Y H:i', strtotime($item['deadline'])) ?>
                                </p>
                                <p>
                                    <span aria-hidden="true">✓</span>
                                    <strong>Status</strong>
                                    <?= htmlspecialchars($item['status']) ?>
                                </p>
                            </div>

                            <div class="task-entry-actions">
                                <a href="edit_tugas.php?id=<?= (int) $item['id'] ?>" class="edit-button">
                                    Edit Tugas
                                </a>

                                <form action="../process/hapus_tugas_process.php" method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus tugas ini?');">
                                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                    <button type="submit" class="delete-button">Hapus Tugas</button>
                                </form>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else : ?>
                <div class="panel task-empty-state">
                    <span aria-hidden="true">🌱</span>
                    <h3>Belum ada tugas</h3>
                    <p>Tugas yang kamu tambahkan akan muncul di sini.</p>
                </div>
            <?php endif; ?>
        </section>

        <footer class="dashboard-footer">
            © <?= date("Y") ?> StudyMate · Teman Perjalanan Akademikmu 🌿
        </footer>
    </main>
</div>

</body>
</html>
