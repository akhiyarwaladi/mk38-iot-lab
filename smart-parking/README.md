# Praktikum Smart Parking

| Folder | Isi |
|---|---|
| [smart_parking](smart_parking) | Lima tahap ESP32 dan server demo Python dengan SQLite |
| [parking_qris_laravel](parking_qris_laravel) | Backend Laravel untuk database MySQL atau MariaDB dan Midtrans Sandbox |
| [smart_parking_qris](smart_parking_qris) | Firmware PlatformIO dan diagram Wokwi untuk backend Laravel |
| [cuplikan](cuplikan) | Potongan kode dan perintah sesuai urutan di PDF praktikum |

Buka berkas di GitHub dan pilih **Copy raw file** untuk menyalin kode. Ikuti urutan dalam PDF praktikum untuk mengatur database, menjalankan server, memilih tahap firmware, dan menguji simulator. Saat menjalankan proyek PlatformIO, buka folder yang memuat `platformio.ini` sebagai workspace VS Code.

Kode Bab 7 dari Asim Zulfiqar digunakan sesuai lisensi MIT yang disertakan pada folder firmware. Proyek demo berjalan pada port 8765. Proyek Laravel berjalan pada port 8000 dan memakai Server Key Sandbox yang disimpan di `.env` pada komputer masing-masing.
