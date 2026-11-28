# Smart Parking dari sensor hingga QRIS

Kita mulai dari satu petak parkir di Wokwi. Coba sensor, tombol, servo, dan OLED satu per satu, lalu pakai semuanya dalam satu siklus parkir. Setelah palang bekerja, sambungkan ESP32 ke Laravel dan coba buka palang dengan pembayaran di Midtrans Sandbox.

Kalau memakai `praktikum-smart-parking.zip`, ekstrak dulu. Buka folder `praktik` untuk menemukan tiga proyek yang dipakai bergantian. Rangkaian ESP32 diadaptasi dari Bab 7 buku *Hands-on ESP32 with Arduino IDE* karya Asim Zulfiqar.

| Bagian | Yang harus berhasil sebelum lanjut |
|---|---|
| [A. Prototipe di Wokwi](#a-prototipe-parkir-di-wokwi) | Sesi demo tersimpan sebagai `closed` di SQLite. |
| [B. API Laravel](#b-pindahkan-api-ke-laravel) | Laravel menyimpan dan membaca sesi `pending` dari MySQL atau MariaDB. |
| [C. Palang dengan QRIS Sandbox](#c-hubungkan-pembayaran-ke-palang) | ESP32 membuka palang setelah Laravel memverifikasi pembayaran, lalu sesi tersimpan sebagai `closed`. |

Mulai dengan VS Code, PlatformIO IDE, Wokwi Simulator, dan Python. Saat masuk ke Laravel, siapkan PHP, Composer, XAMPP dengan phpMyAdmin, serta akun Midtrans Sandbox. Tarif latihan Rp1.000. Bayar melalui simulator Midtrans.

Gunakan **Kode online > Copy raw file** di GitHub untuk menyalin cuplikan. Unduhan ZIP sudah memuat berkas utuh, termasuk lima versi firmware yang bisa dipilih bergantian.

## A. Prototipe parkir di Wokwi

### 1. Buka proyek di VS Code

Di VS Code, pilih **File > Open Folder** dan buka **praktik/esp32-demo**. Pastikan Explorer menampilkan `platformio.ini`, `diagram.json`, dan `wokwi.toml`.

| Berkas/folder | Tugas |
|---|---|
| `platformio.ini` | Board, Arduino framework, platform, dan versi pustaka |
| `src/main.cpp` | Satu program aktif yang dikompilasi PlatformIO |
| [Lima berkas dalam folder versi](https://github.com/akhiyarwaladi/mk38-iot-lab/tree/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/versi) | Lima program utuh yang dipakai bergantian |
| `diagram.json` | Komponen dan sambungan simulator |
| `server/server_demo.py` | API serta halaman pembayaran simulasi pada laptop |

PlatformIO membaca program dari `src/main.cpp`. Paket berisi program lengkap tahap 5. Di langkah 4, skrip pemilih akan menggantinya dengan program tahap 1. Cukup simpan satu program aktif di folder `src`.

### 2. Persiapan dan tempat menjalankan perintah

Siapkan VS Code, ekstensi **PlatformIO IDE**, **Wokwi Simulator**, Python 3.10 atau lebih baru, serta internet untuk pemasangan pustaka dan layanan simulator. Platform ESP32 dikunci pada `espressif32@6.12.0` dengan Arduino ESP32 2.0.17. Pertahankan versi ini; API PWM pada Arduino ESP32 3.x berbeda.

| Tindakan | Aplikasi dan tempat |
|---|---|
| Menyunting C++, Python, atau konfigurasi | Editor VS Code pada berkas yang disebutkan |
| Memilih versi dengan Python | VS Code > Terminal > New Terminal, dari akar `esp32-demo` |
| Menjalankan server demo | Terminal A VS Code, dari akar `esp32-demo`; biarkan proses hidup |
| Memilih tahap dan menjalankan uji lain | Terminal B VS Code, dari akar yang sama |
| Menjalankan `pio run` | **PlatformIO: New Terminal**, dari akar `esp32-demo` |
| Memulai simulasi | F1 > **Wokwi: Start Simulator**, sesudah Build berhasil |
| Mengubah jarak | Klik HC-SR04 di panel Wokwi, ubah kontrol **Distance** |
| Menandai lunas | Browser laptop, halaman server demo port 8765 |

Pada Windows, profil terminal boleh PowerShell. Pada Linux/macOS, shell bawaan dapat dipakai; perintah Python di bawah tidak memakai sintaks PowerShell. Periksa `python --version`; jika namanya berbeda, gunakan `python3` atau `py -3` secara konsisten. Tidak ada paket pip yang diperlukan untuk server atau pemilih tahap.

Untuk build dari VS Code, tekan F1 dan pilih **PlatformIO: Build**. Kalau terbiasa memakai terminal PlatformIO, jalankan `pio run`. Setiap kali mengganti program, hentikan Wokwi, simpan, build, lalu mulai simulator lagi.

Wokwi VS Code memerlukan aktivasi lisensi ekstensi. Jalankan F1 > **Wokwi: Request a new License**, ikuti halaman resmi yang dibuka, lalu kembali ke VS Code. Sesi login Wokwi web dan aktivasi ekstensi merupakan langkah berbeda. Jika VS Code menampilkan Restricted Mode, tinjau kode dan gunakan Workspace Trust untuk folder proyek yang akan dijalankan. Jangan mengubah kepercayaan seluruh folder Documents hanya untuk proyek ini.

Tahap 1 sampai 3 berjalan di simulator tanpa permintaan jaringan dari ESP32. Untuk tahap 4 dan 5, gunakan Wokwi di VS Code agar firmware dapat menghubungi API lokal melalui gateway ekstensi. Akses ini teruji pada ekstensi versi 4.1.0 dengan lisensi Community.

Jika diagram tampak kecil, klik area kosong pada rangkaian lalu tekan **F**. Seret batas atas panel Terminal ke bawah jika rangkaian tertutup log. [Pemasangan Wokwi for VS Code](https://docs.wokwi.com/vscode/getting-started) · [Konfigurasi proyek](https://docs.wokwi.com/vscode/project-config).

### 3. Periksa rangkaian

Buka `diagram.json` untuk melihat rangkaian yang sudah disiapkan. Cocokkan pin pada tabel dengan diagram saat mencari masalah sambungan.

| Komponen | Sambungan ESP32 |
|---|---|
| HC-SR04 TRIG/ECHO | GPIO 13 / GPIO 12 |
| HC-SR04 VCC/GND | VIN 5 V / GND pada rangkaian Wokwi |
| RGB merah/hijau/biru | GPIO 4 / 2 / 15, masing-masing melalui resistor 220 ohm |
| RGB common cathode | GND |
| Push button | Kontak 1 ke GPIO 5, kontak 2 ke GND; INPUT_PULLUP |
| Servo PWM/V+/GND | GPIO 14 / VIN 5 V / GND |
| OLED SDA/SCL/VCC/GND | GPIO 21 / 22 / 3V3 / GND; alamat I2C 0x3C |

Tombol memiliki dua pasang kaki yang tersambung internal. Gunakan kontak 1 dan 2, bukan dua kaki dari kontak yang sama. Servo 180° berarti tutup dan 0° berarti buka pada latihan ini; orientasi gambar servo tidak sama dengan kalibrasi palang fisik.

Diagram ditujukan untuk Wokwi. Pada perangkat fisik, sesuaikan level ECHO 5 V ke input ESP32 3,3 V, siapkan suplai servo dengan GND bersama, dan perhatikan fungsi GPIO 2/5/12/15 saat boot. [HC-SR04](https://docs.wokwi.com/parts/wokwi-hc-sr04) · [Tombol](https://docs.wokwi.com/parts/wokwi-pushbutton) · [OLED](https://docs.wokwi.com/parts/board-ssd1306).

### 4. Tahap 1 · Ukur jarak dan baca LED RGB

[Buka program tahap 1](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/versi/01_jarak.cpp).

Di Terminal B yang berada di folder `esp32-demo`, aktifkan tahap 1.

```text
python pilih_tahap.py 1
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/01-text.txt)

Skrip menyalin `versi/01_jarak.cpp` ke `src/main.cpp`. Buka berkas aktif dan baca `bacaJarak()` dahulu: TRIG diberi pulsa 10 mikrodetik, `pulseIn` membaca lebar ECHO, lalu durasi dibagi 58,2 untuk pendekatan sentimeter. Timeout 30.000 mikrodetik menghasilkan `-1`, sehingga kegagalan tidak dianggap jarak nol.

Coba baca tiga baris awal dalam `loop()`. Baris pertama menghasilkan jarak. Baris kedua menyaring hasil timeout. Baris ketiga baru menentukan apakah slot terisi.

```cpp
int cm = bacaJarak();
bool valid = cm > 0;
bool occupied = valid && cm <= OCCUPIED_CM;
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/02-cpp.txt)

Saat `cm` bernilai `-1`, `valid` menjadi `false`. Dengan demikian, `occupied` juga `false` meskipun `-1` lebih kecil dari ambang.

`setup()` menyiapkan pin. Setelah itu `loop()` membaca jarak, membandingkannya dengan 15 cm, lalu memperbarui LED dan Serial Monitor. Build dan mulai Wokwi. Klik HC-SR04 dan coba **100 cm**, **10 cm**, lalu **25 cm**. Tunggu satu baris baru setiap kali menggeser **Distance**.

![Klik HC-SR04 dan geser Distance ke 10 cm. Biarkan simulator berjalan untuk melihat perubahan pada Serial Monitor.](screenshots/01-atur-jarak.png)

| Distance | Hasil normal |
|---|---|
| 100 cm | Serial KOSONG, RGB hijau |
| 10 cm | Serial TERISI, RGB merah |
| 25 cm | Kembali KOSONG dan hijau |
| Timeout | Nilai -1, status GALAT dan biru |

Perhatikan baris `JARAK cm=... status=...` sambil menggeser **Distance**. Nilainya langsung diperbarui saat simulator berjalan.

![Jarak 10 cm menghasilkan TERISI dan LED merah.](screenshots/02-slot-terisi.png)

Kalau pembacaan jarak sudah benar, coba putuskan ECHO. Salin dulu `diagram.json` agar bisa dipulihkan. Hentikan simulator dan tutup tab Wokwi. Di `diagram.json`, hapus sementara entri sambungan `sonar:ECHO` ke `esp:D12` beserta koma pemisahnya. Simpan lalu buka lagi lewat **Wokwi: Start Simulator**. Serial Monitor akan menunjukkan `-1` dan LED menjadi biru. Setelah itu pulihkan diagram dan buka tab simulator baru.

![Uji langsung saat ECHO terputus: nilai -1, status GALAT, dan LED biru.](screenshots/03-sensor-timeout.png)

Pada uji pemulihan, masukan 100 cm terbaca sekitar 101 cm dan kembali berstatus KOSONG dengan LED hijau. Selisih kecil dari nilai kontrol dapat terjadi akibat pendekatan konversi durasi; periksa status dan ambang, bukan kesamaan angka sampai sentimeter terakhir.

### 5. Tahap 2 · Gerakkan servo dengan tombol

[Buka program tahap 2](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/versi/02_tombol_servo.cpp).

Hentikan Wokwi. Dari akar proyek, jalankan `python pilih_tahap.py 2`, kemudian Build dan Start Simulator. Baca `02_tombol_servo.cpp`: `ledcSetup(0, 50, 16)` membuat PWM 50 Hz, GPIO 14 dihubungkan ke kanal 0, lalu posisi awal ditetapkan ke 180°.

Fungsi `tulisServo()` memetakan 0–180° menjadi pulsa 500–2500 mikrodetik. PWM 50 Hz mempunyai periode 20.000 mikrodetik; rumus duty memakai rentang 16 bit sampai 65.535. Ini mengendalikan sinyal, bukan membaca posisi mekanis servo.

Sebelum memahami `loop()`, buka kelas `Button` pada `include/parking_logic.h`. Nilai `raw` mengikuti pin, `changed` mencatat saat perubahan, dan `stable` baru berubah setelah 40 ms. Fungsi hanya mengembalikan true ketika keadaan stabil berubah menjadi ditekan. Karena itu, menahan tombol tidak menghasilkan penekanan kedua.

Di `loop()`, gunakan kejadian tombol yang sudah stabil untuk membalik `open`, lalu kirim sudut baru ke servo. `open` dimulai dari `false` pada program lengkap.

```cpp
if (button.pressed(millis(), digitalRead(BUTTON_PIN) == LOW)) {
  open = !open;
  tulisServo(open ? OPEN_ANGLE : CLOSED_ANGLE);
}
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/03-cpp.txt)

Tekan tombol sekitar setengah detik, lalu lepas: Serial mencetak `SERVO angle=0`. Tekan dan lepas lagi: `angle=180`. Tekanan yang lebih singkat daripada debounce 40 ms memang diabaikan. Untuk menahan tombol di Wokwi, tahan Ctrl sambil mengeklik tombol, lalu lepaskan Ctrl; pada macOS gunakan Cmd. Tombol tetap ditekan sampai diklik kembali. Tunggu lebih dari satu detik: servo harus berubah sekali selama ditahan. Klik untuk melepas, lalu tekan lagi untuk perubahan berikutnya. Tahap ini belum memakai sensor untuk menentukan gerakan palang.

![Sakelar uji menahan GPIO 5 pada LOW. Servo bergerak ke 0° satu kali.](screenshots/04-servo-terbuka.png)

![Setelah masukan dilepas dan diberikan lagi, Serial Monitor mencatat sudut 180°. Dua penekanan menghasilkan dua perubahan.](screenshots/05-servo-tertutup.png)

### 6. Tahap 3 · Tampilkan QR pada OLED

[Buka program tahap 3](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/versi/03_oled_qr.cpp).

Hentikan simulator. Pada Terminal B dari akar proyek, jalankan `python pilih_tahap.py 3`, lalu Build dan mulai kembali. Pada `03_oled_qr.cpp`, `Wire.begin(21, 22)` menyiapkan I2C dan `display.begin(..., 0x3C)` mengaktifkan OLED. Jika gagal, periksa pin, alamat, serta sambungan daya sebelum mempelajari QR.

URL contoh adalah `https://example.com/parkir`. Buka `showQr()` pada `include/hardware.h`: library membuat QR versi 3 berukuran 29×29 modul. Fungsi menyediakan bidang putih 37×37 piksel, lalu menggambar modul hitam mulai offset 4 piksel. Margin empat modul di sekeliling QR dibiarkan kosong. Skala 1 dipakai agar QR beserta marginnya muat pada tinggi layar 64 piksel.

Setelah `display.begin()` berhasil, dua baris ini menyiapkan isi QR dan mengirimkannya ke layar. Serial kemudian mencetak hasil dari `ok`.

```cpp
String url = "https://example.com/parkir";
bool ok = showQr(display, url);
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/04-cpp.txt)

Cari `QR=OK` di Serial Monitor. Layar OLED akan menampilkan QR dan URL. Arahkan kursor ke OLED, lalu gulir roda mouse untuk memperbesar layar. Sisakan margin putih di sekeliling QR sebelum mengambil tangkapan layar. Tekan **F** untuk melihat seluruh rangkaian kembali.

OpenCV membaca `https://example.com/parkir` dari tangkapan layar OLED yang diperbesar. Jaga margin QR bebas dari teks. Pada tahap 5, firmware mengisi QR dengan alamat sesi lokal. [Zoom diagram Wokwi](https://docs.wokwi.com/guides/diagram-editor) · [Pustaka QRCode](https://github.com/ricmoo/QRCode).

![OLED diperbesar hingga QR dan margin putihnya terlihat.](screenshots/06-qr-di-oled.png)

### 7. Tahap 4 · Hubungkan ESP32 ke API lokal

[Buka program tahap 4](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/versi/04_http.cpp).

Tahap ini memeriksa koneksi ESP32 ke server demo lokal. Gunakan gateway yang disertakan ekstensi Wokwi for VS Code. Jalur ini sudah menghasilkan health 200 valid=YA pada lingkungan uji Community. Pastikan lisensi ekstensi sudah aktif dan server pada Terminal A berjalan.

Jalankan server dari Terminal A di folder `esp32-demo`. [Buka kode server demo](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/server/server_demo.py).

```text
python server/server_demo.py
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/05-text.txt)

Biarkan terminal ini berjalan. Buka `http://localhost:8765/health` di browser laptop. Respons normal memuat `status: ok` dan `mode: demo_local`. Jika port sudah dipakai aplikasi lain, hentikan proses demo lama milik latihan; jangan menghentikan layanan yang belum dikenali. Port dapat diubah dengan `--port`, tetapi `API_BASE` dan `QR_BASE` harus disamakan.

Pada Terminal B dari akar proyek, jalankan `python pilih_tahap.py 4`, Build, lalu jalankan Wokwi. Firmware mengakses `http://host.wokwi.internal:8765/health`; browser laptop tetap memakai `localhost`. Koneksi ini membutuhkan integrasi jaringan Wokwi di VS Code yang dapat mengakses host. Wokwi web dengan Public Gateway tidak dapat menggantikan akses localhost laptop ini.

Baca `04_http.cpp` berurutan: Wi-Fi mulai pada `setup()`, `startApiClock()` menyiapkan waktu jika memakai HTTPS, dan `millis()` menjadwalkan GET tiap tiga detik. Buka `requestApi()` pada `include/api_client.h`: jalur HTTP lokal memakai batas waktu koneksi/baca 1,5 detik, body dibaca, lalu `http.end()` menutup koneksi. ArduinoJson memeriksa status JSON setelah HTTP 200. Status 200 yang mengembalikan HTML tidak memenuhi pemeriksaan JSON.

Di dalam blok yang berjalan per tiga detik, `requestApi()` mengisi `body`. Baris terakhir baru memberi nilai benar saat kode HTTP, format JSON, dan nilai `status` semuanya sesuai.

```cpp
String body;
int code = requestApi("/health", "", body);
JsonDocument json;
bool ok = code == 200 && !deserializeJson(json, body) && json["status"] == "ok";
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/06-cpp.txt)

Hasil normal adalah `HEALTH http=200 valid=YA`. Jika status negatif, periksa dahulu `http://localhost:8765/health` pada browser laptop, lalu cocokkan host dan port firmware. Pertahankan `host.wokwi.internal` di firmware dan `localhost` di browser. Jika ada konfigurasi include/secrets.h dari percobaan lain, periksa alamatnya sebelum Build. Jika mendapat 404, periksa path. Jangan melanjutkan ke pembayaran sebelum health lulus.

![ESP32 mendapat HTTP 200 dan JSON valid dari API laptop pada Wokwi for VS Code.](screenshots/07-api-demo-terhubung.png)

Jika belum memiliki jalur jaringan, jalankan uji API di [Lampiran A](#lampiran-a-uji-api-demo-dari-powershell) untuk mempelajari pembuatan sesi, pembayaran demo, dan penyimpanan SQLite dari komputer. Hasil itu memeriksa server; hasilnya tidak menggantikan `HEALTH http=200 valid=YA` pada Serial ESP32.

### 8. Tahap 5 · Gabungkan sensor, API, dan palang

[Buka program tahap 5](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/versi/05_lengkap.cpp).

Setelah tahap 4 menampilkan HTTP 200, hentikan Wokwi. Pilih program lengkap dengan `python pilih_tahap.py 5` di Terminal B, lalu build. Buka `05_lengkap.cpp` dan telusuri apa yang terjadi mulai dari tombol ditekan sampai sesi ditutup.

1. `Parking` menyimpan keadaan. `Button` tetap menghasilkan satu kejadian per tekanan. `cm` menyimpan pembacaan terakhir.
2. `api()` menggunakan pola HTTP dari tahap 4, dengan body kosong untuk GET dan body JSON untuk POST.
3. `createSession()` menyusun `device_id` serta `boot_id`. Server mengembalikan ID numerik dan status pending; gagal membuat sesi berarti palang tetap tertutup.
4. `checkPayment()` meminta sesi dengan ID tersebut. Status paid harus cocok dengan ID sesi, perangkat, boot, integer 1000, dan mata uang IDR.
5. `Parking::update()` pada header menentukan perpindahan keadaan. Tabel di bawah adalah acuan membaca kondisi if/else-nya.
6. `paint()` menerapkan sudut servo dan isi OLED saat keadaan berubah atau penutupan sesi selesai. Keadaan menunggu pembayaran menampilkan QR yang menunjuk sesi aktif.
7. `closeSession()` melaporkan akhir sesi. Jika server sementara tidak tersedia, firmware mencoba ulang dan menahan pembuatan sesi berikutnya sampai penutupan dikonfirmasi. OLED menampilkan `Tutup sesi tertunda`, lalu kembali mengajak menekan tombol setelah server menerima penutupan.

| Keadaan | Palang | Kejadian berikutnya |
|---|---|---|
| KOSONG | 180°, tertutup | Tekan tombol; sesi API harus berhasil dibuat |
| MASUK | 0°, terbuka | Jarak valid ≤15 cm, lalu tekan tombol untuk menutup |
| TUNGGU_BAYAR | 180°, tertutup | API menyatakan sesi aktif paid dengan data yang cocok |
| KELUAR | 0°, terbuka | Jarak ≥20 cm terus-menerus selama dua detik |

Ambang 15 cm dan 20 cm berbeda agar batas masuk/keluar tidak mudah bolak-balik. Timeout sensor tidak dihitung sebagai kendaraan sudah keluar. Pemeriksaan ini masih satu slot, bukan sensor keselamatan jalur palang. Pemanggilan HTTP tetap dapat menunggu hingga timeout; sistem ini bukan pengendali dengan jaminan waktu nyata.

Kedua ambang berasal dari `OCCUPIED_CM` dan `CLEAR_CM` pada `include/config.h`. Pada tahap 5, RGB merah menyala sampai 15 cm, hijau mulai 20 cm, dan keduanya padam pada rentang di antaranya. Biru menunjukkan pembacaan tidak valid. Jika mengubah ambang, pertahankan `CLEAR_CM` lebih besar daripada `OCCUPIED_CM`, lalu Build ulang.

### 9. Jalankan satu siklus parkir

1. Pastikan Terminal A masih menjalankan server. Pada Terminal B pilih tahap 5, Build, dan Start Simulator. OLED menampilkan KOSONG; servo berada di 180°.
2. Tekan tombol sekitar setengah detik, lalu lepas dengan cara yang dipelajari pada tahap 2. Firmware membuat sesi API lalu membuka palang. Catat `SESI id=... URL=http://localhost:8765/p/...` pada Serial.
3. Ubah Distance HC-SR04 menjadi **10 cm** untuk mewakili mobil yang sudah di slot. Tekan dan lepas tombol lagi. Palang menutup; OLED menampilkan QR dan status menunggu pembayaran.
4. Buka URL sesi yang dicetak Serial pada browser **komputer yang menjalankan server**. Klik **Tandai lunas (simulasi)** dan pastikan halaman menunjukkan `paid`.
5. Tunggu polling sekitar dua detik ditambah waktu jaringan simulator. Serial harus menunjukkan kecocokan pembayaran dan transisi TUNGGU_BAYAR ke KELUAR. Servo membuka ke 0°.
6. Ubah Distance menjadi **100 cm**. Setelah pembacaan kosong stabil selama dua detik, palang menutup dan keadaan kembali KOSONG. Halaman sesi menjadi closed setelah penutupan diterima server; muat ulang halaman.
7. Ulangi siklus. ID sesi kedua harus berbeda. Status paid sesi lama tidak boleh membayar sesi baru.

Pada tangkapan layar uji, sakelar sementara menahan GPIO 5 pada LOW. Untuk praktik, gunakan tombol bawaan diagram. Cara penyiapan sakelar uji tersedia di `tests/README.md`.

![Pada keadaan MASUK, Serial Monitor mencetak ID sesi dan URL lokal pada port 8765. Simpan ID ini untuk memeriksa penyimpanan SQLite.](screenshots/08-demo-kendaraan-masuk.png)

![Sesi pertama menunggu pembayaran: jarak 10 cm, palang 180 derajat, dan API masih pending.](screenshots/09-demo-menunggu-bayar.png)

![Pembayaran demo terverifikasi untuk sesi aktif: cocok=YA, keadaan KELUAR, dan servo 0 derajat.](screenshots/10-demo-palang-keluar.png)

![Jarak kembali ke 100 cm. Serial Monitor mencatat servo 180° dan konfirmasi server bahwa sesi demo ditutup.](screenshots/11-demo-sesi-ditutup.png)

QR lokal mengandung localhost. Jika dipindai dengan ponsel, localhost menunjuk ponsel itu sendiri, sehingga halaman laptop tidak terbuka. Untuk latihan ini gunakan URL di browser laptop; akses lintas perangkat memerlukan penyiapan alamat jaringan dan pengamanan tersendiri.

### 10. Periksa penyimpanan dan kasus gagal

Server menggunakan **SQLite**, tanpa MySQL, Laravel, atau phpMyAdmin. Berkas `server/demo.sqlite` menyimpan tabel sessions dan events. Satu penandaan lunas menghasilkan satu event pay; pengulangan tidak menambah pembayaran kedua. Satu penutupan menghasilkan event close. Pada browser, buka `/` untuk memilih 20 sesi terbaru.

Catat ID sesi yang selesai. Hentikan server dengan Ctrl+C pada Terminal A, jalankan perintah server yang sama, lalu buka kembali `/api/sessions/ID` dengan ID tersebut. Data tetap terbaca karena tersimpan pada SQLite. Jangan menghapus database untuk membuktikan persistensi.

| Percobaan | Hasil yang harus diperiksa |
|---|---|
| Tahan tombol pada tahap 2 | Hanya satu perubahan sampai dilepas dan ditekan lagi |
| Tekan tutup ketika jarak 100 cm pada tahap 5 | Tetap MASUK; slot belum mendeteksi kendaraan |
| Server mati sebelum masuk | Sesi gagal; palang tidak membuka |
| Server mati saat menunggu bayar | Tetap menunggu; tidak dianggap lunas |
| Jarak berubah sebentar ke 100 cm lalu kembali 10 cm saat KELUAR | Timer kosong diulang; palang belum menutup |
| Jarak tidak valid saat KELUAR | Tidak dianggap kosong |
| Membuka sesi lama yang sudah closed | Tombol lunas tidak tersedia; API menolak pembayaran ulang |

Sesi demo `pending` kedaluwarsa setelah sepuluh menit. Untuk mengulang, atur area kosong dan mulai ulang simulator. ESP32 menutup palang dan kembali ke `KOSONG`. Riwayat sesi tetap tersimpan pada server.

Jika simulator macet pada koneksi lama, hentikan simulasi, tutup tab Wokwi, jalankan **Developer: Reload Window**, lalu **Wokwi: Start Simulator**. Pastikan firmware yang dijalankan berasal dari Build terbaru dan baris tahap yang dicetak sesuai versi pilihan.

## B. Pindahkan API ke Laravel

### 11. Beralih dari server demo ke Laravel

Cek satu sesi demo sekali lagi setelah server Python dimulai ulang. Jika masih `closed`, simpan ID sesi dan tangkapan layarnya. Hentikan Wokwi lalu tekan **Ctrl+C** di Terminal A untuk menutup server demo.

Selanjutnya ESP32 mengirim permintaan ke Laravel. Urutannya tetap sama: buat sesi, cek hasil pembayaran, lalu tutup sesi. Laravel menyimpan sesi baru di MySQL atau MariaDB. Riwayat demo ada di `server/demo.sqlite` pada proyek ESP32 demo.

| Yang dipakai | Percobaan demo | Percobaan QRIS |
|---|---|---|
| Folder firmware | `esp32-demo` | `esp32-qris` |
| Alamat API dari ESP32 | `host.wokwi.internal:8765` | `host.wokwi.internal:8000` |
| Halaman sesi di browser laptop | `localhost:8765/p/ID` | `localhost:8000/p/ID` |
| Siapa yang mencatat `paid` | Tombol **Tandai lunas (simulasi)** memanggil server Python. | Laravel mencocokkan tagihan dengan status `settlement` dari Midtrans Sandbox. |
| Tempat data sesi | SQLite pada folder server Python | Tabel `parking_sessions` di MySQL atau MariaDB |

Rangkaian dan cara menggerakkan palang tetap sama. Proyek QRIS sudah memakai alamat Laravel di `include/config.h`. QR pada OLED mengantar ke halaman sesi. Di halaman itulah QRIS untuk pembayaran ditampilkan.

Buka **praktik/laravel-qris** lewat **File > Open Folder**. Pilih **Terminal > New Terminal**, lalu gunakan profil PowerShell. Jalankan `Get-Location` untuk memastikan terminal berada di folder Laravel. Proyek **praktik/esp32-qris** dibuka pada langkah 19.

| Tempat | Tugas |
|---|---|
| Terminal A · `laravel-qris` | Nyalakan server Laravel pada langkah 15 dan biarkan aktif. |
| Terminal C · `laravel-qris` | Instal dependensi, jalankan migrasi, dan uji API. Pertahankan terminal ini agar variabel seperti `$idUji` tetap tersedia. |
| Terminal B · `laravel-qris` | Opsional, untuk `parking:watch` pada langkah 18. |
| Terminal D · `esp32-qris` | Buka pada langkah 19 untuk memilih firmware dan menjalankan kompilasi PlatformIO. |
| Browser · phpMyAdmin | Kelola database, jalankan SQL, dan lihat tabel. |
| Browser · Laravel dan Midtrans | Buka halaman tagihan dan simulator QRIS. |

Lanjutkan dari Terminal C setelah `Get-Location` menunjukkan folder `laravel-qris`.

### 12. Siapkan PHP dan Composer

Siapkan PHP 8.2 atau versi yang didukung Laravel 12. Praktikum diuji dengan PHP 8.2.12 dari XAMPP. [Persyaratan dan masa dukungan Laravel 12](https://laravel.com/docs/12.x/releases).

Supaya PowerShell menemukan PHP dari XAMPP, jalankan tiga baris ini di setiap terminal baru yang memakai PHP.

```powershell
$env:Path = 'C:\xampp\php;' + $env:Path
php -v
php -m
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/01-powershell.txt)

Cek apakah `php -v` menampilkan nomor versi. Dari hasil `php -m`, cari `curl`, `mbstring`, `openssl`, `pdo_mysql`, dan `fileinfo`. Ubah jalur pada baris pertama jika XAMPP dipasang di folder lain.

Pasang Composer melalui [situs resmi Composer](https://getcomposer.org/download/). Jika `composer --version` sudah berhasil, jalankan pada Terminal C:

```powershell
composer install
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/02-powershell.txt)

`composer install` membaca versi dependensi dari `composer.lock`. Setelah selesai, jalankan `php artisan --version` di folder Laravel.

Jika Composer belum tersedia secara global, jalankan skrip berikut jika kebijakan PowerShell komputer mengizinkan:

```powershell
.\tools\setup_composer.ps1
php tools/.runtime/composer.phar install
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/03-powershell.txt)

Skrip mengunduh installer resmi serta membandingkan SHA384 sebelum menjalankannya. Jangan mematikan verifikasi TLS jika unduhan gagal. Jika muncul pesan CA, periksa `curl.cainfo` dan `openssl.cafile` pada `php.ini` menggunakan berkas CA yang tepercaya.

Jika kebijakan komputer menolak skrip, gunakan installer global dari situs Composer atau minta pengelola komputer memasangnya. Jangan menyalin isi skrip baris demi baris: variabel `$PSScriptRoot` di dalamnya hanya tersedia saat skrip dijalankan sebagai berkas.

### 13. Buat database melalui phpMyAdmin

MySQL adalah server database. phpMyAdmin adalah aplikasi browser untuk mengelolanya. XAMPP yang digunakan pada komputer ini menyertakan **MariaDB**, meskipun tombol pada Control Panel bernama MySQL. Keduanya memakai koneksi `mysql` pada Laravel, tetapi merupakan produk yang berbeda. Pengujian integrasi backend ini memakai MySQL Community 8.4 terpisah pada port 3307. Langkah praktikum berikut juga dapat diikuti pada server XAMPP, biasanya port 3306; catat server yang dipakai agar `.env` tidak mengarah ke database lain.

Untuk jalur XAMPP:

1. Buka XAMPP Control Panel. Nyalakan **Apache** dan **MySQL**. Jika port bentrok, periksa informasi port sebelum mengubah konfigurasi.
2. Buka `http://localhost/phpmyadmin` di browser. Pastikan server yang dipilih merupakan server untuk praktikum.
3. Klik **New/Baru** pada panel kiri. Isi nama database `smart_parking_qris`.
4. Pilih kolasi `utf8mb4_unicode_ci`, lalu klik **Create/Buat**.
5. Buka **User accounts/Akun pengguna**, pilih **Add user account/Tambahkan akun pengguna**. Buat pengguna `parking_app` dengan host **Local/localhost** dan password yang dipilih sendiri.
6. Beri pengguna itu hak pada database `smart_parking_qris` saja. Jangan memilih seluruh hak global. Jika menu penambahan pengguna hanya menawarkan database dengan nama yang sama, simpan pengguna dahulu, lalu gunakan **Edit privileges > Database** untuk memilih `smart_parking_qris`.

Label menu dapat berubah menurut bahasa dan versi phpMyAdmin. Target pemeriksaannya tetap sama: database `smart_parking_qris` tersedia dan pengguna `parking_app` dapat mengakses database tersebut.

Apabila lebih nyaman memakai SQL, perintah berikut dijalankan pada tab **SQL di phpMyAdmin**, bukan PowerShell. Ganti password contoh sebelum menjalankannya. Pilih salah satu cara pembuatan pengguna agar tidak membuatnya dua kali:

```sql
CREATE DATABASE IF NOT EXISTS smart_parking_qris
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'parking_app'@'localhost'
  IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_LOKAL_ANDA';
GRANT ALL PRIVILEGES ON smart_parking_qris.*
  TO 'parking_app'@'localhost';
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/04-sql.txt)

Hak `ALL` di sini dibatasi satu database karena migrasi perlu membuat tabel. Contoh ini tidak memberikan hak ke database lain.

**Periksa database.** Database baru masih kosong. Migrasi pada langkah 14 akan membuat tabel parkir.

### 14. Hubungkan Laravel dengan database

Pada Terminal C di folder backend, salin konfigurasi contoh hanya jika `.env` belum ada:

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/05-powershell.txt)

Buka `.env` dengan editor VS Code. Isi bagian database sesuai server pada langkah 13:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smart_parking_qris
DB_USERNAME=parking_app
DB_PASSWORD="password-lokal-yang-Anda-pilih"
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/06-dotenv.txt)

Gunakan port yang tampil di XAMPP. Isikan password milik pengguna `parking_app` pada `DB_PASSWORD`. Server Key Midtrans memiliki variabel tersendiri di langkah 16. [Buka konfigurasi contoh](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/.env.example).

Jalankan pada Terminal C:

```powershell
php artisan key:generate
php artisan config:clear
php artisan migrate
php artisan migrate:status
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/07-powershell.txt)

`key:generate` mengisi `APP_KEY` untuk Laravel. Kunci ini berbeda dari Server Key Midtrans. Jalankan sekali saat menyiapkan salinan aplikasi baru, bukan setiap kali menyalakan server.

`migrate` membuat tabel berdasarkan berkas pada `database/migrations`. Paket memiliki `parking_sessions` untuk sesi dan `payment_events` untuk jejak perubahan terverifikasi. Tabel `users`, `sessions`, `cache`, dan `jobs` berasal dari kerangka Laravel; fitur login pengguna belum dipakai.

Periksa kolom inti pada [berkas migrasi parkir](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/database/migrations/2026_11_28_000000_create_parking_tables.php).

| Kolom | Alasan disiapkan |
|---|---|
| `device_id` dan `boot_id` | Mengikat sesi pada ESP32 serta penanda boot; pasangan unik mencegah sesi ganda saat permintaan diulang |
| `expected_amount` | Tarif yang ditetapkan backend, Rp1.000 |
| `amount` | Nominal pembayaran yang sudah terverifikasi; awalnya 0 |
| `order_id` | Referensi unik yang dikirim ke Midtrans |
| `transaction_id` | Referensi dari Midtrans; disimpan setelah tagihan dikenali |
| `status` | Keadaan sesi: `pending`, `paid`, `closed`, atau `expired` |
| `payment_status` | Keadaan penyedia, misalnya `not_created`, `pending`, atau `settlement` |
| `verified_at`, `paid_at`, `closed_at` | Waktu pemeriksaan dan penyelesaian sesi |

Pada phpMyAdmin, pilih database lalu tabel `parking_sessions` untuk melihat strukturnya. Jangan mengubah `status` menjadi `paid` lewat tab Browse/Edit untuk menguji pembayaran; perubahan itu melewati proses verifikasi.

**Periksa migrasi.** Semua baris harus berstatus **Ran**. Jika muncul `Access denied`, cocokkan pengguna dan password database. Jika `Connection refused`, nyalakan server database dan cocokkan port. Jangan menjalankan `migrate:fresh` pada database aplikasi untuk memperbaiki koneksi.

![Tabel hasil migrasi pada database smart_parking_qris di phpMyAdmin XAMPP.](screenshots/12-phpmyadmin-hasil-migrasi.png)

### 15. Uji API lokal sebelum menghubungkan Midtrans

Uji kontrak sesi yang sudah dipakai ESP32 pada bagian A. Alamat server sekarang memakai port 8000. Permintaan POST membuat sesi, GET membaca ID yang sama, dan POST close ditolak selama sesi masih `pending`.

Siapkan Terminal A pada folder backend, tambahkan PATH PHP seperti langkah 12, lalu jalankan:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/08-powershell.txt)

Biarkan terminal ini berjalan. Laravel hanya mendengarkan koneksi lokal pada contoh ini. Browser laptop memakai `localhost:8000`; gateway Wokwi for VS Code memakai `host.wokwi.internal:8000`.

Pada Terminal C yang juga berada di folder backend:

```powershell
$api = 'http://localhost:8000'
Invoke-RestMethod "$api/api/health"
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/09-powershell.txt)

Respons memuat `status: ok`, `mode: midtrans_sandbox`, dan versi database. Ini memeriksa koneksi Laravel ke database; belum memanggil Midtrans.

Siapkan identitas uji dan kirim JSON berikut:

```powershell
$bootUji = 'terminal-' + [Guid]::NewGuid().ToString('N')
$body = @{
  device_id = 'parkir-kelompok-01'
  boot_id = $bootUji
} | ConvertTo-Json
$opsi = @{
  Method = 'Post'
  ContentType = 'application/json'
  Headers = @{ Accept = 'application/json' }
}
$sesi = Invoke-RestMethod "$api/api/sessions" @opsi -Body $body
$idUji = $sesi.id
$sesi
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/10-powershell.txt)

Simpan `$idUji`. Hasil awal harus `status: pending`, `amount: 0`, `expected_amount: 1000`, dan `currency: IDR`. `payment_status: not_created` berarti tagihan Midtrans belum dibuat. ESP32 memakai permintaan yang sama; pembuatan sesi tidak menunggu koneksi ke Midtrans sehingga responsnya tetap cepat.

Baca kembali sesi, lalu kirim payload yang sama sekali lagi:

```powershell
Invoke-RestMethod "$api/api/sessions/$idUji"
Invoke-RestMethod "$api/api/sessions" @opsi -Body $body
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/11-powershell.txt)

ID sesi kedua harus sama. Perilaku ini disebut **idempotensi**: mengulang satu permintaan tidak membuat tagihan parkir baru. Pada tabel `parking_sessions`, harus ada satu baris untuk pasangan perangkat dan boot tersebut.

Buka `http://localhost:8000` pada browser, lalu pilih sesi dengan ID yang sama. Halaman menampilkan tagihan dan pesan QRIS belum tersedia. Belum ada tombol yang dapat menandai sesi lunas secara langsung.

Buka [ParkingController.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Http/Controllers/ParkingController.php) dan cari fungsi `create()`. Baca fungsi itu dalam urutan berikut.

1. Validasi `device_id` dan `boot_id`. Nominal serta status dari klien ditolak.
2. Cari pasangan identitas yang sudah ada melalui `firstOrCreate()`.
3. Tetapkan `expected_amount` dari konfigurasi dan buat `order_id` bila sesi baru.
4. Kembalikan `deviceResponse()` dari model. Field yang dibaca firmware tersedia sebagai JSON, tanpa key Midtrans.

Method `show()` hanya membaca MySQL. Karena itu, ESP32 yang polling setiap 2 detik tidak mengirim permintaan status ke Midtrans setiap 2 detik.

Buktikan penolakan close sebelum lunas pada Terminal C:

```powershell
try {
  Invoke-RestMethod "$api/api/sessions/$idUji/close" @opsi -Body '{}'
} catch {
  [int]$_.Exception.Response.StatusCode
  $_.ErrorDetails.Message
}
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/12-powershell.txt)

Hasilnya harus HTTP 409 dengan pesan sesi belum lunas. `boot_id` adalah ID yang membedakan satu percobaan ESP32 dari percobaan lain, dibuat baru setelah perangkat mulai atau sesi selesai. **Polling** berarti membaca status secara berkala.

Cocokkan ID yang tampil di API, halaman sesi, dan tabel database. Di bagian C, Laravel mengubah status menjadi `paid` setelah memeriksa transaksi ke Midtrans.

![Daftar sesi Laravel dari pengujian lokal. Sesi masih menunggu pembayaran.](screenshots/13-laravel-daftar-sesi.png)

![Buka tabel parking_sessions melalui phpMyAdmin. Baris hasil POST masih berstatus pending dengan jumlah yang dibayar masih Rp0.](screenshots/14-phpmyadmin-sesi-pending.png)

## C. Hubungkan pembayaran ke palang

### 16. Siapkan akun Midtrans Sandbox

Buka Dashboard Sandbox langsung dari tautan berikut, lalu masuk dengan akun Midtrans. [Access Keys di Dashboard Sandbox](https://dashboard.sandbox.midtrans.com/settings/config_info).

1. Pastikan alamat browser memakai `dashboard.sandbox.midtrans.com`.
2. Buka **Settings > Access Keys**, lalu pilih tab **Payment**.
3. Pilih **Generate server key**, beri nama, lalu pilih izin **Core API > Write**.
4. Salin nilai yang diawali `SB-Mid-server-` ke `MIDTRANS_SERVER_KEY` pada `.env` di folder backend. Jika sudah mengunduh berkas `.txt` dari dashboard, ambil nilai Server Key dari berkas tersebut. Simpan `.env` dengan Ctrl+S.

Buka `.env` di `praktik/laravel-qris`. Tabel ini menunjukkan nama variabel yang dipakai Laravel.

| Pengaturan | Dipakai di mana? |
|---|---|
| Server Key Sandbox dengan izin Core API **Write** | `MIDTRANS_SERVER_KEY` di `.env`; mengizinkan backend membuat QRIS dan membaca transaksi |
| Signature Secret Key Sandbox | `MIDTRANS_SIGNATURE_SECRET`; memverifikasi notifikasi masuk |
| Merchant ID | `MIDTRANS_MERCHANT_ID`; memeriksa identitas merchant pada respons |
| Client Key | Tidak diperlukan karena contoh memakai Core API dari backend, tanpa Snap.js |

Buat atau simpan Server Key ketika dashboard menampilkannya. Simpan nilai lengkap hanya pada `.env` lokal. Untuk alur `parking:sync`, isi Server Key. Tambahkan Signature Secret jika menguji webhook. Isi Merchant ID bila tersedia agar backend ikut mencocokkan identitas merchant. [Dokumentasi Access Keys Midtrans](https://docs.midtrans.com/docs/access-keys).

Pada Terminal C:

```powershell
php artisan config:clear
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/13-powershell.txt)

Hentikan dan jalankan ulang `parking:watch` jika sebelumnya sudah berjalan, karena proses yang lama memegang konfigurasi lama. URL API pada `config/parking.php` dikunci ke `https://api.sandbox.midtrans.com/v2`.

Jika server Laravel dijalankan dengan `--no-reload`, hentikan lalu jalankan ulang server juga setelah mengubah `.env`. Untuk mengikuti tutorial, gunakan perintah `artisan serve` pada langkah 15 tanpa opsi tersebut.

Jika akun atau Server Key belum siap, catat pengujian Sandbox sebagai belum dilakukan. Bukti dari bagian A dan B tetap dapat dikumpulkan.

Cek konfigurasi melalui perintah berikut di Terminal C. Hasilnya menyebut apakah Server Key sudah terisi.

```powershell
php artisan parking:doctor
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/14-powershell.txt)

Hasilnya juga menampilkan versi dan port database. Coba buat tagihan di langkah 17 untuk memastikan key bisa dipakai.

### 17. Buat satu tagihan QRIS dan pelajari permintaannya

Buka lagi halaman sesi uji yang dibuat pada langkah 15. Klik **Buat tagihan QRIS**. Laravel mengirim permintaan HTTPS ke Midtrans dengan Basic Auth memakai Server Key. Password Basic Auth dibiarkan kosong; key hanya berada di server.

Buka [MidtransClient.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Services/MidtransClient.php). Pada `charge()`, kenali tiga nilai yang dikirim ke API penyedia.

```json
{
  "payment_type": "qris",
  "transaction_details": {
    "order_id": "referensi-unik-dari-database",
    "gross_amount": 1000
  },
  "qris": { "acquirer": "gopay" }
}
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/15-json.txt)

Contoh ini memperlihatkan bentuk JSON. `charge()` mengambil `order_id` dan `expected_amount` dari sesi yang tersimpan. `item_details` pada implementasi menjelaskan tarif praktikum. Endpoint pembuatannya adalah `POST /v2/charge`; endpoint pemeriksaan adalah `GET /v2/{order_id}/status`. Rincian keduanya tersedia pada [referensi QRIS](https://docs.midtrans.com/reference/qris) dan [Get Transaction Status](https://docs.midtrans.com/reference/get-transaction-status).

Setelah permintaan berhasil, backend menyimpan `transaction_id`, `payment_status: pending`, dan URL gambar QRIS dari `actions` respons Midtrans. Halaman memuat gambar tersebut. `amount` tetap 0, karena membuat QRIS belum membayar tagihan.

URL gambar dibaca dari respons penyedia, tanpa menebak pola alamatnya. Kode membatasi URL pada HTTPS dan host API Midtrans yang dikenal. Jangan memasukkan `qr_string` panjang ke OLED: fungsi QR versi 3 pada firmware latihan tidak cukup untuk payload QRIS. OLED menampilkan QR tautan halaman Laravel; **QR tautan dan QRIS pembayaran adalah dua QR berbeda**.

Jika server kehilangan koneksi saat membuat tagihan, hasilnya bisa belum pasti. `PaymentService::ensureCharge()` menyimpan percobaan serta mempertahankan `order_id`. Percobaan berikutnya memeriksa order yang sama dahulu. Jika order sudah ada tetapi URL QR tidak tersedia, aplikasi meminta pemeriksaan pada dashboard; aplikasi tidak membuat order lain untuk menutupi timeout.

Di dashboard Sandbox, cocokkan nomor order dengan database. Tagihan Rp1.000 harus masih `pending`. Jika halaman menampilkan HTTP 503, baca pesannya untuk menentukan apakah Server Key kosong, izin Core API kurang, atau koneksi HTTPS gagal.

![QRIS dari Midtrans Sandbox tampil pada tagihan sesi 3. Penagihan Rp1.000 sudah dibuat dan status masih pending. Kode pembayaran pada contoh ini disamarkan.](screenshots/15-laravel-tagihan-sandbox.png)

### 18. Selesaikan pembayaran pada simulator resmi

Mulai dari sesi uji yang QRIS-nya baru dibuat pada langkah 17. Biarkan server Laravel berjalan di Terminal A. Setelah simulator menampilkan **PAID**, periksa status sesi yang sama dari Terminal C.

Pada browser:

1. Buka [simulator QRIS resmi](https://simulator.sandbox.midtrans.com/v2/qris/index). Jika akun lama memakai simulator berbeda, gunakan tautan untuk akun lama pada bagian **QRIS** di [panduan pengujian Sandbox](https://docs.midtrans.com/docs/testing-payment-on-sandbox).
2. Kembali ke halaman sesi Laravel. Salin **URL gambar QRIS**, bukan URL `localhost:8000/p/...` dan bukan isi QR tautan OLED.
3. Pastikan nomor sesi dan nominal Rp1.000 di halaman Laravel. Tempel URL gambar itu ke kolom **QR Code Image Url** di simulator, lalu klik **Scan QR**.
4. Simulator menampilkan **Reference ID** dari penyedia. Pilih **GoPay** sebagai issuer, klik **Pay**, lalu tunggu status **PAID**. Laravel mencocokkan nominal dan `order_id` aplikasi melalui API Midtrans.
5. Kembali ke Terminal C dan jalankan pemeriksaan status di bawah.

Hasil yang dicari adalah Midtrans `settlement`, sesi Laravel `paid`, dan `amount` berupa bilangan bulat 1000. Halaman browser yang menampilkan pesan sukses sendiri tidak cukup untuk membuka palang.

Pada **Terminal C**, jalankan perintah berikut. `$idUji` berisi ID sesi dari langkah 15. Jika terminal sempat ditutup, gunakan nomor sesi pada halaman Laravel sebagai argumen.

```powershell
php artisan parking:sync $idUji
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/16-powershell.txt)

Perintah ini tetap mematuhi jeda 10 detik. Tombol **Periksa ke Midtrans** pada halaman menjalankan pemeriksaan yang sama. Halaman otomatis membaca database setiap 5 detik; pembacaan tersebut tidak memanggil Midtrans.

Kalau ada beberapa sesi yang perlu dipantau, jalankan `parking:watch` di Terminal B. Program ini membuat tagihan yang belum ada dan mengecek status setiap 10 detik. Untuk satu sesi, cukup jalankan `parking:sync`. Tekan Ctrl+C untuk menghentikan `parking:watch`.

```powershell
php artisan parking:watch
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/17-powershell.txt)

![Simulator resmi menampilkan PAID. Laravel kemudian mengambil status settlement untuk tagihan yang sama.](screenshots/16-midtrans-pembayaran-berhasil.png)

Buka [PaymentService.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Services/PaymentService.php) dan ikuti urutan verifikasi berikut.

1. `sync()` meminta status dari API Midtrans menggunakan Server Key backend.
2. `applyVerified()` mencocokkan order, transaksi, merchant bila dikonfigurasi, jenis `qris`, mata uang IDR, serta nominal.
3. Hanya `settlement` yang mengisi `amount` dan mengubah sesi menjadi `paid`. `pending` tetap menunggu; `expire`, `cancel`, `deny`, dan `failure` menjadi `expired` pada sesi.
4. Perubahan disimpan dalam transaksi database dengan penguncian baris. Catatan per status memiliki kunci unik agar pengulangan tidak menghasilkan jejak ganda.
5. Sesi `paid` atau `closed` tidak diturunkan menjadi `pending` oleh notifikasi terlambat.

Simpan nomor order dan hasil GET API untuk sesi uji. Lanjutkan ke Wokwi setelah API Laravel membaca `paid` dari database.

### 19. Uji koneksi ESP32 ke Laravel

[Buka program tahap 4 untuk Laravel](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking_qris/versi/04_http.cpp).

Biarkan Laravel dan database tetap berjalan. Buka **praktik/esp32-qris** sebagai proyek VS Code, lalu buka PowerShell di folder itu. Mulai dari uji koneksi tahap 4 untuk melihat apakah ESP32 sudah bisa mencapai Laravel.

```powershell
Copy-Item .\versi\04_http.cpp .\src\main.cpp
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/18-powershell.txt)

Perintah di atas menyalin program tahap 4 ke `src/main.cpp`. Tekan F1 lalu pilih **PlatformIO: Build**. Perintah `pio run` juga bisa dipakai dari terminal PlatformIO.

Buka `include/config.h` dan periksa dua alamat berikut:

```cpp
#define PARKING_API_BASE "http://host.wokwi.internal:8000"
#define PARKING_QR_BASE "http://localhost:8000/p/"
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/19-cpp.txt)

ESP32 memakai `host.wokwi.internal` untuk menjangkau laptop lewat gateway Wokwi. Browser di laptop membuka `localhost`. Buka halaman pembayaran dari laptop yang menjalankan Laravel.

Setelah build berhasil, tekan **Ctrl+Shift+P**, pilih **Wokwi: Start Simulator**. Tunggu Wi-Fi `Wokwi-GUEST` tersambung. Serial Monitor harus mencetak `HEALTH http=200 valid=YA` dengan mode `midtrans_sandbox`.

Kalau Serial Monitor menunjukkan `-1`, cek apakah Laravel aktif pada port 8000 dan simulator dibuka dari VS Code. Jika HTTP 404, cocokkan alamat dasar di `include/config.h`. ESP32 membaca `/health`. Untuk mengecek Laravel beserta database dari Terminal C, gunakan `/api/health`.

Setelah Serial Monitor menampilkan HTTP 200, hentikan simulator sebelum mengganti program.

![ESP32 di Wokwi membaca health HTTP 200 dari Laravel lokal melalui gateway VS Code.](screenshots/17-api-laravel-terhubung.png)

### 20. Jalankan palang dengan pembayaran Sandbox

[Buka program tahap 5 untuk Laravel](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking_qris/versi/05_lengkap.cpp).

Pada Terminal D, folder firmware:

```powershell
Copy-Item .\versi\05_lengkap.cpp .\src\main.cpp
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/20-powershell.txt)

Tekan F1 lalu pilih **PlatformIO: Build**. Sambil menunggu kompilasi, buka `src/main.cpp` dan cari tiga fungsi yang menghubungkan firmware ke Laravel.

| Fungsi | Persiapan yang dipakai | Keluaran yang diperiksa |
|---|---|---|
| `createSession()` | Wi-Fi, alamat API, perangkat, dan boot ID | ID sesi serta status `pending` |
| `checkPayment()` | ID sesi yang berhasil dibuat | ID, perangkat, boot, status `paid`, nominal integer 1000, dan IDR harus cocok |
| `closeSession()` | Sesi yang sudah selesai dilewati kendaraan | HTTP 200; permintaan diulang jika server terputus |

`parking_logic.h` mengatur kapan palang bergerak. Palang keluar baru boleh membuka ketika `checkPayment()` menerima status lunas untuk sesi ESP32 yang sedang aktif.

Setelah build selesai, mulai Wokwi. Coba urutan masuk, tunggu, dan keluar seperti pada demo. Gunakan ID dari Serial Monitor dan bayar tagihannya di simulator Midtrans seperti pada langkah 18.

| Langkah | Tindakan | Hasil yang harus terlihat |
|---|---|---|
| 1 | Atur sensor pada 100 cm. Tunggu keadaan `KOSONG`. | Palang tertutup, belum ada sesi baru |
| 2 | Tekan tombol masuk sekitar setengah detik, lalu lepas. | Serial mencetak ID sesi baru; keadaan `MASUK`; palang membuka |
| 3 | Ubah jarak sensor menjadi 10 cm, mewakili mobil menempati area. | Sensor membaca mobil; sesi yang sama tetap aktif |
| 4 | Tekan tombol lagi sekitar setengah detik, lalu lepas. | Keadaan `TUNGGU_BAYAR`; palang tertutup; OLED menampilkan tautan halaman sesi |

Setelah palang menutup, gunakan ID sesi tadi untuk membuka tagihan dan menyelesaikan pembayaran.

| Langkah | Tindakan | Hasil yang harus terlihat |
|---|---|---|
| 5 | Buka `http://localhost:8000`, pilih ID dari ESP32, lalu klik **Buat tagihan QRIS** jika belum ada tagihan. | QRIS tagihan sesi ESP32 tampil dengan nominal Rp1.000 |
| 6 | Bayar di simulator resmi seperti langkah 18. Jalankan `php artisan parking:sync ID` di terminal backend dengan mengganti `ID` sesuai Serial Monitor, atau tunggu `parking:watch`. | Midtrans mengembalikan `settlement` dan Laravel menyimpan `paid` |
| 7 | Tunggu ESP32 membaca API. Jangan menekan tombol untuk membuka palang keluar. | Serial mencetak `cocok=YA`, keadaan `KELUAR`, servo membuka otomatis |
| 8 | Ubah sensor menjadi 100 cm dan biarkan stabil sedikitnya 2 detik. | Palang menutup; ESP32 mengirim close; database menjadi `closed` |

Tahan tombol sebentar agar melewati debounce 40 ms. Kalau kesulitan menahan klik, coba Ctrl+klik agar tombol tetap ditekan, lalu klik lagi untuk melepas. Jika latihan memakai sakelar uji GPIO, sebutkan pada laporan.

Klik HC-SR04 dan ubah **Distance**. Jarak sampai 15 cm berarti petak terisi. Untuk mengakhiri sesi, biarkan jarak minimal 20 cm selama dua detik.

Setelah palang menutup, buka phpMyAdmin lalu jalankan perintah ini di tab **SQL** untuk melihat hasilnya.

```sql
SELECT id, device_id, boot_id, status, expected_amount,
       amount, currency, order_id, payment_status, paid_at, closed_at
FROM parking_sessions
ORDER BY id DESC LIMIT 10;
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/21-sql.txt)

Sesi ESP32 yang baru diuji harus `closed`, `amount = 1000`, `currency = IDR`, dan `payment_status = settlement`. Cocokkan order dengan dashboard Midtrans. Query ini hanya membaca data.

Pada uji 28 November 2026, Wokwi membuat sesi 3. Setelah **Pay** di simulator, penyusun menjalankan `php artisan parking:sync 3` satu kali. ESP32 membaca hasilnya dan membuka palang tanpa penekanan tombol keluar. Masukan masuk dan tutup menggunakan sakelar GPIO5 sementara untuk menahan sinyal selama debounce. Diagram utama memakai tombol asli.

![Saat masuk, Serial Monitor menampilkan ID sesi ESP32 dan tautan pada port 8000. Buka tagihan untuk ID yang tercetak saat praktik.](screenshots/18-qris-kendaraan-masuk.png)

![Pada jarak 10 cm, ESP32 masuk ke TUNGGU_BAYAR. Servo berada pada sudut 180 derajat dan status sesi masih pending.](screenshots/19-qris-menunggu-bayar.png)

![Respons paid yang cocok membuat ESP32 berpindah dari TUNGGU_BAYAR ke KELUAR dan menggerakkan servo ke sudut 0 derajat.](screenshots/20-qris-palang-keluar.png)

![Sesudah jarak kembali ke 100 cm, Serial Monitor mencatat servo 180° dan konfirmasi bahwa Laravel menerima penutupan sesi.](screenshots/21-qris-sesi-ditutup.png)

![Setelah sensor membaca area kosong, sesi 3 tercatat closed di XAMPP dengan amount 1000, mata uang IDR, dan status Midtrans settlement.](screenshots/22-phpmyadmin-sesi-closed.png)

![Muat ulang halaman sesi. Contoh ini menampilkan Selesai, settlement, dan Rp1.000 terverifikasi untuk sesi yang sama.](screenshots/23-laravel-sesi-selesai.png)

### 21. Kumpulkan bukti dari kedua percobaan

Gunakan satu tabel untuk mencatat hasil demo dan Sandbox. Untuk masing-masing percobaan, simpan ID sesi, tangkapan layar saat `TUNGGU_BAYAR` dan `KELUAR`, serta status `closed`. Sertakan pembacaan 10 cm saat slot terisi, 100 cm saat kosong, dan sudut palang yang terlihat pada Serial Monitor.

Pada baris demo, tunjukkan bahwa sesi masih terbaca dari SQLite setelah server Python dimulai ulang. Pada baris Sandbox, catat order Midtrans, status `settlement`, nominal Rp1.000, metode pemeriksaan seperti `parking:sync`, dan hasil query MySQL atau MariaDB. Cocokkan ID sesi ESP32 di Serial Monitor, API, dan database. Jika menguji webhook, catat hasilnya sendiri. Hindari menampilkan nilai dari `.env` atau header Authorization pada laporan.

Pilih satu kondisi gagal dari [Lampiran C](#lampiran-c-pengujian-tambahan-dan-webhook). Catat mengapa palang tetap tertutup dan tindakan yang memulihkan sistem.

## Lampiran A. Uji API demo dari PowerShell

Latihan ini memperlihatkan isi permintaan dan perubahan data pada server. Gunakan **PowerShell di Terminal B VS Code**, dari akar `esp32-demo`. Terminal A tetap menjalankan `python server/server_demo.py`. Perintah berikut khusus PowerShell; jangan menempelkannya pada Serial Monitor, editor C++, atau phpMyAdmin. Server ini memakai SQLite dan tidak memerlukan phpMyAdmin.

Pertama, simpan alamat server pada variabel dan periksa health:

```powershell
$apiLocal = 'http://127.0.0.1:8765'
Invoke-RestMethod "$apiLocal/health"
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/07-powershell.txt)

