
<?php
session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/jadwal.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$id = (int) ($_POST["id"] ?? 0);
$course_name = trim($_POST["course_name"] ?? "");
$lecturer = trim($_POST["lecturer"] ?? "");
$day = (int) ($_POST["day_of_week"] ?? 0);
$start_time = $_POST["start_time"] ?? "";
$end_time = $_POST["end_time"] ?? "";
$room = trim($_POST["room"] ?? "");

if (
    $id <= 0 ||
    $course_name === "" ||
    $lecturer === "" ||
    $day < 1 || $day > 7 ||
    $start_time === "" ||
    $end_time === "" ||
    $room === ""
) {
    die("Data jadwal tidak lengkap.");
}

if ($start_time >= $end_time) {
    die("Jam selesai harus lebih besar dari jam mulai.");
}

// Periksa kepemilikan jadwal
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT course_id FROM schedules
     WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$jadwal = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$jadwal) {
    die("Jadwal tidak ditemukan.");
}

$course_id = (int) $jadwal["course_id"];

// Mulai transaksi
mysqli_begin_transaction($koneksi);

try {
    // Perbarui data mata kuliah
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE courses
         SET course_name = ?, lecturer = ?
         WHERE id = ? AND user_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssii",
        $course_name,
        $lecturer,
        $course_id,
        $user_id
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui mata kuliah.");
    }

    mysqli_stmt_close($stmt);

    // Perbarui jadwal
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE schedules
         SET day_of_week = ?, start_time = ?,
             end_time = ?, room = ?
         WHERE id = ? AND user_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "isssii",
        $day,
        $start_time,
        $end_time,
        $room,
        $id,
        $user_id
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui jadwal.");
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($koneksi);

    header("Location: ../pages/jadwal.php?status=updated");
    exit;

} catch (Exception $e) {
    mysqli_rollback($koneksi);
    die($e->getMessage());
}
?>
