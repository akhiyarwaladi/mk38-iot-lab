# Praktik gateway MQTT secara bertahap

## Siapkan dua broker lokal

Pasang Python 3.11 atau 3.12 dan [Eclipse Mosquitto untuk Windows](https://mosquitto.org/download/). Buka folder `pertemuan14` yang berisi `gateway.py` di Visual Studio Code. Pilih **Terminal > New Terminal** dan buka PowerShell 7 (`pwsh`) agar opsi `-MaskInput` tersedia. Jalankan `python --version` untuk memeriksa pemasangan. Semua perintah dijalankan dari folder ini.

Jalankan perintah berikut di terminal A. Jika `mosquitto.exe` terpasang di folder berbeda, sesuaikan jalurnya pada perintah untuk terminal A dan B.

```powershell
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
$env:LOCAL_MQTT_PASSWORD = Read-Host 'Kata sandi lab' -MaskInput
.\.venv\Scripts\python.exe siapkan_lab.py
.\.venv\Scripts\python.exe siapkan_lab.py --out runtime-tujuan --port 28883
Copy-Item config.uji-lokal.example.json config.uji-lokal.json
& 'C:\Program Files\mosquitto\mosquitto.exe' -c runtime/mosquitto.conf -v
```

Saat `Read-Host` meminta kata sandi, buat kata sandi khusus untuk latihan. Kedua panggilan `siapkan_lab.py` menggunakan kata sandi dari terminal A. Biarkan broker lokal berjalan di terminal A. Buka terminal B untuk menyalakan broker tujuan.

```powershell
& 'C:\Program Files\mosquitto\mosquitto.exe' -c runtime-tujuan/mosquitto.conf -v
```

Broker lokal menggunakan port `18883` dan sertifikat CA `runtime/ca.crt`. Broker tujuan menggunakan port `28883` dan `runtime-tujuan/ca.crt`. Di terminal C, D, dan E, jalankan perintah berikut sekali per terminal dan masukkan kata sandi yang dibuat di terminal A.

```powershell
$env:LOCAL_MQTT_PASSWORD = Read-Host 'Kata sandi lab' -MaskInput
```

| Terminal | Proses |
| --- | --- |
| A | Broker MQTT lokal |
| B | Broker MQTT tujuan |
| C | Penerima tahap 1, kemudian gateway lengkap |
| D | Pengirim data, latihan SQLite, dan pemeriksaan antrean |
| E | Penerima di broker tujuan |

## 1. Terima satu pesan MQTT

Di terminal C, jalankan penerima. Tunggu `CONNACK=Success` sebelum mengirim data.

```powershell
.\.venv\Scripts\python.exe tahapan/01_terima.py --config config.uji-lokal.json
```

Di terminal D, kirim telemetri contoh.

```powershell
.\.venv\Scripts\python.exe kirim_sensor.py --config config.uji-lokal.json --suhu 28 --kelembapan 65
```

Terminal C menampilkan topik telemetri dan JSON dengan suhu `28` serta kelembapan `65`. Buka `tahapan/koneksi.py` untuk melihat cara program membaca konfigurasi dan memuat CA. Di `tahapan/01_terima.py`, temukan fungsi yang berlangganan topik ketika koneksi berhasil dan fungsi yang mencetak pesan masuk. Setelah menemukan keduanya, hentikan penerima dengan `Ctrl+C` di terminal C.

## 2. Periksa isi pesan dan simpan ke SQLite

Di terminal D, jalankan tahap 2 dan lihat antreannya.

```powershell
.\.venv\Scripts\python.exe tahapan/02_simpan.py --config config.uji-lokal.json
.\.venv\Scripts\python.exe lihat_data.py --db runtime/tahapan.sqlite
```

Tahap 2 membaca `tahapan/sampel.json`. Catat `event_id` dan pastikan jumlah data `pending` bertambah satu. Untuk menguji validasi, salin sampel ke `tahapan/sampel-salah.json`, ubah nilai `suhu` menjadi `"panas"`, lalu jalankan perintah berikut. Jumlah baris harus tetap sama.

```powershell
.\.venv\Scripts\python.exe tahapan/02_simpan.py --config config.uji-lokal.json --input tahapan/sampel-salah.json
.\.venv\Scripts\python.exe lihat_data.py --db runtime/tahapan.sqlite
```

Telusuri bagian validasi dan `INSERT` di `tahapan/02_simpan.py`. Setiap pesan yang lolos mendapat `event_id`. ID ini dipakai lagi pada tahap berikutnya.

## 3. Teruskan pesan dan periksa `event_id`

Di terminal E, jalankan penerima pada broker tujuan. Tunggu `CONNACK=Success`.

```powershell
.\.venv\Scripts\python.exe tahapan/01_terima.py --config config.uji-lokal.json --role cloud
```

Di terminal D, kirim data dalam antrean dan periksa basis data.

```powershell
.\.venv\Scripts\python.exe tahapan/03_kirim.py --config config.uji-lokal.json
.\.venv\Scripts\python.exe lihat_data.py --db runtime/tahapan.sqlite
```

Bandingkan `event_id` dari tahap 2 dengan ID yang muncul pada `Cloud PUBACK` di terminal D dan pada pesan di terminal E. Setelah mendapat `PUBACK`, program menandai baris sebagai `sent`. Penerima di terminal E membantu memastikan bahwa pesan yang sama sampai pada pelanggan MQTT. Jalankan `03_kirim.py` sekali lagi untuk memeriksa bahwa antrean kosong.

## 4. Satukan alur, putuskan koneksi, lalu pulihkan

Di terminal C, jalankan gateway. Tunggu pesan `CONNACK=Success` untuk kedua broker. Biarkan penerima tujuan berjalan di terminal E.

```powershell
.\.venv\Scripts\python.exe gateway.py --config config.uji-lokal.json
```

Kirim satu sampel dari terminal D seperti di tahap 1. Catat ID yang terlihat di terminal E. Gateway lengkap memakai basis data `runtime/gateway-uji.sqlite`. Tahap 2 dan 3 sebelumnya memakai `runtime/tahapan.sqlite`.

1. Hentikan broker tujuan di terminal B dengan `Ctrl+C`. Broker lokal di terminal A tetap berjalan.
2. Di terminal D, kirim dua sampel lagi. Periksa antrean dengan `lihat_data.py` memakai perintah di bawah. Catat kedua `event_id` dengan status `pending`.
3. Hentikan gateway di terminal C dengan `Ctrl+C`, kemudian jalankan kembali perintah `gateway.py`. Periksa lagi antreannya. Kedua ID harus masih tercatat sebagai `pending` selama broker tujuan berhenti.
4. Jalankan kembali broker di terminal B dengan perintah semula. Tunggu terminal C dan E tersambung kembali. Cocokkan dua ID yang diterima di terminal E, lalu periksa bahwa jumlah `pending` kembali nol. Jika pelanggan baru tersambung setelah gateway mulai mengirim, cocokkan ID dari `Cloud PUBACK` di C dan catatan basis data. Ulangi pengujian dengan penerima siap sebelum mengirim bila perlu bukti dari pelanggan.

```powershell
.\.venv\Scripts\python.exe kirim_sensor.py --config config.uji-lokal.json --suhu 29 --kelembapan 66
.\.venv\Scripts\python.exe kirim_sensor.py --config config.uji-lokal.json --suhu 30 --kelembapan 67
.\.venv\Scripts\python.exe lihat_data.py --db runtime/gateway-uji.sqlite
```

![Dua event_id tetap menunggu setelah gateway dijalankan ulang, lalu mendapat PUBACK dan antrean kembali kosong](screenshots/antrean-pulih.png)

Keluaran uji broker TLS lokal. Kedua ID muncul lagi pada log `Cloud PUBACK` setelah broker tujuan dijalankan kembali.

![Log uji ESP32 di Wokwi menampilkan dua koneksi MQTT dan PUBACK](screenshots/log-gateway.jpg)

Contoh log gateway dari uji ESP32 di Wokwi. Pada latihan lokal, periksa ID pesan dan jumlah `pending` dengan perintah di atas. MQTT QoS 1 dapat mengirim ulang pesan. Gunakan `event_id` yang sama untuk mengenali duplikat.

Di `gateway.py`, ikuti urutan `make_client`, `process`, `flush_one`, lalu `run`. Hubungkan setiap fungsi dengan tahap yang sudah dicoba. Jika pengujian lokal selesai, gunakan bagian Wokwi atau Raspberry Pi di PDF untuk mengganti pengirim contoh dengan ESP32, atau memindahkan gateway ke Raspberry Pi.
