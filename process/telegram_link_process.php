
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$user_id = (int) $_SESSION["user_id"];

// Hapus kode lama milik pengguna
$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM telegram_link_codes WHERE user_id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Buat kode acak
$code = bin2hex(random_bytes(16));
$code_hash = password_hash($code, PASSWORD_DEFAULT);

// Kode berlaku selama 10 menit
$expires_at = date("Y-m-d H:i:s", time() + 600);

// Simpan kode ke database
$stmt = mysqli_prepare(
    $koneksi,
    "INSERT INTO telegram_link_codes
    (user_id, code_hash, expires_at)
    VALUES (?, ?, ?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "iss",
    $user_id,
    $code_hash,
    $expires_at
);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION["telegram_link_code"] = $code;
    header("Location: ../telegram/index.php");
    exit;
}

die("Gagal membuat kode penghubung Telegram.");
?>
