
<?php
session_start();

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    header("Location: ../login.php?error=empty");
    exit;
}

// Cari akun berdasarkan email
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id, name, email, password FROM users WHERE email = ?"
);

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Periksa kata sandi
if ($user && password_verify($password, $user["password"])) {

    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["nama"] = $user["name"];
    $_SESSION["email"] = $user["email"];

    header("Location: ../dashboard.php");
    exit;

} else {
    header("Location: ../login.php?error=invalid");
    exit;
}
?>
