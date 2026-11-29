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

// Bulan kalender dapat dibuka melalui parameter ?bulan=YYYY-MM.
$bulanDiminta = $_GET["bulan"] ?? "";
$calendarMonth = $today->modify("first day of this month");

if (is_string($bulanDiminta)
    && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanDiminta)) {
    $bulanParsed = DateTimeImmutable::createFromFormat(
        "!Y-m",
        $bulanDiminta,
        $today->getTimezone()
    );

    if ($bulanParsed && $bulanParsed->format("Y-m") === $bulanDiminta) {
        $calendarMonth = $bulanParsed;
    }
}

$calendarMonthKey = $calendarMonth->format("Y-m");
$calendarYear = (int) $calendarMonth->format("Y");
$calendarMonthNumber = (int) $calendarMonth->format("n");
$calendarMonthName = $namaBulan[$calendarMonthNumber];
$calendarFirstDay = $calendarMonth->modify("first day of this month");
$calendarPreviousMonth = $calendarMonth->modify("-1 month");
$calendarNextMonth = $calendarMonth->modify("+1 month");
$calendarSelectedParam = $_GET["tanggal"] ?? "";
$calendarSelectedDate = $calendarMonthKey === $today->format("Y-m")
    ? $today
    : $calendarFirstDay;

if (is_string($calendarSelectedParam)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $calendarSelectedParam)) {
    $selectedDate = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $calendarSelectedParam,
        $today->getTimezone()
    );

    if ($selectedDate
        && $selectedDate->format("Y-m-d") === $calendarSelectedParam
        && $selectedDate->format("Y-m") === $calendarMonthKey) {
        $calendarSelectedDate = $selectedDate;
    }
}

$calendarSelectedKey = $calendarSelectedDate->format("Y-m-d");
$calendarSelectedWeekday = (int) $calendarSelectedDate->format("N");
$calendarSchedules = $jadwalPerHari[$calendarSelectedWeekday] ?? [];
$calendarTasks = $tugasPerTanggal[$calendarSelectedKey] ?? [];

