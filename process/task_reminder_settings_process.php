<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../pages/tugas.php");
    exit;
}

$csrfToken = $_POST["csrf_token"] ?? "";

if (!is_string($csrfToken)
    || !isset($_SESSION["csrf_token"])
    || !hash_equals($_SESSION["csrf_token"], $csrfToken)) {
    http_response_code(403);
    exit("Sesi tidak valid. Muat ulang halaman tugas.");
}

$enabled = isset($_POST["enabled"]) && $_POST["enabled"] === "1" ? 1 : 0;
$intervalInput = $_POST["interval_value"] ?? null;
$intervalValue = is_string($intervalInput)
    ? filter_var($intervalInput, FILTER_VALIDATE_INT)
    : false;
$intervalUnit = $_POST["interval_unit"] ?? "";
$repeatInput = $_POST["repeat_count"] ?? null;
$repeatCount = is_string($repeatInput)
    ? filter_var($repeatInput, FILTER_VALIDATE_INT)
    : false;
$unitMultipliers = [
    "minutes" => 1,
    "hours" => 60,
    "days" => 1440
];

if ($intervalValue === false
    || $intervalValue < 1
    || !is_string($intervalUnit)
    || !isset($unitMultipliers[$intervalUnit])
    || $repeatCount === false
    || $repeatCount < 1
    || $repeatCount > 30) {
    header("Location: ../pages/tugas.php?reminder_status=invalid");
    exit;
}

if ($intervalValue > intdiv(525600, $unitMultipliers[$intervalUnit])) {
    header("Location: ../pages/tugas.php?reminder_status=invalid");
    exit;
}

$intervalMinutes = $intervalValue * $unitMultipliers[$intervalUnit];

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/task_reminders.php";

taskReminderPengaturanSimpan(
    $koneksi,
    (int) $_SESSION["user_id"],
    $enabled,
    $intervalMinutes,
    $repeatCount
);

mysqli_close($koneksi);
header("Location: ../pages/tugas.php?reminder_status=saved");
exit;
