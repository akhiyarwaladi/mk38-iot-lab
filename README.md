# Praktikum Internet of Things, MK38

Panduan dan proyek praktikum pertemuan 9 sampai 15, Program Studi Informatika Universitas Jambi. Pertemuan 16 dijadwalkan untuk UAS.

[**Unduh ZIP Smart Parking**](https://github.com/akhiyarwaladi/mk38-iot-lab/releases/download/smart-parking-2026-11-29/praktikum-smart-parking.zip) · [Panduan praktikum Smart Parking](smart-parking)

| Pertemuan | Hasil yang dapat diperiksa |
|---|---|
| [9](pertemuan09) | ESP32 mengirim data melalui REST. Laravel menyimpan data di MySQL dan menampilkannya pada dashboard. |
| [10](pertemuan10) | MQTT membawa data sensor dan perintah. Node-RED menampilkan pesan dan mencatat data ke SQLite. |
| [11](pertemuan11) | Cloud menerima data dan mengirim perintah. Kelompok memilih topik dan menyusun proposal proyek. |
| [12](pertemuan12) | Skematik, rancangan casing (*enclosure*), dan laporan kemajuan pertama. |
| [13](pertemuan13) | Koneksi TLS, autentikasi, dan aturan kendali lokal yang tetap berjalan saat jaringan terputus. |
| [14](pertemuan14) | Gateway meneruskan data ke cloud. Data uji menunjukkan latensi dan dampak gangguan. |
| [15](pertemuan15) | Prototipe, laporan pengujian, serta berkas presentasi siap dikumpulkan. |

Mulai API dan dashboard dari [panduan Laravel](pertemuan09/05_api_laravel/README.md). Instal dependency menurut lockfile dan isi konfigurasi lokal dari contoh.

Buka README pertemuan, lalu ikuti **TAHAPAN.md** untuk urutan praktik. Folder `cuplikan` menyimpan perintah, potongan kode, dan contoh respons yang ditautkan dari modul. Program lengkap ada di folder proyek.

## Di mana menaruh C++?

Sunting kode di VS Code. PlatformIO mengompilasi kode menjadi firmware, lalu Wokwi menjalankan firmware itu. Buka folder yang langsung memuat `platformio.ini`. Program aktif berada di `src/main.cpp`. Konfigurasi simulator berada di `wokwi.toml` dan rangkaian di `diagram.json`.

Setiap berkas di `versi/` berisi satu program utuh. Untuk mengganti tahap, hentikan Wokwi, salin isi versi yang dipilih ke `src/main.cpp`, lalu simpan. Jalankan **PlatformIO: Build** melalui F1. Setelah build berhasil, pilih **Wokwi: Start Simulator**. Simpan hanya satu program yang memiliki `setup()` dan `loop()` di `src/`.

Ekstrak paket ke jalur pendek, misalnya `C:\IoT` di Windows. Pertahankan nama folder di dalam paket. Pada praktikum Laravel pertemuan 9, buka `05_api_laravel/esp32` untuk PlatformIO. Jalankan PHP dan Composer dari `05_api_laravel/backend`. Jalankan skrip uji dalam `client_python` dari `05_api_laravel` memakai Python 3.10 atau lebih baru. Ikuti nama alat dan folder yang ditulis di atas kotak perintah pada panduan.

Gunakan jendela terpisah ketika server laptop dan simulator berjalan bersama. Untuk Laravel, jendela VS Code pertama membuka `05_api_laravel` dengan terminal server/uji; gunakan File > New Window untuk membuka `05_api_laravel/esp32` pada jendela kedua. Jangan mengganti folder pada jendela yang sedang menjalankan server. Node-RED, broker, dan gateway juga perlu terminal yang tetap berjalan.

Isi API key dan password di berkas lokal masing-masing. Sebelum mengumpulkan proyek, periksa agar `.env`, `secrets.h`, *private key*, dan database pribadi tetap di komputer. Manifest publikasi mencatat asal berkas serta SHA-256. Laravel dan dependensinya menggunakan lisensi asal.
