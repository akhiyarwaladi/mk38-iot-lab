# Praktikum Smart Parking

Ikuti [PDF modul](docs/modul-smart-parking.pdf) dari langkah 1 sampai 21. Mulai dengan ESP32 dan API demo. Lanjutkan ke Laravel dan Midtrans Sandbox, lalu uji palang sampai sesi tercatat selesai.

| Folder | Isi |
|---|---|
| [docs](docs) | [PDF](docs/modul-smart-parking.pdf), [naskah](docs/modul-smart-parking.md), [sumber LaTeX](docs/modul-smart-parking.tex), dan [23 tangkapan layar](docs/screenshots) |
| [praktik/esp32-demo](praktik/esp32-demo) | Langkah 1–10. PlatformIO, Wokwi, server Python, dan SQLite. |
| [praktik/laravel-qris](praktik/laravel-qris) | Langkah 11–18. API, MySQL atau MariaDB, dan Midtrans Sandbox. |
| [praktik/esp32-qris](praktik/esp32-qris) | Langkah 19–21. Firmware untuk pengujian palang dengan Laravel. |
| [cuplikan](cuplikan) | 46 contoh perintah dan kode yang ditautkan dari modul. |

Saat berganti tahap, gunakan **File > Open Folder** di VS Code untuk membuka subfolder proyek yang disebut pada modul.

Untuk menyusun PDF setelah mengedit sumber LaTeX, buka terminal pada folder `docs` dan jalankan `pdflatex modul-smart-parking.tex` dua kali. Folder `screenshots` harus berada di samping berkas `.tex`.