Hasilnya memuat status ok dan mode demo_local. Jika koneksi ditolak, periksa Terminal A sebelum membuat sesi.

Buat ID boot baru untuk percobaan ini. `ConvertTo-Json` mengubah data yang disiapkan di PowerShell menjadi JSON. Simpan pengaturan POST di `$opsiPost` agar bisa dipakai lagi.

```powershell
$bootUji = [guid]::NewGuid().ToString('N')
$body = @{device_id='uji-laptop'; boot_id=$bootUji} | ConvertTo-Json
$opsiPost = @{Method='Post'; ContentType='application/json'}
$sesi = Invoke-RestMethod "$apiLocal/api/sessions" @opsiPost -Body $body
$sesi
$idUji = $sesi.id
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/08-powershell.txt)

Catat id yang dikembalikan. Status awal harus pending, amount 0, dan currency IDR. Field amount pada demo mencatat nominal yang sudah dibayar; tarif latihan tetap Rp1.000. Setelah penandaan lunas berhasil, amount berubah menjadi 1000. Penanda boot baru membuat percobaan ini terpisah dari sesi sebelumnya. Mengirim payload identik sebelum sesi kedaluwarsa mengembalikan sesi yang sama.

Baca sesi tersebut dengan GET. Nomor pada URL berasal dari respons server, bukan angka yang ditebak:

```powershell
Invoke-RestMethod "$apiLocal/api/sessions/$idUji"
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/09-powershell.txt)

