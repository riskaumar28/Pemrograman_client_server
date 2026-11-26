<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/config/database.php";

$nama = $_SESSION["nama"];
$userId = (int) $_SESSION["user_id"];

// Tanggal hari ini
$today = new DateTimeImmutable("today");
$todayDate = $today->format("Y-m-d");

// Nama bulan dan hari dalam bahasa Indonesia
$namaBulan = [
    1 => "Januari", "Februari", "Maret", "April",
    "Mei", "Juni", "Juli", "Agustus",
    "September", "Oktober", "November", "Desember"
];

$namaHari = [
    1 => "Senin", "Selasa", "Rabu", "Kamis",
    "Jumat", "Sabtu", "Minggu"
];

$bulanIni = (int) $today->format("n");
$tahunIni = (int) $today->format("Y");

$namaBulanIni = $namaBulan[$bulanIni];
$namaHariIni = $namaHari[(int) $today->format("N")];

// Ambil semua jadwal kuliah milik pengguna
$jadwal = [];

$queryJadwal = mysqli_query($koneksi, "
    SELECT
        schedules.id,
        schedules.day_of_week,
        schedules.start_time,
        schedules.end_time,
        schedules.room,
        courses.course_name
    FROM schedules
    INNER JOIN courses ON schedules.course_id = courses.id
    WHERE schedules.user_id = $userId
    ORDER BY schedules.day_of_week, schedules.start_time
");

if ($queryJadwal) {
    while ($row = mysqli_fetch_assoc($queryJadwal)) {
        $jadwal[] = $row;
    }
}

// Ambil semua tugas milik pengguna
$tugas = [];

$queryTugas = mysqli_query($koneksi, "
    SELECT
        tasks.id,
        tasks.title,
        tasks.deadline,
        tasks.status,
        courses.course_name
    FROM tasks
    INNER JOIN courses ON tasks.course_id = courses.id
    WHERE tasks.user_id = $userId
    ORDER BY tasks.deadline ASC
");

if ($queryTugas) {
    while ($row = mysqli_fetch_assoc($queryTugas)) {
        $tugas[] = $row;
    }
}

// Kelompokkan jadwal berdasarkan hari
$jadwalPerHari = [];

foreach ($jadwal as $item) {
    $hari = (int) $item["day_of_week"];
    $jadwalPerHari[$hari][] = $item;
}

// Kelompokkan tugas berdasarkan tanggal deadline
$tugasPerTanggal = [];

foreach ($tugas as $item) {
    $tanggalDeadline = date("Y-m-d", strtotime($item["deadline"]));
    $tugasPerTanggal[$tanggalDeadline][] = $item;
}

// Ambil jadwal untuk hari ini
$jadwalHariIni = $jadwalPerHari[(int) $today->format("N")] ?? [];

// Ambil tugas yang deadline-nya hari ini
$tugasHariIni = $tugasPerTanggal[$todayDate] ?? [];

// Ambil beberapa tugas yang belum selesai dan belum lewat deadline
$tugasMendatang = [];

foreach ($tugas as $item) {
    if (
        $item["status"] !== "selesai" &&
        strtotime($item["deadline"]) >= strtotime($todayDate)
    ) {
        $tugasMendatang[] = $item;
    }
}

$tugasMendatang = array_slice($tugasMendatang, 0, 4);

// Data kalender bulan ini
$tanggalPertama = new DateTimeImmutable("$tahunIni-$bulanIni-01");
$jumlahHari = (int) $tanggalPertama->format("t");
$offsetKalender = (int) $tanggalPertama->format("N") - 1;

$jumlahKotak = (int) ceil(($jumlahHari + $offsetKalender) / 7) * 7;

// Hitung jumlah data untuk ringkasan
$totalJadwal = count($jadwal);
$totalTugas = count($tugas);
$totalTugasSelesai = 0;

foreach ($tugas as $item) {
    if ($item["status"] === "selesai") {
        $totalTugasSelesai++;
    }
}

// Fungsi untuk mengamankan teks
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - StudyMate</title>

    <link rel="stylesheet" href="/STUDYMATE_NEW/assets/css/dashboard.css?v=4">
</head>
<body class="dashboard-home">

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

            <a href="dashboard.php" class="menu-item active">
                <span>⌂</span>
                Dashboard
            </a>

            <a href="/STUDYMATE_NEW/pages/jadwal.php" class="menu-item">
                <span>▦</span>
                Jadwal Kuliah
            </a>

            <a href="/STUDYMATE_NEW/pages/tugas.php" class="menu-item">
                <span>✓</span>
                Daftar Tugas
            </a>

            <a href="#kalender" class="menu-item">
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
            <a href="/STUDYMATE_NEW/logout.php" class="logout-link">
                ↪ Keluar
            </a>
        </div>

    </aside>


    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- HEADER ILUSTRATIF -->
        <header class="top-header">

            <div class="header-greeting">
                <p class="header-subtitle">RUANG BELAJARMU</p>
                <h2>Selamat datang kembali!</h2>
                <p>
                    Semangat menjalani kegiatan kuliah hari ini.
                </p>
            </div>

            <div class="header-date">
                <span>☀</span>
                <div>
                    <strong><?= aman($namaHariIni) ?></strong>
                    <small>
                        <?= $today->format("d") . " " . aman($namaBulanIni) . " " . $tahunIni ?>
                    </small>
                </div>
            </div>

        </header>


        <!-- BANNER SAMBUTAN -->
        <section class="welcome-section">

            <div class="welcome-text">
                <span class="welcome-label">HELLO, STUDENT!</span>

                <h1>
                    Halo, <?= aman($nama) ?>! 👋
                </h1>

                <p>
                    Setiap langkah kecil membawa kamu lebih dekat
                    menuju kesuksesan. Yuk, atur kegiatan kuliahmu!
                </p>
            </div>

            <div class="welcome-illustration">
                <span>🌿</span>
                <span>📚</span>
                <span>☘</span>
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
                <div class="stat-icon">📝</div>
                <div>
                    <p>Total Tugas</p>
                    <h3><?= $totalTugas ?></h3>
                    <small>Tugas yang tercatat</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🌱</div>
                <div>
                    <p>Tugas Selesai</p>
                    <h3><?= $totalTugasSelesai ?></h3>
                    <small>Terus semangat!</small>
                </div>
            </div>

        </section>


        <!-- KALENDER DAN AGENDA -->
        <section class="workspace-grid">

            <!-- KALENDER -->
            <div class="panel calendar-panel" id="kalender">

                <div class="panel-heading">
                    <div>
                        <span class="section-kicker">PLAN YOUR DAYS</span>
                        <h2>Kalender Akademik</h2>
                    </div>

                    <span class="month-label">
                        <?= aman($namaBulanIni) ?> <?= $tahunIni ?>
                    </span>
                </div>

                <div class="calendar-grid">

                    <?php foreach (["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"] as $hari): ?>
                        <div class="calendar-weekday">
                            <?= $hari ?>
                        </div>
                    <?php endforeach; ?>

                    <?php for ($i = 0; $i < $jumlahKotak; $i++): ?>

                        <?php
                        $nomorTanggal = $i - $offsetKalender + 1;
                        $tanggalValid = $nomorTanggal >= 1 && $nomorTanggal <= $jumlahHari;

                        if ($tanggalValid) {
                            $tanggalObjek = new DateTimeImmutable(
                                "$tahunIni-$bulanIni-$nomorTanggal"
                            );

                            $tanggalKey = $tanggalObjek->format("Y-m-d");
                            $hariKe = (int) $tanggalObjek->format("N");

                            $adaJadwal = !empty($jadwalPerHari[$hariKe]);
                            $adaTugas = !empty($tugasPerTanggal[$tanggalKey]);

                            $tanggalHariIni = $tanggalKey === $todayDate;
                        }
                        ?>

                        <?php if ($tanggalValid): ?>

                            <div class="calendar-day <?= $tanggalHariIni ? "today" : "" ?>">

                                <span class="day-number">
                                    <?= $nomorTanggal ?>
                                </span>

                                <div class="calendar-dots">
                                    <?php if ($adaJadwal): ?>
                                        <span class="calendar-dot schedule-dot"></span>
                                    <?php endif; ?>

                                    <?php if ($adaTugas): ?>
                                        <span class="calendar-dot task-dot"></span>
                                    <?php endif; ?>
                                </div>

                            </div>

                        <?php else: ?>

                            <div class="calendar-day empty"></div>

                        <?php endif; ?>

                    <?php endfor; ?>

                </div>

                <div class="calendar-legend">
                    <span><i class="schedule-dot"></i> Jadwal kuliah</span>
                    <span><i class="task-dot"></i> Deadline tugas</span>
                </div>

            </div>


            <!-- JADWAL HARI INI -->
            <div class="panel agenda-panel">

                <div class="panel-heading">
                    <div>
                        <span class="section-kicker">YOUR ACTIVITIES</span>
                        <h2>Agenda Hari Ini</h2>
                    </div>

                    <a href="/STUDYMATE_NEW/pages/jadwal.php">Lihat semua</a>
                </div>

                <?php if (empty($jadwalHariIni) && empty($tugasHariIni)): ?>

                    <div class="empty-state">
                        <span>🌼</span>
                        <h3>Belum ada agenda hari ini</h3>
                        <p>Waktunya beristirahat atau menambahkan kegiatan baru.</p>
                    </div>

                <?php else: ?>

                    <div class="agenda-list">

                        <?php foreach ($jadwalHariIni as $item): ?>

                            <div class="agenda-item">
                                <div class="agenda-time">
                                    <?= date("H.i", strtotime($item["start_time"])) ?>
                                </div>

                                <div class="agenda-detail">
                                    <strong><?= aman($item["course_name"]) ?></strong>
                                    <small>
                                        <?= date("H.i", strtotime($item["start_time"])) ?>
                                        –
                                        <?= date("H.i", strtotime($item["end_time"])) ?>
                                        <?php if (!empty($item["room"])): ?>
                                            · <?= aman($item["room"]) ?>
                                        <?php endif; ?>
                                    </small>
                                </div>

                                <span class="agenda-mark schedule-mark"></span>
                            </div>

                        <?php endforeach; ?>

                        <?php foreach ($tugasHariIni as $item): ?>

                            <div class="agenda-item">
                                <div class="agenda-time">Tugas</div>

                                <div class="agenda-detail">
                                    <strong><?= aman($item["title"]) ?></strong>
                                    <small>
                                        Deadline · <?= aman($item["course_name"]) ?>
                                    </small>
                                </div>

                                <span class="agenda-mark task-mark"></span>
                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>


            <!-- TUGAS MENDATANG -->
            <div class="panel tasks-panel">

                <div class="panel-heading">
                    <div>
                        <span class="section-kicker">STAY ON TRACK</span>
                        <h2>Tugas Mendatang</h2>
                    </div>

                    <a href="/STUDYMATE_NEW/pages/tugas.php">Lihat semua</a>
                </div>

                <?php if (empty($tugasMendatang)): ?>

                    <div class="empty-state compact">
                        <span>🌷</span>
                        <p>Belum ada tugas yang mendatang.</p>
                    </div>

                <?php else: ?>

                    <div class="task-list">

                        <?php foreach ($tugasMendatang as $item): ?>

                            <div class="task-item">
                                <div class="task-flower">✿</div>

                                <div class="task-detail">
                                    <strong><?= aman($item["title"]) ?></strong>
                                    <small><?= aman($item["course_name"]) ?></small>
                                </div>

                                <div class="task-deadline">
                                    <?= date("d/m", strtotime($item["deadline"])) ?>
                                </div>
                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>


            <!-- PINTASAN -->
            <div class="panel shortcut-panel">

                <span class="section-kicker">QUICK ACCESS</span>
                <h2>Mulai aktivitasmu</h2>

                <a href="/STUDYMATE_NEW/pages/jadwal.php" class="shortcut-link">
                    <span>📚</span>
                    Tambah Jadwal Kuliah
                    <b>↗</b>
                </a>

                <a href="/STUDYMATE_NEW/pages/tugas.php" class="shortcut-link">
                    <span>📝</span>
                    Tambah Tugas
                    <b>↗</b>
                </a>

            </div>

        </section>


        <footer class="dashboard-footer">
            © <?= date("Y") ?> StudyMate · Teman Perjalanan Akademikmu 🌿
        </footer>

    </main>

</div>

</body>
</html>