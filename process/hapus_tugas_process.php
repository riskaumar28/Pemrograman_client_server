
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

$id = (int) ($_POST["id"] ?? 0);
$user_id = (int) $_SESSION["user_id"];

if ($id <= 0) {
    header("Location: ../pages/tugas.php");
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM tasks WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);

if (mysqli_stmt_execute($stmt) &&
    mysqli_stmt_affected_rows($stmt) > 0) {

    mysqli_stmt_close($stmt);
    header("Location: ../pages/tugas.php?status=deleted");
    exit;
}

mysqli_stmt_close($stmt);

header("Location: ../pages/tugas.php?status=error");
exit;
?>