Tandai lunas dengan POST nominal 1000. Ini hanya mengubah status demo pada database; tidak memindahkan uang:

```powershell
$urlBayar = "$apiLocal/api/sessions/$idUji/pay"
Invoke-RestMethod $urlBayar @opsiPost -Body '{"amount":1000}'
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/10-powershell.txt)

Respons harus berstatus paid. Baca kembali sesi dengan perintah GET sebelumnya untuk memastikan perubahan sudah tersimpan. Halaman `http://localhost:8765/` juga menampilkan sesi terbaru.

Tutup sesi setelah pembayaran demo. Endpoint ini menolak sesi yang belum lunas:

```powershell
$urlTutup = "$apiLocal/api/sessions/$idUji/close"
Invoke-RestMethod $urlTutup @opsiPost -Body '{}'
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/11-powershell.txt)

Respons harus berstatus closed. Untuk memeriksa persistensi, hentikan server di Terminal A dengan Ctrl+C dan jalankan lagi dengan perintah yang sama. Pada Terminal B yang tetap terbuka, jalankan GET sekali lagi; id dan status closed harus tetap terbaca. Data tersimpan pada `server/demo.sqlite` di laptop.

Permintaan pada latihan ini berasal dari PowerShell. Pada tahap 5, `createSession()`, `checkPayment()`, dan `closeSession()` membuat permintaan sejenis dari ESP32. Keberhasilan latihan PowerShell membuktikan server dan penyimpanan bekerja; koneksi simulator diperiksa terpisah pada tahap 4.

Jika dilakukan setelah menyelesaikan bagian C, kembali ke proyek `esp32-demo` dan jalankan server Python pada port 8765. Bandingkan bentuk permintaan POST/GET dengan langkah 15. Kedua server menyimpan sesi pada database masing-masing.

## Lampiran B. Telusuri dan tulis ulang fungsi

Ikuti lampiran **Latihan menulis fungsi** atau buka `LATIHAN_KODE.md`. Ketik ulang fungsi dalam salinan proyek agar kode utama masih dapat dipakai untuk membandingkan hasil. Gunakan tautan di bawah untuk memeriksa setiap bagian.

Paket sudah memuat seluruh implementasi. Jika ingin membangun ulang sambil belajar, siapkan dependensinya dengan urutan ini agar tiap fungsi memiliki bahan yang diperlukan:

| Urutan | Berkas | Yang dipahami sebelum lanjut |
|---|---|---|
| 1 | [.env.example](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/.env.example), [parking.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/config/parking.php) | Pemisahan konfigurasi database, key provider, perangkat, dan tarif |
| 2 | [Migrasi tabel parkir](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/database/migrations/2026_11_28_000000_create_parking_tables.php) | Hubungan identitas sesi dengan order dan catatan pembayaran |
| 3 | [ParkingSession.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Models/ParkingSession.php), [PaymentEvent.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Models/PaymentEvent.php) | Cast integer, timestamp, relasi event, dan JSON untuk ESP32 |
| 4 | [ParkingController.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Http/Controllers/ParkingController.php), [api.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/routes/api.php) | Validasi masuk, sesi idempotent, GET database, dan close hanya setelah lunas |
| 5 | [MidtransClient.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Services/MidtransClient.php) | Basic Auth, payload charge, timeout, dan endpoint status Sandbox |
| 6 | [PaymentService.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Services/PaymentService.php) | Charge tidak ganda, pencocokan data, signature, penguncian, dan aturan lunas |
| 7 | [PaymentPageController.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Http/Controllers/PaymentPageController.php), [web.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/routes/web.php), [tampilan Blade](https://github.com/akhiyarwaladi/mk38-iot-lab/tree/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/resources/views) | Halaman QRIS, formulir dengan CSRF, pesan galat, dan pembacaan status |
| 8 | [ParkingWatch.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Console/Commands/ParkingWatch.php), [ParkingSync.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Console/Commands/ParkingSync.php) | Pemeriksaan status provider di backend; tidak dilakukan setiap polling ESP32 |
| 9 | [Firmware tahap 1–5](https://github.com/akhiyarwaladi/mk38-iot-lab/tree/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking_qris/versi) | Sensor dahulu, tombol dan servo, OLED, HTTP, lalu gabungan lengkap |
| 10 | [ParkingPaymentTest.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/tests/Feature/ParkingPaymentTest.php) | Pembuktian aturan pembayaran dan penolakan input yang salah |

Untuk pendalaman firmware tahap 1 sampai 3, lihat langkah 4–6 pada bagian A. Pin pada integrasi ini tetap: TRIG 13, ECHO 12, tombol 5, servo 14, RGB 4/2/15, dan I2C OLED 21/22. Backend baru mengganti sumber pembayaran; pengendali sensor dan palang tetap dipelajari sebelum digabungkan dengan API.

Mulai latihan ini setelah menyelesaikan pengaturan PHP dan database pada langkah 12–14. Jika mengetik ulang, gunakan salinan proyek. Hentikan Laravel utama sebelum menyalakan salinan pada port 8000. Gunakan database latihan terpisah jika ingin mengubah kode dan membuat data uji.

### B1. Terima dua identitas sebelum menyimpan sesi

[Buka berkas lengkap](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Http/Controllers/ParkingController.php).

Buka `app/Http/Controllers/ParkingController.php`. Controller menerima permintaan HTTP. Laravel memasukkan objek `Request` ke method `create()`. Siapkan import berikut di atas class:

```php
use App\Models\ParkingSession;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/01-php.txt)

