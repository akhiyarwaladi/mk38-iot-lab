# Pertemuan 9 — Wi-Fi, REST, dan Laravel

[Unduh modul PDF](modul.pdf).

Hubungkan ESP32 di Wokwi ke Wi-Fi, baca DHT22, lalu kirim suhu dan kelembapan ke API Laravel. Laravel menyimpan setiap pembacaan ke MySQL. Anda akan memeriksa data yang sama dari respons API, phpMyAdmin, dan dashboard.

## Jalur praktikum

| Urutan | Folder | Hasil yang diperiksa |
|---|---|---|
| 1 | `01_wifi` | Serial Monitor menampilkan alamat IP ESP32. |
| 2 | `02_sensor` | Pembacaan serial mengikuti angka pada penggeser DHT22. |
| 3 | `05_api_laravel` | Respons `201` berisi ID yang dapat dibaca kembali dari API dan tabel `sensors`. |
| Pengayaan | `03_cloud` | Mulai dari HTTPS GET tanpa akun, lalu kirim data ke channel ThingSpeak sendiri jika sudah tersedia. |
| Pengayaan | `04_server` | ESP32 melayani permintaan browser untuk membaca sensor dan mengendalikan LED. |

Mulai dari [panduan langkah demi langkah](TAHAPAN.md). Jalur Laravel dilanjutkan di [panduan API dan MySQL](05_api_laravel/README.md). Setelah POST dan GET lulus, gunakan [panduan dashboard](05_api_laravel/DASHBOARD_BERTAHAP.md) dan [pengayaan LED dan servo](05_api_laravel/AKTUATOR_BERTAHAP.md).

## Aplikasi yang dipakai

- **Visual Studio Code** untuk membuka folder praktikum dan menyunting berkas.
- **PlatformIO IDE** (`platformio.platformio-ide`) untuk mengompilasi program ESP32.
- **Wokwi for VS Code** (`Wokwi.wokwi-vscode`) untuk menjalankan hasil kompilasi. Tekan F1, pilih **Wokwi: Request a new License**, lalu ikuti aktivasi di browser. [Panduan Wokwi.](https://docs.wokwi.com/vscode/getting-started)
- **PHP, Composer, Python, dan MySQL** untuk Laravel. Jika phpMyAdmin tersedia, gunakan browser untuk membuat database dan melihat isinya. Perintah Artisan dan Python dijalankan di terminal VS Code. [Persiapan Laravel.](05_api_laravel/README.md#persiapan-sebelum-kelas)

Gunakan **File > Open Folder** untuk membuka folder yang langsung berisi `platformio.ini`. Untuk jalur Laravel, folder PlatformIO-nya adalah `05_api_laravel/esp32`. Tekan F1, pilih **PlatformIO: Build**, tunggu `SUCCESS`, lalu pilih **Wokwi: Start Simulator**. Baca keluaran di Serial Monitor pada panel Wokwi.

![Pilihan Wokwi: Start Simulator pada Command Palette VS Code](bukti/wokwi-start-simulator.jpg)

Setelah mengubah program, simpan berkas, hentikan simulasi, kompilasi lagi, lalu mulai simulasi kembali. Program aktif ada pada `src/main.cpp`. Pilih satu versi utuh dari folder `versi` bila sebuah langkah memintanya. Simpan perubahan Anda sebelum mengganti `src/main.cpp`. Simpan cuplikan latihan di luar `src` agar `setup()` dan `loop()` tidak terdefinisi ganda.

## Rangkaian

Berkas `diagram.json` sudah berisi rangkaian. Gunakan daftar ini untuk mencocokkan pin saat membaca kode:

| Komponen | Sambungan |
|---|---|
| DHT22 | VCC ke 3V3, GND ke GND, dan SDA/data ke GPIO 15. Pin NC dibiarkan kosong. |
| Resistor DHT22 | 10 kΩ dari SDA/data ke 3V3. Label SDA pada DHT22 merujuk ke pin data sensor. |
| LED | GPIO 23 ke resistor 220 Ω, lalu anoda LED. Katoda LED ke GND. |

## Pilih jalur simulasi

Gunakan Wokwi di VS Code untuk praktik yang mengakses Laravel di laptop atau membuka server ESP32 dari browser. `host.wokwi.internal` menunjuk ke laptop dari ESP32 simulasi saat koneksi host tersedia. `localhost:8180` dipakai browser untuk mengakses ESP32 pada pengayaan server. [Pengaturan jaringan Wokwi.](https://docs.wokwi.com/vscode/project-config#iot-gateway-esp32-wifi)

Untuk latihan Wi-Fi, DHT22, dan HTTPS publik, Wokwi web dapat dipakai sebagai alternatif. Buat proyek ESP32. Salin `src/main.cpp` ke `sketch.ino`, salin isi diagram ke tab `diagram.json`, sertakan header yang diimpor, lalu tambahkan pustaka `DHT sensor library for ESPx` di **Library Manager** jika proyek memakai DHT22. Gunakan konfigurasi tanpa API key saat proyek dibagikan.
