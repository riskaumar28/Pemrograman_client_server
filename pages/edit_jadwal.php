
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$user_id = (int) $_SESSION["user_id"];
$id = (int) ($_GET["id"] ?? 0);

// Ambil data jadwal milik pengguna
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT
        schedules.id,
        schedules.course_id,
        courses.course_name,
        courses.lecturer,
        schedules.day_of_week,
        schedules.start_time,
        schedules.end_time,
        schedules.room
     FROM schedules
     JOIN courses ON schedules.course_id = courses.id
     WHERE schedules.id = ? AND schedules.user_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$jadwal = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$jadwal) {
    die("Jadwal tidak ditemukan.");
}

$hari = [
    1 => "Senin",
    2 => "Selasa",
    3 => "Rabu",
    4 => "Kamis",
    5 => "Jumat",
    6 => "Sabtu",
    7 => "Minggu"
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jadwal - StudyMate</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

    <header class="dashboard-header">
        <h2>StudyMate</h2>
        <nav>
            <a href="../dashboard.php">Dashboard</a>
            <a href="jadwal.php">Jadwal Kuliah</a>
            <a href="../logout.php">Keluar</a>
        </nav>
    </header>

    <main class="dashboard-container">

        <section class="welcome-section">
            <h1>Edit Jadwal Kuliah</h1>
            <p>Perbarui informasi jadwal perkuliahanmu.</p>
        </section>

        <section class="dashboard-content">

            <form action="../process/edit_jadwal_process.php" method="POST">

                <input type="hidden" name="id"
                    value="<?= (int) $jadwal["id"] ?>">

                <label>Nama Mata Kuliah</label>
                <input type="text" name="course_name"
                    value="<?= htmlspecialchars($jadwal["course_name"]) ?>"
                    required>

                <label>Nama Dosen</label>
                <input type="text" name="lecturer"
                    value="<?= htmlspecialchars($jadwal["lecturer"]) ?>"
                    required>

                <label>Hari</label>
                <select name="day_of_week" required>
                    <?php foreach ($hari as $nomor => $nama_hari): ?>
                        <option value="<?= $nomor ?>"
                            <?= $jadwal["day_of_week"] == $nomor ? "selected" : "" ?>>
                            <?= $nama_hari ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Jam Mulai</label>
                <input type="time" name="start_time"
                    value="<?= substr($jadwal["start_time"], 0, 5) ?>"
                    required>

                <label>Jam Selesai</label>
                <input type="time" name="end_time"
                    value="<?= substr($jadwal["end_time"], 0, 5) ?>"
                    required>

                <label>Ruang Kelas</label>
                <input type="text" name="room"
                    value="<?= htmlspecialchars($jadwal["room"]) ?>"
                    required>

                <button type="submit">Simpan Perubahan</button>

            </form>

        </section>

    </main>

</body>
</html>
