
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$user_id = (int) $_SESSION["user_id"];
$nama = $_SESSION["nama"];

$query = mysqli_query($koneksi, "
    SELECT
        schedules.id,
        courses.course_name,
        courses.lecturer,
        schedules.day_of_week,
        schedules.start_time,
        schedules.end_time,
        schedules.room
    FROM schedules
    JOIN courses ON schedules.course_id = courses.id
    WHERE schedules.user_id = $user_id
    ORDER BY schedules.day_of_week, schedules.start_time
");
$jadwalData = [];

while ($row = mysqli_fetch_assoc($query)) {
    $jadwalData[] = $row;
}

$totalJadwal = count($jadwalData);

$totalHari = count(array_unique(
    array_column($jadwalData, "day_of_week")
));

$hari = [
    1 => "Senin",
    2 => "Selasa",
    3 => "Rabu",
    4 => "Kamis",
    5 => "Jumat",
    6 => "Sabtu",
    7 => "Minggu"
];

$totalJadwal = mysqli_num_rows($query);

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Kuliah - StudyMate</title>
    <link rel="stylesheet" href="/STUDYMATE_NEW/assets/css/dashboard.css?v=4">
</head>
<body>

<div class="dashboard-layout">

    <!-- SIDEBAR -->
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
            <a href="/STUDYMATE_NEW/dashboard.php" class="menu-item">
                <span>⌂</span> Dashboard
            </a>

            <a href="/STUDYMATE_NEW/pages/jadwal.php" class="menu-item active">
                <span>▦</span> Jadwal Kuliah
            </a>

            <a href="/STUDYMATE_NEW/pages/tugas.php" class="menu-item">
                <span>✓</span> Daftar Tugas
            </a>

            <a href="/STUDYMATE_NEW/dashboard.php#kalender" class="menu-item">
                <span>▣</span> Kalender Akademik
            </a>

            <a href="#" class="menu-item">
                <span>◷</span> Jadwal Ujian
            </a>
        </nav>

        <p class="menu-label">LAINNYA</p>

        <nav class="sidebar-menu">
            <a href="#" class="menu-item">
                <span>✧</span> AI Chatbot
            </a>

            <a href="#" class="menu-item">
                <span>♧</span> Telegram
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="/STUDYMATE_NEW/logout.php" class="logout-link">
                ↪ Keluar
            </a>
        </div>

    </aside>


    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- HEADER -->
        <header class="top-header">
            <div>
                <p class="header-subtitle">RUANG BELAJARMU</p>
                <h2>Jadwal Kuliah</h2>
                <p>Atur kegiatan perkuliahanmu dengan lebih terorganisir.</p>
            </div>

            <div class="user-profile">
                <div class="user-avatar">
                    <?= strtoupper(substr($nama, 0, 1)) ?>
                </div>
                <span><?= aman($nama) ?></span>
            </div>
        </header>


        <!-- BANNER -->
        <section class="welcome-section">
            <div class="welcome-text">
                <span class="welcome-label">MY ACADEMIC SCHEDULE</span>
                <h1>Atur Jadwal Kuliahmu 📚</h1>
                <p>
                    Satu tempat untuk mengatur seluruh kegiatan
                    perkuliahanmu. Tetap teratur dan semangat belajar!
                </p>
            </div>

            <div class="welcome-illustration">
                <span>🌿</span>
                <span>📖</span>
                <span>✏️</span>
            </div>
        </section>


        <!-- RINGKASAN -->
        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div>
                    <p>Total Jadwal</p>
                    <h3><?= $totalJadwal ?></h3>
                    <small>Jadwal kuliah tersimpan</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div>
                    <p>Hari Perkuliahan</p>
                    <h3><?= $totalHari ?></h3>
                    <small>Hari dengan jadwal kuliah</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🌱</div>
                <div>
                    <p>StudyMate</p>
                    <h3>Produktif</h3>
                    <small>Rencanakan harimu</small>
                </div>
            </div>
        </section>


        <!-- FORM DAN DAFTAR JADWAL -->
        <section class="schedule-workspace">

            <!-- FORM TAMBAH JADWAL -->
            <div class="panel schedule-form-panel">

                <div class="panel-heading">
                    <div>
                        <span class="section-kicker">CREATE YOUR PLAN</span>
                        <h2>Tambah Jadwal Kuliah</h2>
                    </div>
                    <span class="panel-icon">✏️</span>
                </div>

                <form action="../process/jadwal_process.php" method="POST"
                      class="schedule-form">

                    <div class="form-group">
                        <label>Nama Mata Kuliah</label>
                        <input type="text" name="course_name"
                            placeholder="Contoh: Pemrograman Web" required>
                    </div>

                    <div class="form-group">
                        <label>Nama Dosen</label>
                        <input type="text" name="lecturer"
                            placeholder="Masukkan nama dosen" required>
                    </div>

                    <div class="form-group">
                        <label>Hari Perkuliahan</label>
                        <select name="day_of_week" required>
                            <option value="">Pilih hari</option>
                            <?php foreach ($hari as $nomor => $nama_hari): ?>
                                <option value="<?= $nomor ?>">
                                    <?= $nama_hari ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Jam Mulai</label>
                            <input type="time" name="start_time" required>
                        </div>

                        <div class="form-group">
                            <label>Jam Selesai</label>
                            <input type="time" name="end_time" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Ruang Kelas</label>
                        <input type="text" name="room"
                            placeholder="Contoh: Lab Komputer 2" required>
                    </div>

                    <button type="submit" class="schedule-submit">
                        + Simpan Jadwal
                    </button>

                </form>
            </div>


            <!-- DAFTAR JADWAL -->
            <div class="panel schedule-list-panel">

                <div class="panel-heading">
                    <div>
                        <span class="section-kicker">YOUR CLASS ROUTINE</span>
                        <h2>Daftar Jadwal Kuliah</h2>
                    </div>
                    <span class="month-label">
                        <?= $totalJadwal ?> Jadwal
                    </span>
                </div>

                <div class="schedule-list">

                    <?php if ($totalJadwal > 0): ?>

                        <?php foreach ($jadwalData as $jadwal): ?>

                            <article class="schedule-item">

                                <div class="schedule-day">
                                    <span><?= aman(substr(
                                        $hari[(int) $jadwal["day_of_week"]], 0, 3
                                    )) ?></span>
                                    <strong>
                                        <?= aman($hari[(int) $jadwal["day_of_week"]]) ?>
                                    </strong>
                                </div>

                                <div class="schedule-info">
                                    <h3><?= aman($jadwal["course_name"]) ?></h3>

                                    <p>👨‍🏫 <?= aman($jadwal["lecturer"]) ?></p>

                                    <p>
                                        🕒 <?= substr($jadwal["start_time"], 0, 5) ?>
                                        – <?= substr($jadwal["end_time"], 0, 5) ?>
                                    </p>

                                    <p>📍 <?= aman($jadwal["room"]) ?></p>
                                </div>

                                <div class="schedule-actions">

                                    <a href="edit_jadwal.php?id=<?= (int) $jadwal["id"] ?>"
                                       class="edit-button">
                                        Edit
                                    </a>
                                    
                                    <form action="../process/hapus_jadwal_process.php"
                                        method="POST"
                                        data-confirm="Apakah kamu yakin ingin menghapus jadwal kuliah ini?">

                                        <input type="hidden" name="id" value="<?= $jadwal['id']; ?>">

                                        <button type="submit" class="delete-button">
                                            Hapus
                                        </button>

                                    </form>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="empty-state">
                            <span>🌼</span>
                            <h3>Belum ada jadwal kuliah</h3>
                            <p>Tambahkan jadwal pertamamu melalui formulir di samping.</p>
                        </div>

                    <?php endif; ?>

                </div>
            </div>

        </section>


        <footer class="dashboard-footer">
            © <?= date("Y") ?> StudyMate · Teman Perjalanan Akademikmu 🌿
        </footer>

    </main>
</div>

</body>
</html>
