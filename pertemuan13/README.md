# Pertemuan 13 · MQTT melalui TLS

[Unduh modul PDF](modul.pdf).

Kirim pesan, telemetri, dan perintah LED melalui MQTTS pada broker publik. Sesudah itu, jalankan broker Mosquitto lokal untuk menguji CA, password, dan izin topik secara terpisah.

## Tempat menjalankan latihan

| Tempat | Folder | Tujuan |
|---|---|---|
| VS Code · File > Open Folder | `esp32_tls` | Build firmware dan lihat hasil di Wokwi. |
| PowerShell 7 · terminal laptop | `pertemuan13` | Jalankan skrip Python dan broker lokal. |
| VS Code · jendela baru | `kendali_lokal` | Uji ambang 30/28 °C tanpa koneksi jaringan. |

Siapkan PlatformIO IDE, ekstensi Wokwi Simulator, Python 3, dan Mosquitto. Gunakan satu identitas unik pada `TOPIC_ROOT` selama latihan. Broker publik menerima koneksi contoh tanpa akun, sehingga gunakan data dan perintah praktikum pada topik kelompok. Setelah tahap firmware pada [panduan tahapan](TAHAPAN.md), kembali ke langkah berikut.

## 1. Periksa TLS dari laptop

Buka PowerShell di folder `pertemuan13` yang berisi `requirements.txt`, lalu jalankan berikut.

```powershell
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe uji_tls.py
```

Skrip menghubungkan laptop ke `broker.hivemq.com:8883` dan mengirim satu pesan ke topik uji dengan akhiran acak. Cari `"connack": "Success"` dan `"roundtrip": true` dalam keluaran. Pada tahap ini, hasil tersebut hanya berasal dari client laptop.

## 2. Buat broker TLS lokal

Tutup aplikasi yang memakai port 18883 atau selesaikan latihan itu dahulu. Dari PowerShell 7 di folder yang sama, jalankan berikut. Masukkan password baru untuk lab saat diminta.

```powershell
$env:LOCAL_MQTT_PASSWORD = Read-Host -MaskInput 'Password lab'
.\.venv\Scripts\python.exe siapkan_lab.py
& 'C:\Program Files\mosquitto\mosquitto.exe' -c '.\runtime\mosquitto.conf'
```

Sesuaikan path executable dengan lokasi instalasi. Biarkan broker berjalan. Perintah pertama membuat variabel lingkungan pada terminal itu. Skrip menyiapkan sertifikat untuk `localhost` dan `127.0.0.1`, akun `perangkat`, serta izin topik `unja/mk38/p14/#`. Simpan folder `runtime` secara lokal karena memuat private key server dan berkas hash password.

## 3. Periksa password, CA, dan izin

Di PowerShell kedua, buka folder `pertemuan13`. Masukkan password lab yang sama lalu jalankan tiga uji berikut.

```powershell
$env:LOCAL_MQTT_PASSWORD = Read-Host -MaskInput 'Password lab'
.\.venv\Scripts\python.exe uji_lokal.py
```

| Nama kasus | Yang perlu dicatat |
|---|---|
| `valid` | Broker menerima koneksi dan `roundtrip` bernilai `true`. |
| `wrong_ca` | Pemeriksaan sertifikat gagal sebelum broker memberi CONNACK. |
| `wrong_password` | Broker menolak login MQTT dan `roundtrip` bernilai `false`. |

![Tangkapan layar rekaman uji lokal dengan hasil TLS dan penolakan akses pada VS Code](bukti/02-uji-tls-lokal.jpg)

Untuk menguji hak topik, gunakan password dan CA lokal yang sama saat menjalankan dua perintah berikut. Perintah pertama memakai topik yang diizinkan. Perintah kedua memakai topik di luar izin. Bandingkan nilai `roundtrip`. Akhiran acak ditambahkan oleh skrip.

```powershell
.\.venv\Scripts\python.exe uji_tls.py --host localhost --port 18883 --ca runtime/ca.crt --username perangkat --password-env LOCAL_MQTT_PASSWORD --topic-root unja/mk38/p14/uji
.\.venv\Scripts\python.exe uji_tls.py --host localhost --port 18883 --ca runtime/ca.crt --username perangkat --password-env LOCAL_MQTT_PASSWORD --topic-root unja/mk38/di-luar-izin
```

Setelah menyimpan hasil, hentikan Mosquitto dari terminal broker dengan Ctrl+C. Lanjutkan uji [kendali lokal](kendali_lokal/README.md) dan isi [laporan kemajuan 2](templates/progress_report_2.md).
