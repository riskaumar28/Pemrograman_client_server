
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
$id = (int) ($_POST["id"] ?? 0);
$course_id = (int) ($_POST["course_id"] ?? 0);
$title = trim($_POST["title"] ?? "");
$description = trim($_POST["description"] ?? "");
$deadline = trim($_POST["deadline"] ?? "");

if ($id <= 0 || $course_id <= 0 || $title === "" || $deadline === "") {
    die("Semua kolom wajib harus diisi.");
}

// Pastikan tugas milik pengguna
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id FROM tasks WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($stmt);
    die("Tugas tidak ditemukan.");
}
mysqli_stmt_close($stmt);

// Pastikan mata kuliah milik pengguna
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

// Validasi tenggat waktu
$date = DateTime::createFromFormat('Y-m-d\TH:i', $deadline);

if (!$date || $date->format('Y-m-d\TH:i') !== $deadline) {
    die("Format tenggat waktu tidak valid.");
}

$deadline_db = $date->format('Y-m-d H:i:s');

// Memperbarui data tugas
$stmt = mysqli_prepare(
    $koneksi,
    "UPDATE tasks
     SET course_id = ?, title = ?, description = ?, deadline = ?
     WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "isssii",
    $course_id,
    $title,
    $description,
    $deadline_db,
    $id,
    $user_id
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: ../pages/tugas.php?status=updated");
    exit;
}

mysqli_stmt_close($stmt);
die("Gagal memperbarui tugas.");
?>
