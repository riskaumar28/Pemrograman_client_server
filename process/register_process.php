<?php
session_start();

define("STUDYMATE_ACCESS", true);

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../register.php");
    exit;
}

function kembaliKeRegister($kode)
{
    header("Location: ../register.php?error=" . urlencode($kode));
    exit;
}

$nama = trim($_POST["nama"] ?? "");
$email = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";

if ($nama === "" || $email === "" || $password === "") {
    kembaliKeRegister("kosong");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    kembaliKeRegister("email_tidak_valid");
}

if (mb_strlen($nama) > 100) {
    kembaliKeRegister("nama_terlalu_panjang");
}

if (strlen($password) < 8) {
    kembaliKeRegister("password_pendek");
}

$stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
$sudahTerdaftar = mysqli_stmt_num_rows($stmt) > 0;
mysqli_stmt_close($stmt);

if ($sudahTerdaftar) {
    kembaliKeRegister("email_terdaftar");
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare(
    $koneksi,
    "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
);
mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $passwordHash);

if (!mysqli_stmt_execute($stmt)) {
    $errno = mysqli_stmt_errno($stmt);
    mysqli_stmt_close($stmt);

    if ($errno === 1062) {
        kembaliKeRegister("email_terdaftar");
    }

    kembaliKeRegister("gagal");
}
mysqli_stmt_close($stmt);

header("Location: ../login.php?register=success");
exit;
?>
