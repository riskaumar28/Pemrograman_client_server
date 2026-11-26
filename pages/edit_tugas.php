
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$user_id = (int) $_SESSION["user_id"];
$id = (int) ($_GET["id"] ?? 0);

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT tasks.*, courses.course_name
     FROM tasks
     JOIN courses ON tasks.course_id = courses.id
     WHERE tasks.id = ? AND tasks.user_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$tugas = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$tugas) {
    die("Tugas tidak ditemukan.");
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id, course_name FROM courses WHERE user_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$courses = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tugas - StudyMate</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

<main class="dashboard-content">

    <h1>Edit Tugas</h1>

    <form action="../process/edit_tugas_process.php" method="POST">

        <input type="hidden" name="id"
               value="<?= (int) $tugas['id'] ?>">

        <label>Mata Kuliah</label>
        <select name="course_id" required>
            <?php while ($course = mysqli_fetch_assoc($courses)) : ?>
                <option
                    value="<?= (int) $course['id'] ?>"
                    <?= $course['id'] == $tugas['course_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($course['course_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Nama Tugas</label>
        <input type="text" name="title"
               value="<?= htmlspecialchars($tugas['title']) ?>" required>

        <label>Deskripsi</label>
        <textarea name="description" rows="4"><?= htmlspecialchars($tugas['description'] ?? '') ?></textarea>

        <label>Tenggat Waktu</label>
        <input type="datetime-local" name="deadline"
               value="<?= date('Y-m-d\TH:i', strtotime($tugas['deadline'])) ?>"
               required>

        <button type="submit">Simpan Perubahan</button>

    </form>

    <p>
        <a href="tugas.php">Kembali ke Daftar Tugas</a>
    </p>

</main>

</body>
</html>
