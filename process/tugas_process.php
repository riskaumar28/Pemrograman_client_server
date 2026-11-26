
<?php
session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/tugas.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$course_id = (int) ($_POST["course_id"] ?? 0);
$title = trim($_POST["title"] ?? "");
$description = trim($_POST["description"] ?? "");
$deadline = trim($_POST["deadline"] ?? "");

if ($course_id <= 0 || $title === "" || $deadline === "") {
    die("Semua kolom wajib harus diisi.");
}

// Pastikan mata kuliah milik pengguna yang login
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id FROM courses WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $course_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($stmt);
    die("Mata kuliah tidak ditemukan.");
}

mysqli_stmt_close($stmt);

// Mengubah format tenggat waktu
$date = DateTime::createFromFormat('Y-m-d\TH:i', $deadline);

if (!$date || $date->format('Y-m-d\TH:i') !== $deadline) {
    die("Format tenggat waktu tidak valid.");
}

$deadline_db = $date->format('Y-m-d H:i:s');

// Menyimpan tugas
$stmt = mysqli_prepare(
    $koneksi,
    "INSERT INTO tasks
    (user_id, course_id, title, description, deadline)
    VALUES (?, ?, ?, ?, ?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "iisss",
    $user_id,
    $course_id,
    $title,
    $description,
    $deadline_db
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: ../pages/tugas.php?status=success");
    exit;
}

mysqli_stmt_close($stmt);
die("Gagal menyimpan tugas.");
?>
