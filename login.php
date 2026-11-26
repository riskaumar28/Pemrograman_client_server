
<?php
session_start();

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - StudyMate</title>
    <link rel="stylesheet" href="assets/css/auth.css?v=2">
</head>
<body class="login-page">

    <main class="auth-container login-layout">
        <section class="login-intro" aria-label="Tentang StudyMate">
            <a class="login-brand" href="login.php" aria-label="StudyMate">
                <span class="login-brand-icon">S</span>
                <span>
                    <strong>StudyMate</strong>
                    <small>Teman Kuliahmu</small>
                </span>
            </a>

            <div class="login-intro-copy">
                <span class="login-kicker">RUANG BELAJARMU</span>
                <h1>Atur langkah kecilmu menuju masa depan.</h1>
                <p>
                    Satu ruang untuk membantu kegiatan kuliah terasa lebih terarah,
                    tenang, dan mudah dijalani.
                </p>
                <div class="login-botanical" aria-hidden="true">
                    <span>🌿</span>
                    <span>📚</span>
                    <span>☘</span>
                </div>
            </div>
        </section>

        <section class="auth-card login-card">
            <div class="login-card-heading">
                <span class="login-kicker">SELAMAT DATANG KEMBALI</span>
                <h2>Masuk ke akunmu</h2>
                <p>Isi detail akun untuk melanjutkan perjalanan akademikmu.</p>
            </div>

            <?php if (isset($_GET["register"]) && $_GET["register"] === "success"): ?>
                <p class="login-notice" role="status">
                    Registrasi berhasil! Silakan masuk.
                </p>
            <?php endif; ?>

            <form action="process/login_process.php" method="POST">
                <div class="login-field">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="login-field">
                    <label for="password">Kata Sandi</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit">Masuk ke StudyMate</button>
            </form>

            <p class="auth-link">
                Belum punya akun?
                <a href="register.php">Daftar di sini</a>
            </p>
        </section>
    </main>

</body>
</html>
