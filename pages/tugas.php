
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$user_id = (int) $_SESSION["user_id"];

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
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=5">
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
            <a href="#" class="menu-item">
                <span>◷</span>
                Jadwal Ujian
            </a>
        </nav>

        <p class="menu-label">LAINNYA</p>
        <nav class="sidebar-menu">
            <a href="#" class="menu-item">
                <span>✧</span>
                AI Chatbot
            </a>
            <a href="#" class="menu-item">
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
