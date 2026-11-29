# Langkah praktikum pertemuan 9

Buka proyek dalam urutan **Wi-Fi → DHT22 → API Laravel**. Kerjakan pengayaan ThingSpeak dan server ESP32 setelah jalur utama selesai. Gunakan [cara kompilasi dan simulasi](README.md#aplikasi-yang-dipakai) setiap kali membuka proyek atau mengganti program.

## 1. Sambungkan ESP32 ke Wi-Fi

1. Buka folder `01_wifi` di VS Code. Baca `src/main.cpp`. `WiFi.begin()` memulai sambungan ke `Wokwi-GUEST`. Loop di `setup()` menunggu sampai ESP32 tersambung atau waktu tunggu habis.
2. Kompilasi dan jalankan simulasi. Di Serial Monitor Wokwi, cari baris `IP ESP32:` diikuti alamat IP.
3. Catat alamat yang terlihat. Jika program melaporkan gagal, periksa SSID di program dan jalur jaringan Wokwi, lalu ulangi.

## 2. Baca DHT22 secara berkala

1. Hentikan simulator pertama. Buka `02_sensor`, lalu baca deklarasi GPIO 15 dan pemanggilan `dht.setup()` pada `src/main.cpp`. Program ini memusatkan pengujian pada sensor.
2. Baca `loop()` dari atas ke bawah. Program meminta suhu dan kelembapan, memeriksa hasil baca, mencetak angka, lalu menunggu sekitar dua detik.
3. Kompilasi dan jalankan. Klik komponen **DHT22** pada diagram Wokwi untuk membuka penggeser. Atur suhu mendekati **32 °C** dan kelembapan mendekati **70%**. Tunggu sekitar dua detik, lalu cocokkan angka pada penggeser dengan baris `Suhu:` dan `Kelembapan:` di Wokwi Terminal. Ubah keduanya sekali lagi dan periksa baris baru.

![Penggeser Temperature dan Humidity setelah DHT22 dipilih pada simulasi](bukti/wokwi-penggeser-dht22.jpg)

## 3. Kirim data dari ESP32 ke Laravel

Buka [praktik Laravel](05_api_laravel/README.md) untuk perintah dan nama berkas pada setiap langkah. Jendela VS Code pertama membuka `05_api_laravel`. Di sana, terminal A menjalankan server dari `backend`. Terminal B menjalankan perintah persiapan dari `backend` dan skrip uji dari `05_api_laravel`. Jendela kedua membuka `05_api_laravel/esp32` untuk PlatformIO dan Wokwi.

| Tambahan kode | Uji sebelum lanjut |
|---|---|
| Route `GET /api/v1/health` | Python di laptop menerima HTTP 200 dan `status: ok` dari `127.0.0.1:8000`. |
| Route POST dan aturan validasi | Angka valid mendapat HTTP 200 dengan `tersimpan: false`. Ubah kelembapan menjadi 101 untuk melihat HTTP 422, lalu kembalikan nilai semula. |
| Database, migration, model, dan controller | Aktifkan route MySQL. Python mendapat HTTP 201 dan ID, lalu GET mengembalikan ID yang sama. Cocokkan dengan tabel `sensors` di phpMyAdmin. |
| Firmware `01_health.cpp` | Serial Monitor menunjukkan ESP32 dapat membaca endpoint health melalui `host.wokwi.internal:8000`. |
| Firmware `02_kirim_contoh.cpp` | Angka tetap terkirim dan mendapat HTTP 201. Catat ID. |
| Firmware `03_sensor.cpp` | Ubah DHT22. Pastikan kiriman berikutnya mendapat ID baru dan nilai di database mengikuti simulator. |
| Dashboard | Buka `/latihan/tabel`, lalu `/latihan/nilai`, lalu `/dashboard`. Cocokkan perangkat serta pembacaan terbaru sebelum menguji tombol LED. |

![Dashboard Laravel dengan pembacaan terakhir 35,0 °C dan 75,0 persen](05_api_laravel/bukti/dashboard_light.png)

## Pengayaan A. Kirim data ke ThingSpeak

Buka `03_cloud` di VS Code. Dari terminal PowerShell pada folder itu, pilih satu versi berikut pada setiap langkah. Setelah penyalinan, kompilasi dan mulai ulang simulator.

1. **Periksa HTTPS.** Jalankan `Copy-Item versi/01_https.cpp src/main.cpp`. Tunggu sinkronisasi waktu dan satu permintaan. Cari `HTTPS GET status=200` dan isi respons channel publik. Langkah ini dapat dikerjakan tanpa akun.
2. **Susun JSON.** Jalankan `Copy-Item versi/02_payload.cpp src/main.cpp`. Ubah penggeser DHT22 dan periksa nilai `field1` (suhu) serta `field2` (kelembapan) pada JSON di Serial Monitor. Langkah ini belum mengirim data.
3. **Siapkan channel.** Masuk dengan akun MathWorks, pilih **Channels > My Channels > New Channel**, aktifkan **Field 1** (`Suhu`) dan **Field 2** (`Kelembapan`), lalu simpan. Dari tab **API Keys**, ambil **Write API Key** untuk channel ini. Salin `include/secrets.example.h` menjadi `include/secrets.h` di folder proyek dan isi `THINGSPEAK_WRITE_KEY` di salinan lokal. Simpan API key di komputer sendiri. Jika belum mempunyai channel, simpan bukti dua tahap pertama.
4. **Kirim POST.** Jalankan `Copy-Item versi/99_lengkap.cpp src/main.cpp`. Program memberi jeda minimal sekitar 20 detik antarkiriman. Tunggu sampai Serial Monitor menunjukkan HTTP 200 **dan** entry ID lebih dari nol. Setelah itu, buka **Private View** pada channel yang sama dan periksa perubahan grafik setelah nilai DHT22 diubah. Respons berisi `0` berarti catatan belum ditulis. Periksa key dan interval kirim.

## Pengayaan B. Buka server HTTP pada ESP32

Buka folder `04_server` di VS Code. Saat simulator berjalan, browser laptop membuka [http://localhost:8180](http://localhost:8180). `wokwi.toml` meneruskan port 8180 laptop ke port 80 ESP32.

1. **Tambahkan halaman teks.** Salin `versi/01_teks.cpp` ke `src/main.cpp`, kompilasi, lalu mulai simulasi. Buka halaman utama. Respons teks membuktikan bahwa permintaan browser sampai ke ESP32.
2. **Tambahkan data sensor.** Gunakan `versi/02_sensor.cpp` dengan cara yang sama. Buka [http://localhost:8180/sensor](http://localhost:8180/sensor). Tunggu pembacaan pertama bila muncul HTTP 503. Ubah DHT22 dan muat ulang halaman untuk melihat JSON baru.
3. **Tambahkan kendali LED.** Gunakan `versi/99_lengkap.cpp`. Buka halaman utama, lalu pilih tombol untuk menyalakan atau mematikan LED. Setiap tombol mengirim `POST /led`; server membalas 303 dan browser membuka kembali halaman utama. Periksa LED virtual.

![Halaman Kendali LED ESP32 dengan tombol Nyalakan LED dan Matikan LED](bukti/browser-kendali-led.jpg)

4. Ulangi dari terminal VS Code pada folder `04_server` dengan `python uji_http.py`. Buka `uji_http.py` dan ubah `NILAI_LED` dari `"on"` ke `"off"`, lalu ke `"salah"`. Jalankan skrip tiap kali setelah menyimpan. Masukan `"salah"` menghasilkan HTTP 400 dan LED tetap pada keadaan sebelumnya. Pulihkan nilai `"off"`.
