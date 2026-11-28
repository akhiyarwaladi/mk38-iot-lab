# Tahapan firmware pertemuan 11

Siapkan VS Code, ekstensi PlatformIO dan Wokwi, serta koneksi internet. Buka folder `esp32_cloud` yang berisi `platformio.ini`. Gunakan PowerShell di **Terminal > New Terminal**. Jalankan `pio run` dari terminal PlatformIO atau pilih **PlatformIO: Build** lewat F1.

Hentikan Wokwi sebelum mengganti tahap. Simpan perubahan sendiri di luar folder `src` sebelum menyalin versi latihan. Setiap tahap memakai satu `src/main.cpp`. Biarkan `src/cloud.cpp`, `src/cloud_worker.cpp`, dan folder `include` di tempatnya. Setelah muncul `SUCCESS`, tekan F1 dan pilih **Wokwi: Start Simulator**. Baca keluaran pada panel **Wokwi Terminal**.

## 1. Lihat satu respons HTTPS

```powershell
Copy-Item versi/01_https.cpp src/main.cpp
pio run
```

Firmware menyambungkan Wi-Fi, menunggu jam dari NTP, lalu meminta entri terakhir channel publik 9 setiap sekitar 20 detik waktu simulasi. Cari `HTTPS GET status=200` dan JSON berisi `entry_id`. Buka `versi/01_https.cpp` dan telusuri `setCACert()`, `http.GET()`, lalu `http.end()`.

![Tangkapan layar Wokwi dari uji GET channel publik 9](bukti/01-https-get-wokwi.jpg)

## 2. Pisahkan hasil HTTP dan hasil penguraian JSON

```powershell
Copy-Item versi/02_parse.cpp src/main.cpp
pio run
```

Mulai Wokwi setelah build. Buka `include/cloud.h` untuk melihat struktur `CloudResult` dan `src/cloud.cpp` untuk mengikuti permintaan dari awal sampai JSON dibaca. Lanjutkan saat Serial menampilkan `http=200`, `read_ok=1`, dan `public_entry_id` positif. Angka itu berasal dari channel publik.

## 3. Amati task yang berjalan terpisah dari loop utama

```powershell
Copy-Item versi/03_task.cpp src/main.cpp
pio run
```

Mulai Wokwi setelah build. Amati selang keluaran `TASK pengingat` sekitar satu detik dan `MAIN loop` sekitar dua detik. Baca `xTaskCreatePinnedToCore()` untuk melihat pembuatan task dan `vTaskDelay()` untuk melihat kapan task memberi waktu kepada pekerjaan lain. Kode tahap ini dapat diuji tanpa Wi-Fi.

## 4. Jalankan HTTPS melalui antrean

```powershell
Copy-Item versi/04_worker.cpp src/main.cpp
pio run
```

Mulai Wokwi setelah build. Setelah `Worker siap`, amati `Baca publik masuk antrean`, keluaran hasil HTTPS, dan `Loop tetap berjalan`. Buka `src/cloud_worker.cpp`. Ikuti pekerjaan dari `antreCloud()` sampai hasil dibaca dengan `ambilHasilCloud()`. Antrean satu slot menyimpan pekerjaan terbaru saat ada pengiriman baru.

## 5. Gabungkan MQTT, DHT22, LED, dan HTTPS

```powershell
Copy-Item versi/99_lengkap.cpp src/main.cpp
pio run
```

Mulai Wokwi setelah build. Periksa `MQTT connected; command subscription aktif.` dan amati perubahan suhu DHT22. Cocokkan data pada topik `/sensor`, konfirmasi `/led/state`, dan hasil `/cloud/status` menggunakan `TOPIC_ROOT` yang sama. Lanjutkan dengan [dashboard dan channel kelompok](README.md#buka-dashboard-dan-uji-kendali).
