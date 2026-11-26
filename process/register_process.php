<?php
session_start();

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../register.php");
    exit;
}

$nama = trim($_POST["nama"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($nama === "" || $email === "" || $password === "") {
    echo "Semua kolom wajib diisi.";
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "Format email tidak valid.";
    exit;
}

if (strlen($password) < 8) {
    echo "Kata sandi minimal 8 karakter.";
    exit;
}

// Periksa apakah email sudah terdaftar
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id FROM users WHERE email = ?"
);

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    echo "Email sudah terdaftar.";
    exit;
}

mysqli_stmt_close($stmt);

// Simpan akun baru
$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = mysqli_prepare(
    $koneksi,
    "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $nama,
    $email,
    $password_hash
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: ../login.php?register=success");
    exit;
}

mysqli_stmt_close($stmt);
echo "Registrasi gagal. Silakan coba kembali.";
?>