`ParkingSession` mewakili tabel yang sudah dibuat migrasi. `Str` dipakai untuk membuat order unik. `Rule` membatasi perangkat yang diizinkan. Import tidak menjalankan fungsi; import membantu PHP menemukan class ketika method dipanggil.

Mulai isi `create()` dari pemeriksaan input:

```php
$input = $request->validate([
    'device_id' => ['required', 'string', Rule::in([config('parking.device_id')])],
    'boot_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/D'],
    'amount' => 'prohibited',
    'expected_amount' => 'prohibited',
    'status' => 'prohibited',
    'currency' => 'prohibited',
]);
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/02-php.txt)

`required` menolak identitas yang kosong. Pola boot hanya menerima huruf, angka, garis bawah, dan tanda hubung. `prohibited` menolak nominal atau status yang dikirim klien. Tarif diambil dari backend agar permintaan ESP32 tidak dapat memilih harga sendiri.

Saat mencoba kode di salinan proyek, pakai baris ini untuk melihat hasil validasi sebelum data disimpan.

```php
return response()->json($input);
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/03-php.txt)

Kirim payload langkah 15. Respons sementara hanya memuat identitas yang diterima, **belum membuat sesi**. Tambahkan `"status":"paid"` pada payload untuk membuktikan HTTP 422. Setelah paham validasi, hapus `return` sementara sebelum mulai latihan B2 agar baris berikutnya dapat dijalankan.

