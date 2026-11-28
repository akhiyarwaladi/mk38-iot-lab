# Tahapan firmware MQTTS pertemuan 13

Buka folder `esp32_tls` di VS Code. Jika belum ada `include/secrets.h`, buka PowerShell di folder itu lalu jalankan `Copy-Item include/secrets.example.h include/secrets.h`. Ubah `TOPIC_ROOT` menjadi identitas kelompok, misalnya `unja/mk38/p13/kelompok-01`. Untuk latihan publik, gunakan host `broker.hivemq.com`, port `8883`, dan username serta password kosong.

Buka client seperti MQTT Explorer. Isi host dan port yang sama, aktifkan TLS serta pemeriksaan sertifikat, lalu gunakan CA `amazon-root-ca1.pem` dari folder `pertemuan13` jika client meminta berkas CA. Pilih topik lengkap dari kelompok, misalnya `unja/mk38/p13/kelompok-01/pesan`.

Hentikan Wokwi setiap kali pindah tahap. Simpan perubahan sendiri di luar folder `src` sebelum menyalin versi lain.

## 1. Kirim teks melalui TLS

```powershell
Copy-Item versi/01_teks.cpp src/main.cpp
pio run
```

Jalankan dari terminal PlatformIO di `esp32_tls`. Jika `pio` tidak muncul, pilih F1 lalu **PlatformIO: Build**. Setelah `SUCCESS`, tekan F1 dan pilih **Wokwi: Start Simulator**. Lihat keluaran di **Wokwi Terminal**. Pada client MQTT, berlangganan `<TOPIC_ROOT>/pesan` dan pastikan pesan **Halo melalui TLS** diterima.

Telusuri `WiFiClientSecure`, `configTime()`, dan `setCACert()`. Firmware menunggu Wi-Fi dan waktu NTP sebelum memulai koneksi TLS.

## 2. Ganti teks dengan pembacaan DHT22

```powershell
Copy-Item versi/02_sensor.cpp src/main.cpp
pio run
```

Setelah build, mulai Wokwi lagi. Berlangganan `<TOPIC_ROOT>/sensor`. Klik DHT22 di Wokwi, ubah suhu atau kelembapan, dan cek angka baru di JSON. Pada tahap ini, `led` masih bernilai tetap `false`. Baca fungsi pengisi JSON untuk mengetahui asal setiap nilai.

## 3. Tambahkan kendali LED dan konfirmasi

```powershell
Copy-Item versi/99_lengkap.cpp src/main.cpp
pio run
```

Setelah build, mulai Wokwi lagi. Tunggu `MQTTS connected; command subscription aktif.` Berlangganan `<TOPIC_ROOT>/led/state`. Kirim tiga payload teks berikut secara berurutan pada `<TOPIC_ROOT>/led/set` dengan opsi **Retain** dimatikan.

| Payload | Hasil di Wokwi | Hasil yang dilihat di client |
|---|---|---|
| `on` | LED menyala dan Serial menampilkan `LED=on PIN=1`. | `/led/state` berisi `on`. |
| `off` | LED padam dan Serial menampilkan `LED=off PIN=0`. | `/led/state` berisi `off`. |
| `toggle` | Serial menampilkan `Perintah ditolak: gunakan on atau off.` dan LED tetap padam. | Tidak ada perubahan status. |

![Wokwi di browser saat versi lengkap menampilkan pembacaan DHT22 dan keluaran JSON melalui MQTTS](bukti/01-wokwi-mqtt-tls.png)

Buka `onMessage()` untuk melihat pemeriksaan topik dan isi pesan. Telusuri `pendingState` sampai firmware mengirim konfirmasi pada putaran loop berikutnya. Setelah tahap ini berhasil, lanjutkan [uji CA, password, dan izin topik](README.md#1-periksa-tls-dari-laptop).
