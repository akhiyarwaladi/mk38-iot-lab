# Praktikum Smart Parking

[**Unduh ZIP Smart Parking**](https://github.com/akhiyarwaladi/mk38-iot-lab/releases/download/smart-parking-2026-11-29/praktikum-smart-parking.zip)

Ekstrak seluruh isi ZIP. Di Windows, gunakan folder dengan jalur pendek, misalnya `C:\IoT`, agar PlatformIO dapat membaca berkas pustaka saat build. Dari folder `smart-parking` hasil ekstraksi, buka [modul praktikum](docs/modul-smart-parking.pdf) dan mulai dari langkah 1.

| Folder | Isi |
|---|---|
| [docs](docs) | [PDF](docs/modul-smart-parking.pdf), [naskah](docs/modul-smart-parking.md), [sumber LaTeX](docs/modul-smart-parking.tex), dan [gambar panduan](docs/screenshots) |
| [praktik/esp32-demo](praktik/esp32-demo) | Langkah 1–10. PlatformIO, Wokwi, server Python, dan SQLite. |
| [praktik/laravel-qris](praktik/laravel-qris) | Langkah 11–18. API, MySQL atau MariaDB, dan Midtrans Sandbox. |
| [praktik/esp32-qris](praktik/esp32-qris) | Langkah 19–21. Firmware untuk pengujian palang dengan Laravel. |
| [cuplikan](cuplikan) | Contoh perintah dan kode yang bisa dibuka langsung dari paket. |

Untuk langkah pertama, pilih **File > Open Folder** di VS Code dan buka `praktik/esp32-demo`. Folder itu langsung berisi `platformio.ini`, `diagram.json`, dan `wokwi.toml`. Siapkan PlatformIO IDE, Wokwi Simulator, dan Python sesuai langkah 2.

Siapkan PHP, Composer, dan MySQL atau MariaDB saat mulai bagian Laravel. Ikuti langkah 12–14 untuk memasang dependensi dan membuat `.env` dari `.env.example`. Isi Server Key Midtrans **Sandbox** milik kelompok pada langkah 16.

Untuk menyusun PDF setelah mengedit sumber LaTeX, buka terminal pada folder `docs` dan jalankan `pdflatex modul-smart-parking.tex` dua kali. Folder `screenshots` harus berada di samping berkas `.tex`.
