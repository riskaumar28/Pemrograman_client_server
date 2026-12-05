# StudyMate

StudyMate adalah aplikasi PHP dan MySQL untuk mengelola jadwal kuliah dan
tugas. Halaman PHP merender HTML dinamis, sedangkan tampilan website tetap
diatur oleh stylesheet CSS pada folder `assets/css/`.

## Struktur proyek

```text
STUDYMATE_NEW/
|-- ai/                 Chatbot AI, halaman percakapan, dan endpoint chat
|-- assets/
|   |-- css/            Gaya halaman autentikasi, dashboard, chat, dan Telegram
|   |-- images/         Gambar statis website
|   `-- js/             Interaksi browser, termasuk chatbot
|-- config/             Koneksi database dan konfigurasi layanan
|-- cron/               Pengirim pengingat terjadwal dan panduan operasional
|-- pages/              Halaman jadwal, tugas, dan formulir edit
|-- process/            Aksi form untuk login, jadwal, tugas, dan Telegram
|-- telegram/           Bot Telegram, webhook, polling, dan helper API
|-- dashboard.php       Dashboard dan kalender akademik
|-- login.php           Form login
|-- register.php        Form pendaftaran
|-- logout.php          Mengakhiri sesi pengguna
`-- index.php           Mengarahkan pengguna ke login atau dashboard
```

### File penting

- `config/database.php` menghubungkan aplikasi ke MySQL.
- `config/ai.local.php` dan `config/telegram.local.php` adalah konfigurasi
  lokal yang dapat berisi rahasia. Jangan masukkan nilainya ke Git atau bagikan
  lewat chat. Gunakan file contoh di folder `config/` sebagai referensi.
- `ai/assistant.php` menghubungkan aplikasi ke penyedia AI dan menyimpan
  percakapan pengguna.
- `telegram/handle_update.php` menangani pesan bot. `telegram/webhook.php`
  menerima update dari hosting publik, sedangkan `telegram/polling.php`
  mengambil update untuk pengembangan lokal.
- `cron/send_telegram_reminders.php` mengirim pengingat jadwal dan tenggat.
- `config/task_reminders.php` menyiapkan tabel dan menyimpan pengaturan
  pengingat tugas per pengguna. Interval dan jumlah pengingat dapat diatur di
  halaman Daftar Tugas.
- `assets/css/dashboard.css` dipakai bersama oleh halaman dashboard, jadwal,
  tugas, dan form edit. File CSS khusus seperti `auth.css`, `chatbot.css`, dan
  `telegram.css` melengkapi gaya untuk halaman masing-masing.
- `assets/js/script.js` menangani interaksi form umum dan data wilayah saat
  pendaftaran. `assets/js/chatbot.js` hanya menangani antarmuka percakapan.

## Menjalankan secara lokal dengan XAMPP

1. Letakkan folder proyek di `C:\xampp\htdocs\STUDYMATE_NEW`.
2. Jalankan Apache dan MySQL melalui XAMPP.
3. Siapkan database `studymate` serta tabel yang diperlukan.
4. Atur konfigurasi lokal di folder `config/`.
5. Buka `http://localhost/STUDYMATE_NEW/`.

Untuk konfigurasi Telegram, chatbot, serta worker pengingat lokal, lihat
[`cron/README.md`](cron/README.md).

## Tentang pemisahan file

File PHP pada `pages/`, `ai/`, dan `telegram/` menggabungkan pemrosesan data
dengan template HTML agar halaman dapat menampilkan informasi pengguna.
Markup HTML tetap menjadi keluaran halaman dan tidak dipindahkan ke file statis
yang akan kehilangan data dinamis. File CSS juga tetap terpisah dari PHP.

Nama `index.php` yang muncul di beberapa folder bukan salinan: masing-masing
adalah halaman berbeda sesuai foldernya. Aksi pada `process/` juga dipisah
berdasarkan jenis data agar validasi dan alur penyimpanan tetap jelas.

## Pendaftaran

Pengguna dapat membuat akun langsung dari `register.php` tanpa verifikasi email.
