<?php
$pesanError = [
    "kosong"               => "Semua kolom wajib diisi.",
    "email_tidak_valid"    => "Format email tidak valid.",
    "nama_terlalu_panjang" => "Nama maksimal 100 karakter.",
    "password_pendek"      => "Kata sandi minimal 8 karakter.",
    "email_terdaftar"      => "Email sudah terdaftar. Silakan masuk.",
    "gagal"                => "Registrasi gagal. Silakan coba kembali.",
];
$kodeError = $_GET["error"] ?? "";
$tampilError = $pesanError[$kodeError] ?? "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - StudyMate</title>
    <link rel="stylesheet" href="assets/css/auth.css?v=4">
</head>
<body class="register-page">

    <main class="auth-container register-layout">
        <section class="register-intro" aria-label="Tentang StudyMate">
            <a class="register-brand" href="login.php" aria-label="StudyMate">
                <span class="register-brand-icon">S</span>
                <span>
                    <strong>StudyMate</strong>
                    <small>Teman Kuliahmu</small>
                </span>
            </a>

            <div class="register-intro-copy">
                <span class="register-kicker">MULAI DARI SINI</span>
                <h1>Ruang yang lebih tenang untuk perjalanan kuliahmu.</h1>
                <p>
                    Susun jadwal, catat tugas, dan jaga fokusmu selangkah demi
                    selangkah bersama StudyMate.
                </p>
                <div class="register-botanical" aria-hidden="true">
                    <span>🌿</span>
                    <span>📚</span>
                    <span>☘</span>
                </div>
            </div>
        </section>

        <section class="auth-card register-card">
            <div class="register-card-heading">
                <span class="register-kicker">AKUN BARU</span>
                <h2>Buat akun StudyMate</h2>
                <p>Isi informasi berikut untuk mulai mengatur kegiatan kuliahmu.</p>
            </div>

            <?php if ($tampilError !== ""): ?>
                <p class="register-notice register-notice-error" role="alert">
                    <?= htmlspecialchars($tampilError, ENT_QUOTES, "UTF-8") ?>
                </p>
            <?php endif; ?>

            <form action="process/register_process.php" method="POST" data-prevent-double-submit>
                <div class="register-field">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="register-field">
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

                <div class="register-field">
                    <label for="password">Kata Sandi</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                    <small class="register-field-hint">Gunakan minimal 8 karakter.</small>
                </div>

                <button type="submit">Daftar Sekarang</button>
            </form>

            <p class="auth-link">
                Sudah punya akun?
                <a href="login.php">Masuk di sini</a>
            </p>
        </section>
    </main>
    <script src="assets/js/script.js"></script>
</body>
</html>
