# Pertemuan 10 — MQTT dan Node-RED

[Unduh modul PDF](modul.pdf).

Kirim satu pesan teks dari ESP32, ubah pesan menjadi JSON sensor, lalu tambahkan kendali LED. Setelah pertukaran MQTT terbukti, gunakan Node-RED untuk memeriksa pesan, menyimpannya ke SQLite, dan menampilkannya di dashboard.

## Tempat setiap layanan berjalan

| Bagian | Alamat | Peran |
|---|---|---|
| Broker MQTT publik HiveMQ | `broker.hivemq.com:1883` | Meneruskan pesan antara ESP32, klien uji, dan Node-RED. Praktikum ini memakai layanan publik tanpa akun HiveMQ dan tanpa pemasangan broker di laptop. |
| Node-RED | `http://localhost:1880/` | Editor dan server untuk dashboard. Dijalankan di laptop melalui terminal VS Code. Konfigurasi praktikum membatasi akses ke laptop dan tidak meminta akun Node-RED. |
| SQLite | `node_red/data/sensor.sqlite` | Berkas database yang dibuat Node-RED pada tahap 3. |
| ESP32 | Simulator Wokwi di VS Code | Mengirim data sensor, menerima perintah, lalu melaporkan keadaan LED. |

Broker memakai koneksi TCP publik. Gunakan topik milik kelompok dan kirim data simulasi saja. [Dokumentasi broker publik HiveMQ.](https://www.hivemq.com/mqtt/public-mqtt-broker/)

## Siapkan proyek

1. Siapkan VS Code dengan ekstensi PlatformIO IDE dan Wokwi. Buka satu folder yang memuat `platformio.ini`. Pilih **PlatformIO: Build**, tunggu `SUCCESS`, lalu pilih **Wokwi: Start Simulator** dari F1. [Panduan aktivasi Wokwi.](https://docs.wokwi.com/vscode/getting-started)
2. Siapkan Node.js 22 atau lebih baru. Di VS Code, pilih **Terminal > New Terminal**, pilih profil PowerShell pada Windows, lalu masuk ke folder `pertemuan10/node_red`. Jalankan perintah berikut sekali saat menyiapkan paket:

   ```powershell
   node --version
   npm.cmd ci
   ```

   Pada macOS/Linux jalankan `npm ci`. Jika Windows menolak eksekusi `npm.ps1`, gunakan `npm.cmd` seperti pada contoh.
3. Tentukan satu akar topik yang unik, misalnya `unja/mk38/p10/kelompok-01-4827`. Ganti bagian akhir dengan kode kelompok yang ditetapkan pengajar. Samakan `TOPIC_ROOT` di tiga berkas `include/config.h` dan `topicRoot` di `node_red/config.json`. Gunakan huruf kecil yang sama, tanpa garis miring di akhir. Modul menggunakan akar itu untuk membentuk empat topik berikut:

| Akhiran | Isi pesan | Arah |
|---|---|---|
| `/pesan` | Teks `Halo dari ESP32` | ESP32 → broker |
| `/sensor` | JSON suhu, kelembapan, dan keadaan LED pada tahap kendali | ESP32 → broker → Node-RED |
| `/led/set` | Teks `on` atau `off` | Klien uji atau Node-RED → broker → ESP32 |
| `/led/state` | Teks keadaan aktual `on` atau `off` | ESP32 → broker → klien uji atau Node-RED |

Contohnya, akar topik `unja/mk38/p10/kelompok-01-4827` menghasilkan topik sensor `unja/mk38/p10/kelompok-01-4827/sensor`. DHT22 terhubung ke GPIO 15 dan LED ke GPIO 23 melalui resistor 220 Ω. Sambungannya sudah tersedia di setiap `diagram.json`.

Lanjutkan dengan [langkah ESP32 dan Node-RED](TAHAPAN.md).