// Data kalender bulan yang dipilih.
$tanggalPertama = $calendarFirstDay;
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

    <link rel="stylesheet" href="assets/css/dashboard.css?v=6">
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

            <a href="pages/jadwal.php" class="menu-item">
                <span>▦</span>
                Jadwal Kuliah
            </a>

            <a href="pages/tugas.php" class="menu-item">
                <span>✓</span>
                Daftar Tugas
            </a>

            <a href="#kalender" class="menu-item" aria-label="Buka Kalender Akademik">
                <span>▣</span>
                Kalender Akademik
            </a>

        </nav>

        <p class="menu-label">LAINNYA</p>

        <nav class="sidebar-menu">
            <!-- <a href="ai/index.php" class="menu-item">
                <span>✧</span>
                AI Chatbot
            </a> -->

            <a href="telegram/index.php" class="menu-item">
                <span>♧</span>
                Telegram
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="logout-link">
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
            <div class="panel calendar-panel" id="kalender"
                 aria-labelledby="calendar-title" tabindex="-1">

                <div class="panel-heading">
                    <div>
                        <span class="section-kicker">PLAN YOUR DAYS</span>
                        <h2 id="calendar-title">Kalender Akademik</h2>
                    </div>

                    <nav class="calendar-month-nav" aria-label="Navigasi bulan kalender">
                        <a class="calendar-month-button"
                           href="?bulan=<?= aman($calendarPreviousMonth->format("Y-m")) ?>#kalender"
                           aria-label="Lihat bulan <?= aman($namaBulan[(int) $calendarPreviousMonth->format("n")]) ?> <?= $calendarPreviousMonth->format("Y") ?>">
                            <span aria-hidden="true">‹</span>
                        </a>
                        <span class="month-label" aria-live="polite">
                            <?= aman($calendarMonthName) ?> <?= $calendarYear ?>
                        </span>
                        <a class="calendar-month-button"
                           href="?bulan=<?= aman($calendarNextMonth->format("Y-m")) ?>#kalender"
                           aria-label="Lihat bulan <?= aman($namaBulan[(int) $calendarNextMonth->format("n")]) ?> <?= $calendarNextMonth->format("Y") ?>">
                            <span aria-hidden="true">›</span>
                        </a>
                    </nav>
                </div>

                <div class="calendar-grid"
                     aria-label="Kalender akademik bulan <?= aman($calendarMonthName) ?> <?= $calendarYear ?>">

                    <?php foreach ([
                        ["Sen", "Senin"], ["Sel", "Selasa"], ["Rab", "Rabu"],
                        ["Kam", "Kamis"], ["Jum", "Jumat"], ["Sab", "Sabtu"],
                        ["Min", "Minggu"]
                    ] as [$singkatanHari, $namaHariLengkap]): ?>
                        <div class="calendar-weekday">
                            <span class="weekday-short"><?= $singkatanHari ?></span>
                            <span class="weekday-long"><?= $namaHariLengkap ?></span>
                        </div>
                    <?php endforeach; ?>

                    <?php for ($i = 0; $i < $jumlahKotak; $i++): ?>

                        <?php
                        $nomorTanggal = $i - $offsetKalender + 1;
                        $tanggalValid = $nomorTanggal >= 1 && $nomorTanggal <= $jumlahHari;

                        if ($tanggalValid) {
                            $tanggalObjek = $tanggalPertama->modify(
                                "+" . ($nomorTanggal - 1) . " days"
                            );

                            $tanggalKey = $tanggalObjek->format("Y-m-d");
                            $hariKe = (int) $tanggalObjek->format("N");

                            $adaJadwal = !empty($jadwalPerHari[$hariKe]);
                            $jumlahTugas = count($tugasPerTanggal[$tanggalKey] ?? []);
                            $adaTugas = $jumlahTugas > 0;

                            $tanggalHariIni = $tanggalKey === $todayDate;
                            $tanggalDipilih = $tanggalKey === $calendarSelectedKey;
                            $namaHariTanggal = $namaHari[$hariKe];
                            $labelTanggal = $namaHariTanggal . " "
                                . $tanggalObjek->format("j") . " "
                                . $calendarMonthName . " " . $calendarYear;
                            $detailAgenda = [];

                            if ($adaJadwal) {
                                $detailAgenda[] = "ada jadwal kuliah";
                            }

                            if ($adaTugas) {
                                $detailAgenda[] = $jumlahTugas . " deadline tugas";
                            }

                            if (!$detailAgenda) {
                                $detailAgenda[] = "tidak ada agenda tersimpan";
                            }
                        }
                        ?>

                        <?php if ($tanggalValid): ?>

                            <a class="calendar-day <?= $tanggalHariIni ? "today" : "" ?> <?= $tanggalDipilih ? "selected" : "" ?>"
                               href="?bulan=<?= aman($calendarMonthKey) ?>&amp;tanggal=<?= aman($tanggalKey) ?>#kalender"
                               aria-label="<?= aman($labelTanggal . ", " . implode(" dan ", $detailAgenda) . ($tanggalDipilih ? ", dipilih" : "")) ?>"
                               <?= $tanggalHariIni ? 'aria-current="date"' : "" ?>
                               title="<?= aman($labelTanggal . ": " . implode(", ", $detailAgenda)) ?>">
                                <span class="day-number"><?= $nomorTanggal ?></span>
                                <span class="calendar-dots" aria-hidden="true">
                                    <?php if ($adaJadwal): ?>
                                        <span class="calendar-dot schedule-dot"></span>
                                    <?php endif; ?>
                                    <?php if ($adaTugas): ?>
                                        <span class="calendar-dot task-dot"></span>
                                    <?php endif; ?>
                                </span>
                            </a>

                        <?php else: ?>

                            <div class="calendar-day empty" aria-hidden="true"></div>

                        <?php endif; ?>

                    <?php endfor; ?>

                </div>

                <div class="calendar-legend">
                    <span><i class="schedule-dot" aria-hidden="true"></i> Jadwal kuliah</span>
                    <span><i class="task-dot" aria-hidden="true"></i> Deadline tugas</span>
                </div>

                <section class="calendar-agenda" aria-live="polite"
                         aria-labelledby="calendar-agenda-title">
                    <div class="calendar-agenda-heading">
                        <h3 id="calendar-agenda-title">
                            Agenda <?= aman($namaHari[$calendarSelectedWeekday]) ?>,
                            <?= $calendarSelectedDate->format("j") ?>
                            <?= aman($calendarMonthName) ?>
                        </h3>
                        <?php if ($calendarSelectedKey !== $todayDate): ?>
                            <a href="?bulan=<?= aman($today->format("Y-m")) ?>&amp;tanggal=<?= aman($todayDate) ?>#kalender">
                                Kembali ke hari ini
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if (!$calendarSchedules && !$calendarTasks): ?>
                        <p class="calendar-agenda-empty">Belum ada jadwal atau tenggat pada tanggal ini.</p>
                    <?php else: ?>
                        <ul class="calendar-agenda-list">
                            <?php foreach ($calendarSchedules as $item): ?>
                                <li class="calendar-agenda-item">
                                    <span class="agenda-event-mark schedule-event-mark" aria-hidden="true"></span>
                                    <div>
                                        <strong><?= aman($item["course_name"]) ?></strong>
                                        <small>
                                            <?= aman(substr($item["start_time"], 0, 5)) ?>
                                            – <?= aman(substr($item["end_time"], 0, 5)) ?>
                                            <?php if (!empty($item["room"])): ?>
                                                · <?= aman($item["room"]) ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </li>
                            <?php endforeach; ?>

                            <?php foreach ($calendarTasks as $item): ?>
                                <li class="calendar-agenda-item">
                                    <span class="agenda-event-mark task-event-mark" aria-hidden="true"></span>
                                    <div>
                                        <strong><?= aman($item["title"]) ?></strong>
                                        <small>
                                            Tenggat <?= aman(date("H.i", strtotime($item["deadline"]))) ?>
                                            · <?= aman($item["course_name"]) ?>
                                        </small>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

            </div>


            <!-- JADWAL HARI INI -->
            <div class="panel agenda-panel">

                <div class="panel-heading">
                    <div>
                        <span class="section-kicker">YOUR ACTIVITIES</span>
                        <h2>Agenda Hari Ini</h2>
                    </div>

                    <a href="pages/jadwal.php">Lihat semua</a>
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

                    <a href="pages/tugas.php">Lihat semua</a>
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

                <a href="pages/jadwal.php" class="shortcut-link">
                    <span>📚</span>
                    Tambah Jadwal Kuliah
                    <b>↗</b>
                </a>

                <a href="pages/tugas.php" class="shortcut-link">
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