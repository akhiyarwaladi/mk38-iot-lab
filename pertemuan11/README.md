# Pertemuan 11 · ThingSpeak dan Node-RED

[Unduh modul PDF](modul.pdf).

Kirim pembacaan DHT22 dari ESP32 ke Node-RED melalui MQTT, lalu simpan data ke ThingSpeak melalui HTTPS. Uji juga perintah LED dan konfirmasi dari ESP32.

## Siapkan jendela dan folder

| Tempat | Folder atau alamat | Pemakaian |
|---|---|---|
| VS Code · File > Open Folder | `esp32_cloud` | Pilih versi firmware, jalankan PlatformIO, lalu buka Wokwi. |
| PowerShell 7 | `node_red` | Jalankan Node-RED. Biarkan terminal ini terbuka. |
| Dua terminal tambahan | `node_red` | Pantau topik MQTT di terminal pertama dan kirim perintah uji dari terminal kedua. |
| Browser laptop | `http://localhost:1880/dashboard/ruangan` | Buka dashboard Node-RED yang berjalan di laptop. |

Pasang VS Code, ekstensi PlatformIO IDE dan Wokwi Simulator, serta Node.js 22 atau versi LTS yang lebih baru. Ekstrak paket sebelum membuka folder. Jika Node-RED pertemuan 10 masih berjalan di port 1880, hentikan dari terminalnya dengan Ctrl+C. [Aktivasi Wokwi untuk VS Code](https://docs.wokwi.com/vscode/getting-started)

## Jalankan firmware dan samakan topik

1. Di `esp32_cloud/include/config.h`, ganti bagian `ganti-nim-anda` pada `TOPIC_ROOT` dengan identitas kelompok, misalnya `unja/mk38/p11/kelompok-01`. Pakai huruf, angka, tanda hubung, atau garis bawah pada setiap segmen.
2. Di `node_red/config.json`, isi `topicRoot` dengan nilai yang sama. Kedua proyek contoh memakai `broker.hivemq.com:1883`. Gunakan data praktikum karena broker ini publik.
3. Biarkan `MODE_BACA_PUBLIK = true` untuk uji tanpa akun. Ikuti [lima tahap firmware](TAHAPAN.md) sampai versi lengkap menampilkan data sensor, hasil HTTPS, dan status LED.

## Buka dashboard dan uji kendali

Jalankan perintah berikut dari PowerShell di folder `node_red`. Di Linux atau macOS, gunakan `npm` sebagai pengganti `npm.cmd`.

```powershell
node --version
npm.cmd ci
npm.cmd start
```

| Alamat di browser laptop | Yang diperiksa |
|---|---|
| `http://localhost:1880/` | Editor flow Node-RED. |
| `http://localhost:1880/dashboard/ruangan` | Angka suhu dan kelembapan, grafik sesi, tombol LED, dan hasil REST. |
| `http://localhost:1880/api/riwayat` | Hingga 20 pengamatan terakhir dari SQLite. |

Klik DHT22 di Wokwi dan ubah suhu. Tunggu satu siklus pengiriman sekitar lima detik waktu simulasi. Cocokkan angka pada dashboard dan riwayat. Pada mode baca publik, kartu **Hasil REST** memberi tahu bahwa pembacaan channel publik berhasil.

![Dashboard Node-RED menampilkan suhu, kelembapan, dan status baca publik](bukti/02-dashboard-baca-publik.png)

Klik **Nyalakan LED** dan **Matikan LED**. Setiap kali menekan tombol, cocokkan lampu di Wokwi dengan **Konfirmasi LED** di dashboard. Terminal kedua di `node_red` dapat memantau topik dengan `node mqtt_cli.js watch`. Dari terminal ketiga, jalankan `node mqtt_cli.js send salah` untuk menguji penolakan. Serial Monitor harus menampilkan `Perintah ditolak: gunakan on atau off.` dan LED tetap pada keadaan sebelumnya.

Node-RED menyimpan data di `node_red/data/sensor.sqlite`. Ekspor perubahan flow dari editor sebelum menghentikan layanan. Perintah `npm.cmd start` membangun kembali `flow.runtime.json` dari template dan konfigurasi.

## Simpan ke channel ThingSpeak milik kelompok

1. Masuk ke ThingSpeak. Pilih **Channels > My Channels > New Channel**. Aktifkan **Field 1** untuk Suhu, **Field 2** untuk Kelembapan, dan **Field 3** untuk LED. Klik **Save Channel**.
2. Buka tab **API Keys** di channel yang baru dibuat dan salin **Write API Key**. Dari terminal PowerShell di `esp32_cloud`, jalankan `Copy-Item include/secrets.example.h include/secrets.h` jika `secrets.h` belum ada. Buka `include/secrets.h` dan isi `THINGSPEAK_WRITE_KEY` dengan key tersebut. Simpan berkas secara lokal.
3. Ubah `MODE_BACA_PUBLIK = false` di `include/config.h`. Hentikan simulator, jalankan `pio run`, lalu pilih **Wokwi: Start Simulator** setelah muncul `SUCCESS`.
4. Tunggu keluaran `MODE=THINGSPEAK` dan entry ID positif dari pengiriman. Di halaman channel, periksa waktu sampel baru dan nilai Field 1–3. Cocokkan dengan firmware dan **Hasil REST** pada dashboard. Ulangi satu perubahan sensor agar penyimpanan mudah terlihat. [Pengelolaan data dan API key ThingSpeak](https://www.mathworks.com/help/thingspeak/channel-control.html)

![Dashboard Node-RED mencatat entry ID dari uji penulisan ThingSpeak](bukti/03-dashboard-tulis-thingspeak.jpg)

**Bukti Tugas 3.** Simpan pembacaan sensor, konfirmasi LED, dan sampel pada channel kelompok. Mode baca publik hanya membuktikan GET dari channel 9. Gunakan [laporan Tugas 3](laporan_tugas3.md) dan [proposal proyek](proposal_proyek.md).

Setelah pengujian, hentikan ESP32, jalankan `node mqtt_cli.js clear` untuk topik kelompok sendiri, lalu hentikan pemantau dan Node-RED dengan Ctrl+C.