### B2. Tambahkan penyimpanan yang tidak menggandakan sesi

[Buka berkas lengkap](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Http/Controllers/ParkingController.php).

Setelah blok validasi, pilih hanya dua field identitas:

```php
$identity = array_intersect_key($input, array_flip(['device_id', 'boot_id']));
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/04-php.txt)

Ini membuat parameter pencarian tetap berisi `device_id` dan `boot_id`. Tambahkan pencarian atau penyimpanan:

```php
$session = ParkingSession::query()->firstOrCreate($identity, [
    'order_id' => 'PARK-'.Str::uuid(),
    'expected_amount' => config('parking.price'),
]);
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/05-php.txt)

Argumen pertama adalah identitas yang dicari. Argumen kedua adalah nilai tambahan bila baris baru harus dibuat. Kendala unik pasangan perangkat dan boot pada migrasi melengkapi aturan ini di database, termasuk saat permintaan tiba hampir bersamaan.

Lengkapi akhir method:

```php
$created = $session->wasRecentlyCreated;
$session->refresh();
return response()->json($session->deviceResponse(), $created ? 201 : 200);
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/06-php.txt)

`refresh()` mengambil nilai awal yang ditetapkan database, termasuk status `pending` dan nominal 0. HTTP 201 berarti baru dibuat; HTTP 200 berarti sesi yang sama ditemukan. `deviceResponse()` menentukan field yang boleh keluar sebagai JSON.

Cocokkan method yang sekarang terbentuk dengan `create()` lengkap pada paket. Pastikan route `POST /api/sessions` menunjuk controller tersebut, dan `bootstrap/app.php` memuat `routes/api.php`. Keduanya sudah disiapkan pada paket. Kirim payload yang sama dua kali: ID harus sama dan database hanya menambah satu baris.

### B3. Pisahkan pembacaan database dari pemeriksaan Midtrans

[Buka berkas lengkap](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Http/Controllers/ParkingController.php).

Method GET yang dipanggil firmware pendek karena hanya membaca sesi:

```php
public function show(ParkingSession $session)
{
    return response()->json($session->deviceResponse())
        ->header('Cache-Control', 'no-store');
}
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/07-php.txt)

