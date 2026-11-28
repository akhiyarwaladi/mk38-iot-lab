# Siapkan proyek akhir untuk diuji dan dikumpulkan

Buka folder `pertemuan15` yang berisi `cek_pengumpulan.py` di Visual Studio Code. Pilih **Terminal > New Terminal** dan buka PowerShell. Jalankan `python --version` untuk memastikan versi Python minimal 3.10. Semua perintah di bawah dijalankan dari folder `pertemuan15`. Ganti `kelompok-01` dengan nama folder kelompok dan gunakan nama itu secara konsisten.

## 1. Periksa struktur paling awal

Pilih nama folder kerja yang belum dipakai, lalu salin template. Pindahkan salinan firmware yang akan didemokan ke `firmware/` dan diagram proyek ke `desain/`. Folder ZIP pada langkah terakhir berasal dari folder kerja ini.

```powershell
Copy-Item template_pengumpulan kelompok-01 -Recurse
New-Item -ItemType Directory kelompok-01/firmware, kelompok-01/desain, kelompok-01/bukti
python tahapan/01_struktur.py kelompok-01
```

Keluaran pertama biasanya menyebut `laporan.pdf` dan `presentasi.pdf` karena kedua PDF masih disiapkan. Setelah berkas tersedia dan pemeriksaan diulang, keluaran yang diharapkan adalah `Struktur tersedia; isi belum diperiksa.` Buka `tahapan/01_struktur.py` untuk melihat daftar nama yang diperiksa. Gunakan `firmware/` untuk menyimpan proyek yang dapat dibuka dan dibangun, termasuk `platformio.ini` dan berkas Wokwi jika dipakai.

## 2. Jalankan satu skenario dan periksa catatannya

Mulai dari `sensor_valid`. Jalankan proyek sesuai README kelompok dan ubah masukan sensor. Catat nilai yang benar-benar muncul pada dashboard dan simpan tangkapan layar atau log ke `kelompok-01/bukti/`. Isi baris pertama pada `kelompok-01/hasil_uji.csv`. Contoh berikut memperlihatkan bentuk satu baris. Gunakan angka dan berkas dari uji kelompok sendiri.

```csv
kasus,langkah,harapan,hasil_aktual,status,bukti
sensor_valid,Ubah suhu dari 28 ke 30 derajat Celsius,Dashboard menampilkan 30 derajat Celsius,Dashboard menampilkan 30 derajat Celsius,LULUS,bukti/sensor-valid.png
```

Simpan CSV dalam UTF-8 tanpa BOM dengan koma sebagai pemisah kolom. Apit nilai yang mengandung koma dengan tanda petik ganda. Tulis jalur bukti relatif terhadap folder `kelompok-01`, misalnya `bukti/sensor-valid.png`.

```powershell
python tahapan/02_hasil.py kelompok-01
```

Program menyebut baris yang masih berstatus `BELUM_DIUJI` atau memiliki rujukan bukti yang keliru. Saat mencoba satu baris, pesan untuk baris lain yang belum diisi masih wajar. Perbaiki dulu baris pertama sampai program berhenti menyebutnya, lalu ulangi pola ini untuk setiap kasus. Urutkan pengujian dari sensor dan kendali normal, lalu perintah salah, keamanan, pemulihan koneksi, dan ketahanan antrean jika masuk lingkup proyek.

- `LULUS` berarti hasil aktual sesuai harapan.
- `GAGAL` berarti hasil berbeda dari harapan. Isi hasil aktual dan simpan buktinya.
- `TIDAK_BERLAKU` berarti kasus di luar lingkup proyek. Tulis alasan pada `hasil_aktual`, lalu lampirkan bukti lokal yang menjelaskan lingkup tersebut, misalnya catatan desain.

## 3. Lengkapi metadata dan jalankan pemeriksa lengkap

Isi `kelompok-01/project.json` dengan kode kelompok, judul, versi yang didemokan, lingkungan pengujian, serta nama dan NIM kelima anggota. Cantumkan ID fitur menurut level dalam brief proyek dan tulis keterbatasannya. Lengkapi `kelompok-01/README.md` dengan perangkat lunak yang perlu dipasang, urutan menjalankan layanan, konfigurasi contoh, dan cara menjalankan skenario demo.

![Contoh metadata kelompok di editor Visual Studio Code](screenshots/metadata-kelompok.jpg)

Contoh `project.json` yang terisi. Ganti seluruh nilai contoh dengan data kelompok sendiri.

Simpan laporan dan presentasi sebagai `laporan.pdf` dan `presentasi.pdf`. Periksa kembali folder pengumpulan dan simpan hanya contoh konfigurasi yang diperlukan untuk menjalankan proyek. Gunakan `.env.example` jika proyek memerlukan `.env` lokal.

```powershell
python cek_pengumpulan.py kelompok-01
```

Pemeriksa membaca struktur, metadata, hasil uji, dan jalur bukti. Selesaikan tiap pesan kesalahan sebelum membuat ZIP. Buka sendiri setiap PDF serta beberapa bukti dan cocokkan dengan hasil aktual pada CSV. Pemeriksaan otomatis ini memeriksa berkas dan isinya sesuai aturan skrip. Kelompok tetap menjalankan dan menilai hasil pengujiannya.

## 4. Kemas ZIP dan coba jalankan dari hasil ekstraksi

Pilih folder `kelompok-01-verifikasi` yang belum tersedia. Buat arsip, ekstrak, lalu periksa isi dari folder baru.

```powershell
python cek_pengumpulan.py kelompok-01 --zip kelompok-01.zip
Expand-Archive kelompok-01.zip kelompok-01-verifikasi
python cek_pengumpulan.py kelompok-01-verifikasi
```

![Keluaran saat PDF masih kurang, satu status belum diisi, lalu paket hasil ekstraksi siap diperiksa](screenshots/pemeriksaan-paket.png)

Keluaran pemeriksa pada paket contoh. `siap_diperiksa: true` menandakan berkas hasil ekstraksi lolos aturan pemeriksa.

Arsip memuat `MANIFEST_SHA256.json` yang berisi hash berkas. Di folder hasil ekstraksi, buka README kelompok dan ikuti petunjuknya seperti penguji baru. Catat bagian yang masih bergantung pada jalur di komputer pembuat, variabel lingkungan yang belum dijelaskan, atau layanan yang belum dijalankan. Perbaiki sumbernya di `kelompok-01`, buat kembali ZIP, dan uji ulang dari folder ekstraksi baru.

Untuk memahami versi lengkap pemeriksa, cari `inspect` dan `main` di `cek_pengumpulan.py`. Hubungkan pemeriksaan struktur dengan tahap 1, pemeriksaan CSV dengan tahap 2, dan pembuatan arsip dengan opsi `--zip`.
