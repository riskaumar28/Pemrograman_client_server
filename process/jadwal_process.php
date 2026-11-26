
<?php
session_start();

require_once "../config/database.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/jadwal.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$course_name = trim($_POST["course_name"] ?? "");
$lecturer = trim($_POST["lecturer"] ?? "");
$day = (int) ($_POST["day_of_week"] ?? 0);
$start_time = $_POST["start_time"] ?? "";
$end_time = $_POST["end_time"] ?? "";
$room = trim($_POST["room"] ?? "");

if (
    $course_name === "" ||
    $lecturer === "" ||
    $day < 1 || $day > 7 ||
    $start_time === "" ||
    $end_time === "" ||
    $room === ""
) {
    die("Semua kolom wajib diisi dengan benar.");
}

if ($start_time >= $end_time) {
    die("Jam selesai harus lebih besar dari jam mulai.");
}

// Simpan mata kuliah
$stmt = mysqli_prepare(
    $koneksi,
    "INSERT INTO courses (user_id, course_name, lecturer)
     VALUES (?, ?, ?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "iss",
    $user_id,
    $course_name,
    $lecturer
);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Gagal menyimpan mata kuliah.");
}

$course_id = mysqli_insert_id($koneksi);
mysqli_stmt_close($stmt);

// Simpan jadwal kuliah
$stmt = mysqli_prepare(
    $koneksi,
    "INSERT INTO schedules
    (user_id, course_id, day_of_week, start_time, end_time, room)
    VALUES (?, ?, ?, ?, ?, ?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "iiisss",
    $user_id,
    $course_id,
    $day,
    $start_time,
    $end_time,
    $room
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: ../pages/jadwal.php?status=success");
    exit;
}

// Jika jadwal gagal disimpan, hapus mata kuliah yang baru dibuat
mysqli_stmt_close($stmt);

$hapus = mysqli_prepare(
    $koneksi,
    "DELETE FROM courses WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($hapus, "ii", $course_id, $user_id);
mysqli_stmt_execute($hapus);
mysqli_stmt_close($hapus);

die("Gagal menyimpan jadwal kuliah.");
?>