Laravel mengisi `$session` dari parameter `{session}` pada route melalui model binding. Nomor yang tidak ditemukan menghasilkan HTTP 404. `no-store` meminta klien tidak memakai respons lama sebagai cache pembayaran.

Sebelum menambahkan Midtrans, buktikan tiga hal: POST membuat sesi pending, GET membaca ID yang sama, dan close pending ditolak. Gunakan perintah pada langkah 15. Ketiganya dapat dipelajari tanpa Server Key.

### B4. Bentuk permintaan tagihan dari data yang tersimpan

[Buka berkas lengkap](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Services/MidtransClient.php).

Siapkan Server Key Sandbox dahulu. Buka `app/Services/MidtransClient.php`. Service ini memusatkan koneksi HTTPS, Basic Auth, timeout, dan pembacaan respons sehingga controller tidak mengulangi pengaturan jaringan.

Data inti untuk satu tagihan:

```php
'payment_type' => 'qris',
'transaction_details' => [
    'order_id' => $session->order_id,
    'gross_amount' => $session->expected_amount,
],
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/08-php.txt)

Order berasal dari langkah 2, sementara nominal berasal dari konfigurasi tarif. Keduanya tidak diketik kembali pada halaman pembayaran. Method `charge()` memasukkan data itu bersama `item_details` dan acquirer ke helper `request()`.

Pada helper, baca pengaturan koneksi ini sebelum melihat baris POST:

```php
$request = Http::acceptJson()->asJson()->withBasicAuth($key, '')
    ->connectTimeout(3)->timeout(8)->withoutRedirecting();
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/09-php.txt)

