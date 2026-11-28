# Langkah praktikum pertemuan 10

Siapkan [broker, topik kelompok, dan paket Node-RED](README.md#siapkan-proyek). Jalankan satu proyek ESP32 dan satu tahap Node-RED pada satu waktu.

## 1. Kirim teks dari ESP32

1. Pada terminal **Pemantau** di folder `node_red`, jalankan `node mqtt_cli.js watch`. Tunggu hingga terminal menampilkan `Memantau` dengan topik kelompok Anda.
2. Buka `01_publish` di jendela VS Code lain. Di `src/main.cpp`, telusuri urutan sambungan ke Wi-Fi, sambungan ke broker, lalu `publish()` di `loop()`.
3. Kompilasi dan jalankan Wokwi. Terminal Pemantau akan menampilkan topik berakhiran `/pesan` dengan payload `Halo dari ESP32` sekitar setiap lima detik. Biarkan terminal ini berjalan untuk langkah berikutnya.

## 2. Kirim angka sensor dalam JSON

1. Hentikan simulator. Buka `02_sensor`, lalu bandingkan `loop()` dengan tahap 1. Perhatikan pembacaan DHT22, pemeriksaan hasil baca, dan penyusunan JSON sebelum `publish()`.
2. Kompilasi dan jalankan Wokwi. Klik DHT22 dan atur suhu dan kelembapan. Pada terminal Pemantau, cari topik berakhiran `/sensor` dan cocokkan dua nilainya.
3. Ubah penggeser sekali lagi. Lanjutkan setelah pesan baru mengikuti angka pada simulator. Pemantau mencetak payload sebagai teks di dalam log JSON, sehingga tanda kutip di dalam payload dapat tampil sebagai `\"`.

## 3. Kirim perintah dan baca keadaan LED

1. Hentikan simulator tahap 2. Buka `03_kendali` dan baca fungsi penerima pesan pada `src/main.cpp`. Cari langganan `/led/set`, titik pemanggilan `digitalWrite()`, lalu pengiriman `/led/state`.
2. Kompilasi dan jalankan Wokwi. Buka terminal **Pengirim** di folder `node_red` dan jalankan setiap baris terpisah setelah hasil sebelumnya diperiksa:

   ```powershell
   node mqtt_cli.js send on
   node mqtt_cli.js send off
   node mqtt_cli.js send salah
   ```

3. Untuk `on` dan `off`, cocokkan LED virtual, serial `LED=on PIN=1` atau `LED=off PIN=0`, dan balasan di `/led/state`. Setelah `salah`, Serial Monitor menampilkan penolakan dan LED tetap mati. MQTT mengirim perintah dengan QoS 1 dan tanpa retain. ESP32 mengirim keadaan LED dengan retain agar Node-RED bisa membaca keadaan terakhir saat baru terhubung.

## 4. Tambahkan Node-RED secara bertahap

Gunakan terminal **Node-RED** tersendiri di folder `node_red`. Buka [editor Node-RED](http://localhost:1880/) di browser laptop. Di akhir setiap tahap, jika Anda mengubah flow melalui editor, simpan salinan lewat **Menu > Export**, lalu tekan **Ctrl+C** pada terminal Node-RED. Peluncur menyusun ulang flow latihan setiap kali dijalankan.

### 4.1 Tampilkan payload MQTT

1. Hentikan `03_kendali`. Jalankan kembali `02_sensor` agar payload berasal dari latihan sensor.
2. Di terminal Node-RED, jalankan `node tahapan/jalankan.js 1`. Buka tab **Latihan tahap 1** di editor. Klik dua kali node MQTT in, lalu periksa bahwa **Topic** berakhiran `/sensor` dan awalan sesuai kelompok. Klik **Cancel** setelah selesai melihat.
3. Buka panel **Debug** melalui ikon serangga di sisi kanan. Ubah penggeser DHT22 dan periksa apakah teks JSON baru terlihat di panel itu.

![Flow Latihan tahap 1 dengan node MQTT in terhubung ke Debug dan pesan sensor di panel kanan](bukti/nodered-tahap-1-debug.jpg)

### 4.2 Ubah JSON menjadi objek dan tolak data salah

1. Ganti proses dengan `node tahapan/jalankan.js 2`. Muat ulang editor lalu buka **Latihan tahap 2**. Node **JSON** mengubah teks menjadi objek dan node **Validasi nilai** memanggil aturan pada `tahapan/validasi_awal.js`. Perluas `msg.payload` di panel Debug dan periksa tipe suhu serta kelembapan.
2. Hentikan simulator sementara. Di **MQTT Explorer** atau klien MQTT lain, hubungkan ke broker yang sama, lalu terbitkan satu pesan ke topik `/sensor` lengkap milik kelompok dengan retain mati. Coba `{"suhu":30,"kelembapan":70}`, lalu `{"suhu":"30","kelembapan":70}`, lalu `{"suhu":30,"kelembapan":101}`.
3. Pesan pertama muncul sebagai objek di panel Debug. Dua pesan berikutnya ditolak. Periksa peringatan validasi di panel itu. Jalankan kembali simulator setelah uji.

### 4.3 Simpan baris ke SQLite

1. Jalankan `node tahapan/jalankan.js 3`. Buka **Latihan tahap 3**. Ikuti jalur Inject → **CREATE TABLE** → SQLite → **Tabel siap**. Indikator `dbSiap` dipakai oleh validator sebelum sebuah pembacaan boleh dicatat.
2. Ikuti jalur keluaran data valid menuju **Parameter INSERT** dan node SQLite. Untuk melihat jumlah baris, sambungkan keluaran **Ambil jumlah** ke **Data yang diterima**, lalu klik **Deploy**. Tunggu hasil awal sebelum mengirim sampel atau menjalankan simulator kembali.
3. Ubah DHT22 dan periksa bahwa jumlah baris bertambah setelah pesan baru. Berkas `data/sensor.sqlite` menyimpan tabel `pengamatan` yang juga dibaca pada tahap berikutnya.

### 4.4 Tampilkan dashboard dan konfirmasi LED

1. Hentikan simulator sensor dan jalankan `03_kendali` lagi. Jalankan `node tahapan/jalankan.js 4` di terminal Node-RED. `npm.cmd start` juga menjalankan flow lengkap.
2. Buka [dashboard ruangan](http://localhost:1880/dashboard/ruangan). Ubah DHT22 dan tunggu grafik atau angka diperbarui. Pilih **Nyalakan LED**, periksa LED di Wokwi dan widget **Konfirmasi LED**, lalu ulangi dengan **Matikan LED**. Balasan perangkat pada `/led/state` yang memperbarui widget konfirmasi.
3. Di terminal Pengirim pada `node_red`, jalankan `python baca_riwayat.py` untuk membaca [riwayat JSON](http://localhost:1880/api/riwayat). Simpan satu ID dan waktu catatannya. Hentikan simulator agar riwayat tidak berubah selama uji, mulai ulang Node-RED di tahap 4, lalu jalankan skrip yang sama. Cocokkan ID dan waktu.

![Dashboard Pemantauan ruangan dengan widget suhu dan kelembapan serta Konfirmasi LED bernilai on](bukti/nodered-dashboard-led-on.jpg)

Setelah praktikum, hentikan simulator dan Node-RED, lalu jalankan `node mqtt_cli.js clear` dari folder `node_red`. Perintah itu menghapus keadaan LED terakhir yang disimpan broker untuk topik kelompok. Hentikan Pemantau dengan **Ctrl+C**.

Jika port 1880 dipakai layanan lain, jalankan `$env:MK38_HTTP_PORT = "1881"` di terminal Node-RED sebelum memulai tahap. Gunakan port 1881 pada alamat editor, dashboard, serta perintah `python baca_riwayat.py http://localhost:1881/api/riwayat`. Port broker tetap 1883.
