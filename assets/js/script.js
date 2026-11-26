
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // 1. KONFIRMASI SEBELUM MENGHAPUS DATA
    // =====================================

    document.addEventListener("submit", function (event) {

        const form = event.target;

        if (form.matches("[data-confirm]")) {
            const pesan = form.dataset.confirm;

            const yakin = confirm(
                pesan || "Apakah kamu yakin ingin menghapus data ini?"
            );

            if (!yakin) {
                event.preventDefault();
            }
        }

    });


    // =====================================
    // 2. MENCEGAH FORM DIKIRIM BERKALI-KALI
    // =====================================

    document.addEventListener("submit", function (event) {

        const form = event.target;

        if (!form.matches("[data-prevent-double-submit]")) {
            return;
        }

        if (form.dataset.submitting === "true") {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = "true";

        const tombol = form.querySelector(
            'button[type="submit"], input[type="submit"]'
        );

        if (tombol) {
            tombol.disabled = true;
            tombol.dataset.originalText =
                tombol.tagName === "INPUT"
                    ? tombol.value
                    : tombol.textContent;

            if (tombol.tagName === "INPUT") {
                tombol.value = "Memproses...";
            } else {
                tombol.textContent = "Memproses...";
            }
        }

    });

});


// =====================================
// 3. API WILAYAH INDONESIA
// =====================================

document.addEventListener("DOMContentLoaded", function () {

    const provinsi = document.getElementById("provinsi");
    const kabupaten = document.getElementById("kabupaten");
    const kecamatan = document.getElementById("kecamatan");
    const desa = document.getElementById("desa");

    // Berhenti jika halaman bukan halaman registrasi
    if (!provinsi || !kabupaten || !kecamatan || !desa) {
        return;
    }

    const API = "https://wilayah.rone.dev/api";

    // Mengambil data wilayah dari API
    async function ambilWilayah(url, select, placeholder) {

        select.innerHTML = `<option value="">Memuat data...</option>`;
        select.disabled = true;

        try {
            const response = await fetch(url);

            if (!response.ok) {
                throw new Error("Gagal mengambil data wilayah");
            }

            const hasil = await response.json();

            if (!hasil.success || !hasil.data.items) {
                throw new Error("Format data tidak sesuai");
            }

            select.innerHTML =
                `<option value="">${placeholder}</option>`;

            hasil.data.items.forEach(function (wilayah) {
                const option = document.createElement("option");

                option.value = wilayah.code;
                option.textContent = wilayah.name;

                select.appendChild(option);
            });

            select.disabled = false;

        } catch (error) {
            select.innerHTML =
                `<option value="">Gagal memuat data</option>`;

            console.error(error);
        }
    }

    function resetSelect(select, placeholder) {
        select.innerHTML =
            `<option value="">${placeholder}</option>`;
        select.disabled = true;
    }

    // Muat provinsi saat halaman dibuka
    ambilWilayah(
        `${API}/0`,
        provinsi,
        "Pilih Provinsi"
    );

    // Ketika provinsi dipilih
    provinsi.addEventListener("change", function () {

        resetSelect(kabupaten, "Pilih Kabupaten/Kota");
        resetSelect(kecamatan, "Pilih Kecamatan");
        resetSelect(desa, "Pilih Desa/Kelurahan");

        if (this.value) {
            ambilWilayah(
                `${API}/${this.value}`,
                kabupaten,
                "Pilih Kabupaten/Kota"
            );
        }
    });

    // Ketika kabupaten/kota dipilih
    kabupaten.addEventListener("change", function () {

        resetSelect(kecamatan, "Pilih Kecamatan");
        resetSelect(desa, "Pilih Desa/Kelurahan");

        if (this.value) {
            ambilWilayah(
                `${API}/${provinsi.value}/${this.value}`,
                kecamatan,
                "Pilih Kecamatan"
            );
        }
    });

    // Ketika kecamatan dipilih
    kecamatan.addEventListener("change", function () {

        resetSelect(desa, "Pilih Desa/Kelurahan");

        if (this.value) {
            ambilWilayah(
                `${API}/${provinsi.value}/${kabupaten.value}/${this.value}`,
                desa,
                "Pilih Desa/Kelurahan"
            );
        }
    });

});