`acceptJson()` meminta respons JSON; `asJson()` mengirim body JSON. `withBasicAuth()` menambahkan otorisasi ke Midtrans, dengan password kosong sesuai kontrak API. Batas koneksi dan waktu respons mencegah aplikasi menunggu tanpa akhir. Redirect tidak diikuti agar permintaan berotorisasi tetap menuju endpoint yang ditentukan.

Jalankan pembentukan tagihan melalui tombol halaman atau `parking:watch`, yang sudah memakai `PaymentService::ensureCharge()`. Jangan membuat route baru yang memanggil `charge()` mentah berulang: service menyimpan percobaan dan memeriksa order yang sama setelah timeout.

Hasil yang diperiksa pada langkah ini baru `pending`, transaction ID, dan URL QRIS. Status itu belum memberikan izin membuka palang keluar.

### B5. Susun syarat lunas sebelum menulis pembaruan database

[Buka berkas lengkap](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Services/PaymentService.php).

Buka `PaymentService::applyVerified()`. Method ini menerima respons langsung dari Midtrans. Urutan pemeriksaannya adalah identitas order dan transaksi, nominal, IDR, jenis QRIS, merchant jika dikonfigurasi, status transaksi, serta fraud status jika tersedia.

Nominal API Midtrans berupa string desimal, misalnya `"1000.00"`. Firmware mengharapkan integer `1000` pada API Laravel. Karena itu, kode memeriksa bentuk nominal dahulu dan membandingkan bagian rupiahnya dengan tagihan. Jangan mengandalkan `(int)` untuk menerima semua bentuk angka: `"1000.99"` akan terpotong menjadi 1000 jika langsung dikonversi.

Setelah seluruh pemeriksaan lolos, bagian berikut menyiapkan perubahan lunas:

```php
if ($status === 'settlement') {
    $changes += [
        'status' => 'paid',
        'amount' => $locked->expected_amount,
        'paid_at' => now(),
    ];
}
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/10-php.txt)

Blok ini berada **di dalam transaksi database setelah penguncian baris**, bukan route yang menerima status dari browser. Baca `DB::transaction()` dan `lockForUpdate()` di sekelilingnya. Penguncian membuat pembaruan pada sesi yang sama diproses berurutan. Jika sesi sudah `paid` atau `closed`, method mengembalikannya tanpa menurunkan status.

Sebelum mencoba ESP32, jalankan tes otomatis dengan database tes terpisah. Periksa tes yang mengirim nominal 999, transaction ID berbeda, mata uang USD, dan payload webhook settlement ketika respons provider masih pending. Semua harus mempertahankan `amount` 0. Jalankan transaksi Sandbox seperti langkah 18 setelah tes lulus.

### B6. Gabungkan pemeriksaan pembayaran pada firmware

[Buka berkas lengkap](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking_qris/versi/05_lengkap.cpp).

Fungsi `createSession()` sudah menghasilkan `sessionId`. Wi-Fi, alamat API, serta tarif juga sudah disiapkan dalam `config.h`. Buka `versi/05_lengkap.cpp`, lalu baca `checkPayment()` dalam dua bagian.

Bagian pertama mengambil dan membaca respons:

```cpp
String reply;
int code = api("/api/sessions/" + sessionId, "", reply);
JsonDocument json;
if (code != 200 || deserializeJson(json, reply)) {
  return false;
}
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/11-cpp.txt)

