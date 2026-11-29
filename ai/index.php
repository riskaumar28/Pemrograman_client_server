<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

define("STUDYMATE_ACCESS", true);
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/assistant.php";

$userId = (int) $_SESSION["user_id"];
$_SESSION["csrf_token"] = $_SESSION["csrf_token"] ?? bin2hex(random_bytes(32));
$csrfToken = $_SESSION["csrf_token"];
$messages = [];

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT role, message
     FROM chat_history
     WHERE user_id = ?
     ORDER BY id DESC
     LIMIT 40"
);

if (!$stmt) {
    throw new RuntimeException("Gagal menyiapkan riwayat percakapan.");
}

mysqli_stmt_bind_param($stmt, "i", $userId);

if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    throw new RuntimeException("Gagal memuat riwayat percakapan: " . $error);
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    throw new RuntimeException("Gagal membaca riwayat percakapan: " . $error);
}

$messages = array_reverse(mysqli_fetch_all($result, MYSQLI_ASSOC));
mysqli_stmt_close($stmt);
mysqli_close($koneksi);

function chatbotAman($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$aiConfigured = aiSiapDigunakan();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Chatbot - StudyMate</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=5">
    <link rel="stylesheet" href="../assets/css/chatbot.css?v=1">
</head>
<body>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">S</div>
            <div>
                <h2>StudyMate</h2>
                <span>Teman Kuliahmu</span>
            </div>
        </div>
        <p class="menu-label">MENU UTAMA</p>
        <nav class="sidebar-menu">
            <a href="../dashboard.php" class="menu-item"><span>⌂</span> Dashboard</a>
            <a href="../pages/jadwal.php" class="menu-item"><span>▦</span> Jadwal Kuliah</a>
            <a href="../pages/tugas.php" class="menu-item"><span>✓</span> Daftar Tugas</a>
        </nav>
        <p class="menu-label">LAINNYA</p>
        <nav class="sidebar-menu">
            <a href="index.php" class="menu-item active" aria-current="page">
                <span>✧</span> AI Chatbot
            </a>
            <a href="../telegram/index.php" class="menu-item">
                <span>♧</span> Telegram
            </a>
        </nav>
        <div class="sidebar-bottom">
            <a href="../logout.php" class="logout-link">↪ Keluar</a>
        </div>
    </aside>

    <main class="main-content chatbot-page">
        <header class="top-header">
            <div class="header-greeting">
                <p class="header-subtitle">TEMAN BELAJAR DIGITAL</p>
                <h2>AI Chatbot StudyMate</h2>
                <p>Tanya materi, atur rencana belajar, atau cek jadwal dan tugasmu.</p>
            </div>
        </header>

        <?php if (!$aiConfigured): ?>
            <div class="chatbot-notice" role="status">
                Chatbot belum diaktifkan. Admin perlu mengatur
                <code>AI_API_KEY</code> di environment server atau menyalin
                <code>config/ai.local.example.php</code> menjadi
                <code>config/ai.local.php</code> dan mengisi API key.
            </div>
        <?php endif; ?>

        <section class="chatbot-panel" aria-label="Percakapan dengan StudyMate">
            <div class="chatbot-intro">
                <span class="chatbot-avatar">✧</span>
                <div>
                    <strong>StudyMate AI</strong>
                    <small>Asisten belajar pribadi</small>
                </div>
            </div>

            <div class="chatbot-messages" id="chat-messages"
                 aria-live="polite" aria-label="Riwayat pesan">
                <?php if (!$messages): ?>
                    <div class="chat-message assistant-message">
                        <div class="message-bubble">
                            Halo! Aku StudyMate. Aku bisa bantu menjelaskan materi,
                            menyusun rencana belajar, dan menjawab berdasarkan jadwal
                            serta tugas yang tersimpan di akunmu. Mau mulai dari mana?
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $message): ?>
                        <div class="chat-message <?= $message["role"] === "user"
                            ? "user-message" : "assistant-message" ?>">
                            <div class="message-bubble"><?= nl2br(
                                chatbotAman($message["message"])
                            ) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form class="chatbot-form" id="chat-form">
                <input type="hidden" id="csrf-token"
                       value="<?= chatbotAman($csrfToken) ?>">
                <label class="sr-only" for="chat-input">Tulis pesan</label>
                <textarea id="chat-input" name="message" rows="1" maxlength="2000"
                          placeholder="Tulis pertanyaanmu..." required></textarea>
                <button type="submit" id="chat-send">Kirim</button>
            </form>
            <p class="chatbot-privacy">
                Riwayat chat tersimpan di akunmu dan dikirim ke penyedia AI
                yang dikonfigurasi StudyMate agar dapat dijawab.
            </p>
        </section>
    </main>
</div>
<script src="../assets/js/chatbot.js?v=1"></script>
</body>
</html>