Permintaan gagal atau JSON rusak menghasilkan `false`. Respons tersebut tidak boleh dianggap lunas. Pada implementasi lengkap, pesan Serial juga mencatat kegagalan agar penyebabnya dapat dilihat.

Bagian kedua mencocokkan seluruh field, lalu mengembalikan hasil pemeriksaannya:

```cpp
bool valid = json["id"].is<int>() &&
    String(json["id"].as<int>()) == sessionId &&
    json["device_id"] == DEVICE_ID && json["boot_id"] == bootId &&
    json["status"] == "paid" && json["amount"].is<int>() &&
    json["amount"].as<int>() == PRICE && json["currency"] == "IDR";
return valid;
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/12-cpp.txt)

Periksa semua operator `&&`: setiap syarat harus benar. `json["amount"].is<int>()` mencegah string `"1000"` diterima sebagai tipe yang sama dengan integer 1000 pada kontrak firmware. Perbandingan perangkat dan boot menolak pembayaran sesi lain walaupun nominalnya sama.

Terakhir, telusuri hasil `checkPayment()` ke `parking_logic.h`. Saat keadaan `WAIT_PAYMENT`, hasil lunas yang cocok mengizinkan transisi ke `EXITING`. Fungsi `paint()` baru menggerakkan servo berdasarkan keadaan tersebut. Inilah hubungan bertahap dari data provider, database, JSON, pemeriksaan firmware, lalu palang.

Jalankan urutan masuk, tunggu, bayar Sandbox, dan keluar pada langkah 20. Catat ID sesi serta order yang sama di semua bukti.

## Lampiran C. Pengujian tambahan dan webhook

### C1. Uji kondisi gagal

Untuk mengulang uji API demo, jalankan `python -m unittest discover -s tests -p test_server.py -v`
dari Terminal B pada folder `esp32-demo`. Tes itu membuat database sementara. Uji kelas
`Parking` dan `Button` tersedia di `praktik/esp32-demo/tests/README.md`.

Gunakan langkah berikut untuk backend Laravel.

Lakukan pengujian berikut pada sesi praktikum Laravel baru. Jangan mengedit baris aplikasi menjadi `paid` sebagai pengganti pembayaran provider.

| Kondisi | Hasil yang diharapkan |
|---|---|
| QRIS masih `pending` | Palang keluar tetap tertutup |
| Key kosong atau izin Core API kurang | Pesan konfigurasi/koneksi; tidak ada `paid` |
| Signature webhook palsu | HTTP 403, tanpa permintaan status ke provider |
| Nominal, mata uang, atau transaksi tidak cocok | Pembaruan lunas ditolak |
| Notifikasi diulang | Satu perubahan logis, tanpa jejak `settlement` ganda |
| Notifikasi terlambat setelah `closed` | Sesi tetap `closed` |
| Laravel berhenti saat menunggu bayar | ESP32 gagal membaca status; palang keluar tetap tertutup |
| Server berhenti saat close | Firmware menyimpan permintaan close yang tertunda dan mengulang setelah server kembali |
| Tagihan kedaluwarsa | Backend memberi `expired`; firmware tidak menganggapnya lunas |

Firmware ini merupakan prototipe satu area parkir. Firmware belum memulihkan sesi aktif setelah ESP32 dinyalakan ulang, belum menyediakan proses membuat ulang tagihan kedaluwarsa pada sesi yang sama, dan belum menangani refund setelah palang terbuka. Untuk mengulang latihan kedaluwarsa, akhiri simulasi latihan itu dan mulai sesi baru pada area kosong. Jangan memakai prosedur restart tersebut sebagai alur operasional parkir sungguhan.

Tes otomatis berada pada `tests/Feature/ParkingPaymentTest.php`. Tes memakai MySQL khusus `smart_parking_qris_test` dengan pengguna `parking_test`; pengaman menolak menjalankan reset migrasi pada database aplikasi. Buat database serta pengguna tes melalui phpMyAdmin seperti pada langkah 13, lalu salin `.env.example` menjadi `.env.testing`. Isi password lokal pengguna tes, ubah `APP_ENV=testing`, `DB_DATABASE=smart_parking_qris_test`, dan `DB_USERNAME=parking_test`. Sesuaikan port.

Jalankan pada Terminal C:

```powershell
php artisan key:generate --env=testing
php artisan test --compact
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/23-powershell.txt)

Tes ini memakai respons contoh dari `Http::fake()` supaya hasilnya bisa diulang. Uji pembayaran lewat simulator resmi dan uji gerakan palang ada di langkah 18 dan 20.

### C2. Kenali webhook Midtrans

**Webhook** adalah notifikasi HTTP yang dikirim Midtrans ke backend. Midtrans tidak dapat mengirim ke `localhost` pada laptop. Rute yang disiapkan paket adalah:

```text
POST /api/midtrans/notification
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/22-text.txt)

Untuk memakainya, sediakan alamat HTTPS publik yang meneruskan **rute webhook tersebut saja** ke Laravel. Jangan memublikasikan seluruh server praktikum atau phpMyAdmin melalui tunnel. API perangkat dan halaman lokal contoh ini belum memakai login untuk pengguna internet. Penyiapan hosting atau proxy publik merupakan tahap deployment terpisah; pengujian lokal memakai `parking:sync` atau `parking:watch`.

Pada konfigurasi Sandbox Midtrans, masukkan alamat HTTPS publik webhook ke pengaturan Payment Notification URL. Endpoint webhook tidak memakai Bearer token ESP32 atau login browser. Laravel memeriksa pengirim melalui signature dan konfirmasi status server.

Di `ParkingController::notification()`, baca urutan berikut:

1. Ambil payload JSON, lalu panggil `verifyNotification()`.
2. Gabungkan `order_id`, `status_code`, `gross_amount`, dan Signature Secret Key dengan urutan tersebut. Hitung SHA512 dari hasil gabungan, lalu cocokkan dengan `signature_key` melalui `hash_equals()`.
3. Cari sesi berdasarkan `order_id` yang tersimpan.
4. Panggil `sync()` untuk memeriksa langsung ke Midtrans. Field `transaction_status` dalam payload tidak dipakai sendirian untuk memberi status lunas.
5. Balas HTTP 200 setelah status yang sesuai berhasil diproses. Kegagalan provider menghasilkan respons gagal agar dapat diperiksa atau dicoba ulang.

Notifikasi bisa datang berulang atau terlambat. Penanganan idempotensi pada database mencegah sesi selesai terbuka kembali. Ikuti [pedoman webhook resmi](https://docs.midtrans.com/docs/https-notification-webhooks) untuk pengaturan produksi dan perilaku retry.

Untuk membuktikan webhook, catat notifikasi yang benar-benar mencapai URL publik, validasi signature, dan hasil pemeriksaan status. Tes HTTP dengan payload tiruan memeriksa logika penerima, tetapi belum membuktikan keterjangkauan webhook dari Midtrans.

### C3. Hasil pengujian penyusun

Pada 28 November 2026, ESP32 di Wokwi membuat sesi 3. Simulator resmi Midtrans menampilkan **PAID** untuk tagihan Rp1.000. Setelah `php artisan parking:sync 3`, Laravel memperoleh `settlement`. ESP32 mencetak `status=paid cocok=YA`, berpindah ke `KELUAR`, dan membuka servo ke 0°. Saat sensor kembali ke 100 cm, servo menutup ke 180° dan XAMPP mencatat `closed`.

Sakelar sementara pada GPIO 5 digunakan untuk dua masukan awal. Firmware membuka palang keluar otomatis setelah status berubah. Pengujian memakai pemeriksaan langsung ke Midtrans dari Laravel. Webhook publik belum diuji.

| Pemeriksaan | Hasil |
|---|---|
| Laravel dan XAMPP | PHP 8.2.12, Laravel 12.74.0, dan MariaDB 10.4.32 pada port 3306. Migrasi, API, halaman tagihan, dan penyimpanan sesi berhasil diperiksa. |
| Tes respons tiruan | 24 tes dan 162 asersi lulus pada MariaDB XAMPP 3306 dan MySQL Community 8.4.13 pada 3307. Tes mencakup penolakan pembayaran yang datanya berbeda serta sesi dan notifikasi berulang. |
| ESP32 | Tahap 4 dan 5 berhasil dikompilasi. Tahap 4 berulang kali menerima `HEALTH http=200 valid=YA` dari Laravel lokal. |
| Paket hasil ekstraksi | Build PlatformIO, `composer install` dari `composer.lock`, dan `route:list` berhasil pada jalur folder yang mengandung spasi. |
| Halaman Laravel | Daftar sesi dan pesan galat diperiksa pada lebar 320 dan 390 piksel. Tautan dapat difokuskan dengan Tab dan dibuka dengan Enter. |

Pada pengujian Sandbox, Laravel mencatat `pending`, `settlement`, dan `closed` untuk sesi yang sama. Bandingkan status pada Serial Monitor, phpMyAdmin, dan halaman sesi di langkah 20.

Pengujian demo mencatat dua siklus parkir sampai `closed`, termasuk pemulihan saat server kembali aktif.
Pada kedua percobaan, perangkat menerima
masukan masuk dan tutup melalui sakelar GPIO 5 saat pengujian penyusun. Diagram praktikum memakai tombol tekan.

## Lampiran D. Hubungan dengan Bab 7 dan rujukan

| Kode Bab 7 | Adaptasi |
|---|---|
| `Reading_distance` | Tahap 1; menambah timeout dan pemisahan nilai tidak valid |
| `Reading_Pushbutton_controlling_servo` | Tahap 2; posisi awal dan satu kejadian tombol, PWM bawaan Arduino ESP32 |
| `QRCode_OLED` | Tahap 3; QR dengan margin dan polaritas hitam di atas putih |
| `Reading_webhook_paypal` | Tahap 4 mengenalkan HTTP; tahap 5 membaca sesi lokal yang spesifik |
| `Rent_out_Parking_Complete` | Tahap 5; alur keadaan tanpa while menunggu tombol/mobil/pembayaran |

Saat memindahkan kode dari Arduino IDE, sertakan `Arduino.h` dan deklarasikan fungsi sebelum memanggilnya. [Konversi `.ino` ke `.cpp`](https://docs.platformio.org/en/latest/faq/ino-to-cpp.html).

Bab 7 ada pada halaman cetak 175–202. Lisensi kode ada di `LICENSE-Packt.txt`. [Kode asli Bab 7](https://github.com/PacktPublishing/Programming-ESP32-with-Arduino-IDE/tree/1925d9d2f2a28ef83f6106a406a0cd0949ed7e1b/chapter%207).
