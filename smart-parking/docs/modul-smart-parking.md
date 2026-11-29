# Smart Parking dari sensor hingga QRIS

Mulai dari satu petak parkir di Wokwi. Uji sensor, tombol, servo, dan OLED satu per satu sebelum menjalankan satu siklus parkir. Setelah itu, hubungkan ESP32 ke Laravel. Pada versi QRIS, dua sensor menghitung petak kosong dan satu sensor mengawasi palang bersama.

Ekstrak ZIP praktikum ke folder dengan jalur pendek, misalnya `C:\IoT` di Windows. Jalur yang terlalu panjang dapat menggagalkan build PlatformIO. Buka folder `smart-parking` hasil ekstraksi. Di dalamnya ada `docs` untuk PDF dan `praktik` untuk ketiga proyek. Rangkaian ESP32 diadaptasi dari Bab 7 buku *Hands-on ESP32 with Arduino IDE* karya Asim Zulfiqar.

| Bagian | Yang harus berhasil sebelum lanjut |
|---|---|
| [A. Prototipe di Wokwi](#a-prototipe-parkir-di-wokwi) | Setelah kendaraan keluar, server Python menutup sesi demo (`closed`). |
| [B. API Laravel](#b-pindahkan-api-ke-laravel) | Laravel menyimpan dan membaca sesi `pending` dari MySQL atau MariaDB. |
| [C. Palang dengan QRIS Sandbox](#c-hubungkan-pembayaran-ke-palang) | ESP32 membuka palang setelah Laravel memverifikasi pembayaran, lalu sesi tersimpan sebagai `closed`. |

Bagian A memakai VS Code, PlatformIO IDE, Wokwi Simulator, dan Python. Python menyimpan sesi demo ke berkas SQLite lokal sehingga tahap ini bisa dimulai sebelum MySQL tersedia. Siapkan PHP, Composer, serta MySQL atau MariaDB melalui XAMPP pada bagian B. Akun Midtrans Sandbox baru diperlukan pada bagian C. Tarif latihan Rp1.000 dibayar di simulator resmi Midtrans.

Klik **Kode online** untuk membuka cuplikan di GitHub, lalu pilih **Copy raw file** jika ingin menyalinnya. Kotak berlabel PowerShell dijalankan di terminal, SQL di tab SQL phpMyAdmin, dan contoh `.env` diedit di VS Code. Cuplikan C++, PHP, dan JSON dipakai untuk membaca kode. Berkas program lengkap sudah tersedia di folder `praktik`.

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

Pasang ekstensi **PlatformIO IDE** dan **Wokwi Simulator** di VS Code. Pastikan Python 3.10 atau versi yang lebih baru tersedia. Proyek sudah menetapkan platform `espressif32@6.12.0` dengan Arduino ESP32 2.0.17. Gunakan versi itu agar contoh tetap memakai API PWM yang sama.

| Tindakan | Aplikasi dan tempat |
|---|---|
| Menyunting C++, Python, atau konfigurasi | Editor VS Code pada berkas yang disebutkan |
| Menjalankan server demo | Terminal A di `praktik/esp32-demo`. Biarkan proses berjalan. |
| Memilih tahap atau menjalankan uji API demo | Terminal B di `praktik/esp32-demo` |
| Menjalankan `pio run` | **PlatformIO: New Terminal**, dari akar `esp32-demo` |
| Memulai simulasi | F1 > **Wokwi: Start Simulator**, sesudah Build berhasil |
| Mengubah jarak | Klik HC-SR04 di panel Wokwi, ubah kontrol **Distance** |
| Menandai lunas | Browser laptop, halaman server demo port 8765 |

Di VS Code, buka dua terminal melalui **Terminal > New Terminal**. Sebut terminal pertama **A** dan terminal kedua **B**. Di Windows, pilih profil PowerShell dan jalankan `Get-Location` untuk memastikan keduanya berada di `praktik/esp32-demo`. Cek Python dengan `python --version`. Jika komputer memakai `python3` atau `py -3`, pakai nama itu sebagai pengganti `python` di setiap perintah Python. Praktik Laravel menggunakan PowerShell dan XAMPP di Windows.

Untuk build dari VS Code, tekan F1 dan pilih **PlatformIO: Build**. Kalau terbiasa memakai terminal PlatformIO, jalankan `pio run`. Setiap kali mengganti program, hentikan Wokwi, simpan, build, lalu mulai simulator lagi.

Untuk mengaktifkan Wokwi di VS Code, tekan F1, pilih **Wokwi: Request a new License**, lalu ikuti petunjuk resmi yang terbuka di browser. Jika VS Code masuk **Restricted Mode**, periksa kode proyek dan gunakan **Workspace Trust** untuk folder praktik yang sedang dibuka.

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

Tombol memiliki dua pasang kaki yang tersambung internal. Hubungkan satu kaki dari kontak 1 dan satu kaki dari kontak 2. Pada demo bagian A, servo menerima perintah 90° untuk menutup (lengan mendatar) dan 180° untuk membuka (lengan terangkat).

Pada rangkaian demo, HC-SR04 dan servo berada di kiri ESP32. OLED, LED RGB, dan tombol biru berada di kanan. Ikuti kabel hingga ke pin yang tercantum di tabel. Satu `diagram.json` ini dipakai pada tahap 1 sampai 5. Saat berganti tahap, cukup ganti program dan lakukan build ulang.

![Rangkaian demo di Wokwi. Kabel sensor dan servo masuk dari kiri ESP32, sedangkan kabel OLED, LED RGB, dan tombol masuk dari kanan.](screenshots/00-rangkaian-demo.png)

Diagram ditujukan untuk Wokwi. Pada perangkat fisik, sesuaikan level ECHO 5 V ke input ESP32 3,3 V, siapkan suplai servo dengan GND bersama, dan perhatikan fungsi GPIO 2/5/12/15 saat boot. [HC-SR04](https://docs.wokwi.com/parts/wokwi-hc-sr04) · [Tombol](https://docs.wokwi.com/parts/wokwi-pushbutton) · [OLED](https://docs.wokwi.com/parts/board-ssd1306).

### 4. Tahap 1 · Ukur jarak dan baca LED RGB

[Buka program tahap 1](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/versi/01_jarak.cpp).

Di Terminal B yang berada di folder `esp32-demo`, aktifkan tahap 1.

```text
python pilih_tahap.py 1
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/01-text.txt)

Setelah skrip menyalin `versi/01_jarak.cpp` ke `src/main.cpp`, buka `src/main.cpp` dan cari `bacaJarak()`. Fungsi ini mengirim pulsa 10 mikrodetik lewat TRIG dan mengukur lama pulsa balik lewat ECHO. Kode mengubah durasi itu menjadi jarak dengan membaginya dengan 58,2. Jika ECHO tidak terbaca dalam 30.000 mikrodetik, fungsi mengembalikan `-1`.

Coba baca tiga baris awal dalam `loop()`. Baris pertama menghasilkan jarak. Baris kedua menyaring hasil timeout. Baris ketiga baru menentukan apakah slot terisi.

```cpp
int cm = bacaJarak();
bool valid = cm > 0;
bool occupied = valid && cm <= OCCUPIED_CM;
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/02-cpp.txt)

Saat `cm` bernilai `-1`, `valid` menjadi `false`. Dengan demikian, `occupied` juga `false` meskipun `-1` lebih kecil dari ambang.

`setup()` menyiapkan pin. Setelah itu `loop()` membaca jarak, membandingkannya dengan 15 cm, lalu memperbarui LED dan Serial Monitor. Build dan mulai Wokwi. Klik HC-SR04 dan coba **100 cm**, **10 cm**, lalu **25 cm**. Tunggu satu baris baru setiap kali menggeser **Distance**.

![Klik sensor berlabel SENSOR JARAK. Atur penggeser Distance ke 10 cm dan lihat perubahan pada Serial Monitor.](screenshots/01-atur-jarak.png)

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

Buka `versi/02_tombol_servo.cpp` di folder `praktik/esp32-demo`.

Hentikan Wokwi. Di Terminal B pada `praktik/esp32-demo`, jalankan `python pilih_tahap.py 2`. Pilih **PlatformIO: Build**, lalu **Wokwi: Start Simulator**. Di `src/main.cpp`, `setup()` memanggil `beginServo()` dari `include/servo_pwm.h`. Fungsi ini menyiapkan PWM 50 Hz dengan resolusi 12 bit di GPIO 14 dan mengatur posisi awal servo ke 90°.

Fungsi `servoAngle()` mengubah perintah 0 sampai 180° menjadi pulsa 544 sampai 2.400 mikrodetik. Pada frekuensi 50 Hz, satu periode berlangsung 20.000 mikrodetik. Kode membagi lebar pulsa dengan panjang periode, mengalikan hasilnya dengan 4.096 langkah PWM, lalu membulatkannya. Pada posisi tertutup (90°), pulsa 1.472 mikrodetik menghasilkan nilai PWM 301. Pada posisi terbuka (180°), pulsa 2.400 mikrodetik menghasilkan nilai PWM 492.

Serial Monitor menampilkan sudut yang diperintahkan program. Posisi lengan bergantung pada lebar pulsa dan orientasi servo. Amati lengan mendatar pada 90° dan terangkat pada 180°. Tahap 2 dan tahap 5 memakai kalibrasi yang sama. Untuk perangkat fisik, kalibrasikan lebar pulsa menurut spesifikasi servo. [Referensi pustaka Arduino Servo](https://github.com/arduino-libraries/Servo/blob/master/docs/api.md).

Buka kelas `Button` di `include/parking_logic.h`. `raw` menyimpan nilai pin terakhir dan `changed` mencatat kapan nilainya berubah. Kode menunggu 40 ms sebelum menganggap nilai baru stabil. Jeda ini disebut *debounce*. `pressed()` mengembalikan `true` sekali saat tombol berubah dari lepas menjadi ditekan.

Di `loop()`, simpan posisi palang pada `palangTerbuka`. Kata `static` membuat nilainya bertahan setiap kali `loop()` dijalankan. Mulai dari `false`, lalu balik nilainya saat `pressed()` melaporkan satu tekanan baru.

```cpp
static bool palangTerbuka = false;
if (button.pressed(millis(), digitalRead(BUTTON_PIN) == LOW)) {
  palangTerbuka = !palangTerbuka;
  servoAngle(palangTerbuka ? OPEN_ANGLE : CLOSED_ANGLE);
}
```

[Kode dalam paket](../cuplikan/dasar/03-cpp.txt)

Tahan tombol biru **MASUK/TUTUP** sekitar setengah detik, lalu lepas. Serial Monitor menampilkan `SERVO angle=180`. Ulangi untuk melihat `angle=90`. Untuk menahan tombol tanpa terus menekan mouse, tahan Ctrl saat mengeklik (Cmd di Mac), tunggu satu detik, lalu klik biasa untuk melepasnya. Periksa bahwa servo hanya bergerak sekali selama tombol ditahan. Cocokkan dua hasilnya dengan cuplikan Serial Monitor di bawah.

![Pada penekanan pertama, lengan terangkat. Serial menampilkan sudut 180° dan pulsa 2.400 mikrodetik.](screenshots/04-servo-terbuka.png)

![Pada penekanan kedua, lengan kembali mendatar. Serial menampilkan sudut 90° dan pulsa 1.472 mikrodetik.](screenshots/05-servo-tertutup.png)

### 6. Tahap 3 · Tampilkan QR pada OLED

[Buka program tahap 3](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/versi/03_oled_qr.cpp).

Hentikan simulator, lalu jalankan `python pilih_tahap.py 3` di Terminal B pada `praktik/esp32-demo`. Build dan mulai Wokwi lagi. Di `src/main.cpp`, `Wire.begin(21, 22)` mengatur pin SDA 21 dan SCL 22. `display.begin()` membuka koneksi ke OLED pada alamat I2C `0x3C`. Jika muncul pesan gagal, cocokkan kedua pin, alamat I2C, dan sambungan daya dengan diagram.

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

Kita akan mengecek koneksi dua kali. Pertama buka API demo dari browser di laptop. Setelah browser menerima respons, jalankan permintaan yang sama dari ESP32 di Wokwi.

Jalankan server dari Terminal A di folder `esp32-demo`. [Buka kode server demo](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/smart_parking/server/server_demo.py).

```text
python server/server_demo.py
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/dasar/05-text.txt)

Biarkan server Python menyala di Terminal A. Buka `http://localhost:8765/health` di browser laptop. Respons JSON harus memuat `status: ok` dan `mode: demo_local`. Jika Terminal A melaporkan port 8765 sudah dipakai, cek apakah server demo sebelumnya masih berjalan. Gunakan server demo yang sudah aktif jika responsnya sesuai.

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

Lanjutkan ke tahap 5 setelah Serial Monitor menampilkan `HEALTH http=200 valid=YA`. Jika kode HTTP negatif, pastikan `http://localhost:8765/health` berfungsi dari laptop dan ESP32 memakai `http://host.wokwi.internal:8765`. Jika HTTP 404, pastikan firmware meminta `/health`. Cek juga `include/secrets.h` jika pernah membuatnya untuk percobaan lain.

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
| KOSONG | 90°, tertutup | Tekan tombol; sesi API harus berhasil dibuat |
| MASUK | 180°, terbuka | Jarak valid ≤15 cm, lalu tekan tombol untuk menutup |
| TUNGGU_BAYAR | 90°, tertutup | API menyatakan sesi aktif paid dengan data yang cocok |
| KELUAR | 180°, terbuka | Jarak ≥20 cm terus-menerus selama dua detik |

Ambang 15 cm dan 20 cm berbeda agar batas masuk/keluar tidak mudah bolak-balik. Timeout sensor tidak dihitung sebagai kendaraan sudah keluar. Pemeriksaan ini masih satu slot, bukan sensor keselamatan jalur palang. Pemanggilan HTTP tetap dapat menunggu hingga timeout; sistem ini bukan pengendali dengan jaminan waktu nyata.

Kedua ambang berasal dari `OCCUPIED_CM` dan `CLEAR_CM` pada `include/config.h`. Pada tahap 5, RGB merah menyala sampai 15 cm, hijau mulai 20 cm, dan keduanya padam pada rentang di antaranya. Biru menunjukkan pembacaan tidak valid. Jika mengubah ambang, pertahankan `CLEAR_CM` lebih besar daripada `OCCUPIED_CM`, lalu Build ulang.

### 9. Jalankan satu siklus parkir

1. Pastikan Terminal A masih menjalankan server. Pada Terminal B pilih tahap 5, Build, dan Start Simulator. OLED menampilkan KOSONG dan lengan servo mendatar pada 90°. Tunggu ikon Wi-Fi aktif sebelum menekan tombol.
2. Tekan tombol sekitar setengah detik, lalu lepas dengan cara yang dipelajari pada tahap 2. Firmware membuat sesi API lalu membuka palang. Catat `SESI id=... URL=http://localhost:8765/p/...` pada Serial.
3. Ubah Distance HC-SR04 menjadi **10 cm** untuk mewakili mobil yang sudah di slot. Tekan dan lepas tombol lagi. Palang menutup; OLED menampilkan QR dan status menunggu pembayaran.
4. Buka URL sesi yang dicetak Serial pada browser **komputer yang menjalankan server**. Klik **Tandai lunas (simulasi)** dan pastikan halaman menunjukkan `paid`.
5. Tunggu polling sekitar dua detik ditambah waktu jaringan simulator. Serial harus menunjukkan kecocokan pembayaran dan transisi TUNGGU_BAYAR ke KELUAR. Lengan terangkat ke 180°.
6. Ubah Distance menjadi **100 cm**. Setelah pembacaan kosong stabil selama dua detik, palang menutup dan keadaan kembali KOSONG. Halaman sesi menjadi closed setelah penutupan diterima server; muat ulang halaman.
7. Ulangi siklus. ID sesi kedua harus berbeda. Status paid sesi lama tidak boleh membayar sesi baru.

Gunakan tombol biru **MASUK/TUTUP** pada diagram demo. Jika klik singkat tidak terbaca, tahan tombol sekitar setengah detik.

![Pada keadaan MASUK, Serial Monitor mencetak ID sesi dan URL lokal pada port 8765. Simpan ID ini untuk memeriksa penyimpanan SQLite.](screenshots/08-demo-kendaraan-masuk.png)

![Saat jarak terbaca 7 cm, LED menyala merah, OLED menampilkan QR, dan palang mendatar pada 90°. Status sesi masih pending.](screenshots/09-demo-menunggu-bayar.png)

![Serial menampilkan cocok=YA dan status KELUAR setelah pembayaran demo terverifikasi. Lengan terangkat pada 180°.](screenshots/10-demo-palang-keluar.png)

![Setelah area kosong, LED menyala hijau, palang kembali mendatar pada 90°, dan server menutup sesi.](screenshots/11-demo-sesi-ditutup.png)

QR di OLED berisi tautan sesi pada `localhost:8765`. Jika dipindai dengan kamera HP, `localhost` menunjuk ke HP itu sendiri. Untuk demo ini, buka tautan yang dicetak Serial Monitor di browser laptop.

### 10. Periksa penyimpanan dan kasus gagal

Server menggunakan **SQLite**, tanpa MySQL, Laravel, atau phpMyAdmin. Berkas `server/demo.sqlite` menyimpan tabel sessions dan events. Satu penandaan lunas menghasilkan satu event pay; pengulangan tidak menambah pembayaran kedua. Satu penutupan menghasilkan event close. Pada browser, buka `/` untuk memilih 20 sesi terbaru.

Catat nomor sesi yang ditutup pada langkah 9. Hentikan server Python dengan Ctrl+C di Terminal A, lalu jalankan lagi `python server/server_demo.py` pada folder yang sama. Di browser laptop, buka `http://localhost:8765/api/sessions/ID`. Ganti `ID` dengan nomor yang dicatat, misalnya `1`. Jika respons masih menunjukkan `closed`, data tetap tersimpan di SQLite setelah server dimulai ulang.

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
| Rangkaian dan penutupan palang | Satu sensor. Tekan tombol lagi saat mobil berada di area sensor untuk menutup palang masuk. | Dua sensor petak dan satu sensor palang. Saat kendaraan melintas, palang menutup otomatis setelah area di bawahnya kosong. |

Proyek QRIS sudah memakai alamat Laravel di `include/config.h`. QR di OLED berisi alamat halaman tiket di laptop. Buka halaman itu untuk membuat QRIS pembayaran.

Buka **praktik/laravel-qris** lewat **File > Open Folder**. Buat terminal PowerShell untuk Laravel di jendela ini. Label terminal di bawah berlaku mulai langkah 11. Gunakan **File > New Window** saat membuka firmware QRIS di langkah 19 agar terminal Laravel tetap berjalan.

| Tempat | Tugas |
|---|---|
| Terminal A · `laravel-qris` | Nyalakan server Laravel pada langkah 15 dan biarkan aktif. |
| Terminal C · `laravel-qris` | Instal dependensi, jalankan migrasi, dan uji API. Pertahankan terminal ini agar variabel seperti `$idUji` tetap tersedia. |
| Terminal B · `laravel-qris` | Opsional, untuk memantau beberapa sesi dengan `parking:watch`. |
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

Di Terminal C, jalankan `composer --version`. Jika nomor versi tampil, lanjutkan dengan `composer install`. Jika PowerShell tidak mengenali perintah itu, pasang Composer dengan installer resmi dan buka kembali terminal. Pilihan Composer lokal dijelaskan setelah kotak perintah. [Unduh Composer](https://getcomposer.org/download/).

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

Di praktikum ini, gunakan database bawaan XAMPP. Pada instalasi yang diuji, tombol **MySQL** menyalakan MariaDB. Laravel tetap memakai `DB_CONNECTION=mysql`. phpMyAdmin adalah halaman web untuk membuat database dan mengatur penggunanya. Port database biasanya 3306. Catat port yang tampil di XAMPP untuk diisikan ke `.env`.

Nyalakan Apache dan MySQL dari XAMPP, lalu buka phpMyAdmin di browser. Setelah itu, pilih salah satu cara membuat database dan pengguna. Ikuti langkah 3 sampai 6 untuk memakai menu atau jalankan perintah pada tab **SQL** di halaman utama phpMyAdmin.

1. Buka XAMPP Control Panel. Nyalakan **Apache** dan **MySQL**. Jika port bentrok, periksa informasi port sebelum mengubah konfigurasi.
2. Buka `http://localhost/phpmyadmin` di browser. Pastikan server yang dipilih merupakan server untuk praktikum.
3. Klik **New/Baru** pada panel kiri. Isi nama database `smart_parking_qris`.
4. Pilih kolasi `utf8mb4_unicode_ci`, lalu klik **Create/Buat**.
5. Buka **User accounts/Akun pengguna**, pilih **Add user account/Tambahkan akun pengguna**. Buat pengguna `parking_app` dengan host **Local/localhost** dan password yang dipilih sendiri.
6. Beri pengguna itu hak pada database `smart_parking_qris` saja. Jangan memilih seluruh hak global. Jika menu penambahan pengguna hanya menawarkan database dengan nama yang sama, simpan pengguna dahulu, lalu gunakan **Edit privileges > Database** untuk memilih `smart_parking_qris`.

![Di halaman Databases, isi smart_parking_qris dan pilih kolasi utf8mb4_unicode_ci sebelum mengeklik Create.](screenshots/33-phpmyadmin-buat-database.png)

Label menu dapat berubah menurut bahasa dan versi phpMyAdmin. Target pemeriksaannya tetap sama: database `smart_parking_qris` tersedia dan pengguna `parking_app` dapat mengakses database tersebut.

Untuk jalur SQL, jalankan perintah berikut satu kali dari tab **SQL** di phpMyAdmin. Ganti `GANTI_DENGAN_PASSWORD_LOKAL_ANDA` dengan password untuk pengguna `parking_app`. Simpan password itu untuk langkah 14.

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

Ganti nilai `DB_PASSWORD` pada contoh dengan password yang dibuat untuk `parking_app` di langkah 13. Gunakan port database yang tercatat di XAMPP. Simpan `.env` sebelum menjalankan perintah migrasi. [Buka konfigurasi contoh](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/.env.example).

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

Di Terminal C yang sama, buat sesi uji dengan perintah berikut. `$bootUji` membedakan percobaan baru dari yang sebelumnya. Blok ini juga menyimpan ID dari respons Laravel ke `$idUji`.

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

Catat nilai `id` dari respons dan biarkan Terminal C terbuka. Sesi baru punya `status: pending`, `amount: 0`, `expected_amount: 1000`, dan `currency: IDR`. `payment_status: not_created` berarti sesi sudah tercatat di database dan tagihan QRIS belum dibuat.

Baca kembali sesi, lalu kirim payload yang sama sekali lagi:

```powershell
Invoke-RestMethod "$api/api/sessions/$idUji"
Invoke-RestMethod "$api/api/sessions" @opsi -Body $body
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/11-powershell.txt)

ID sesi kedua harus sama. Perilaku ini disebut **idempotensi**: mengulang satu permintaan tidak membuat tagihan parkir baru. Pada tabel `parking_sessions`, harus ada satu baris untuk pasangan perangkat dan boot tersebut.

Di browser laptop, buka `http://localhost:8000` dan pilih **Sesi #...** dengan nomor yang sama seperti `$idUji`. Sebelum langkah 17, halaman itu menampilkan pesan **QRIS belum tersedia**.

Buka [ParkingController.php](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Http/Controllers/ParkingController.php) dan cari fungsi `create()`. Baca fungsi itu dalam urutan berikut.

1. Validasi `device_id` dan `boot_id`. Nominal serta status dari klien ditolak.
2. Cari pasangan identitas yang sudah ada melalui `firstOrCreate()`.
3. Tetapkan `expected_amount` dari konfigurasi dan buat `order_id` bila sesi baru.
4. Kembalikan `deviceResponse()` dari model. Field yang dibaca firmware tersedia sebagai JSON, tanpa key Midtrans.

Method `show()` hanya membaca MySQL. Karena itu, ESP32 yang polling setiap 2 detik tidak mengirim permintaan status ke Midtrans setiap 2 detik.

Di Terminal C, pakai variabel dari blok sebelumnya untuk mencoba menutup sesi yang masih menunggu pembayaran.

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

![Contoh daftar sesi Laravel dengan ID, status sesi, nominal, dan status Midtrans.](screenshots/13-laravel-daftar-sesi.png)

![Buka tabel parking_sessions melalui phpMyAdmin. Baris hasil POST masih berstatus pending dengan jumlah yang dibayar masih Rp0.](screenshots/14-phpmyadmin-sesi-pending.png)

## C. Hubungkan pembayaran ke palang

### 16. Siapkan akun Midtrans Sandbox

Buka Dashboard Sandbox langsung dari tautan berikut, lalu masuk dengan akun Midtrans. [Access Keys di Dashboard Sandbox](https://dashboard.sandbox.midtrans.com/settings/config_info).

1. Pastikan alamat browser memakai `dashboard.sandbox.midtrans.com`.
2. Buka **Settings > Access Keys**, lalu pilih tab **Payment**.
3. Pilih **Generate server key**, beri nama, lalu pilih izin **Core API > Write**.
4. Buka `praktik/laravel-qris/.env` di VS Code. Salin nilai Server Key Sandbox yang diawali `SB-Mid-server-` saat dashboard menampilkannya atau ambil dari berkas `.txt` yang sudah diunduh. Tempel nilainya setelah `MIDTRANS_SERVER_KEY=` dan simpan dengan Ctrl+S. Variabel `APP_KEY` dibuat oleh Laravel pada langkah 14.

Buka `.env` di `praktik/laravel-qris`. Tabel ini menunjukkan nama variabel yang dipakai Laravel.

| Pengaturan | Dipakai di mana? |
|---|---|
| Server Key Sandbox dengan izin Core API **Write** | `MIDTRANS_SERVER_KEY` di `.env`; mengizinkan backend membuat QRIS dan membaca transaksi |
| Signature Secret Key Sandbox | `MIDTRANS_SIGNATURE_SECRET`; memverifikasi notifikasi masuk |
| Merchant ID | `MIDTRANS_MERCHANT_ID`; memeriksa identitas merchant pada respons |
| Client Key | Tidak diperlukan karena contoh memakai Core API dari backend, tanpa Snap.js |

Simpan Server Key di `.env` lokal saat dashboard menampilkannya. Untuk mengikuti langkah 17 sampai 20, isi `MIDTRANS_SERVER_KEY`. Jika juga mengisi Merchant ID, Laravel akan mencocokkannya saat memeriksa transaksi. Signature Secret Key dipakai pada latihan webhook di Lampiran C. [Dokumentasi Access Keys Midtrans](https://docs.midtrans.com/docs/access-keys).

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

Di browser laptop, buka lagi **Sesi #...** dengan nomor yang dicatat di langkah 15. Klik **Buat tagihan QRIS** satu kali. Laravel mengirim permintaan HTTPS ke Midtrans Sandbox memakai Server Key dari `.env`.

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

Ada dua QR di latihan ini. **QR di OLED** berisi tautan sesi Laravel dan baru dipakai saat ESP32 menjalankan program lengkap. **QRIS di halaman Laravel** berasal dari Midtrans Sandbox. Pada langkah 18, gunakan kolom **URL gambar QRIS** dari halaman Laravel.

Jika server kehilangan koneksi saat membuat tagihan, hasilnya bisa belum pasti. `PaymentService::ensureCharge()` menyimpan percobaan serta mempertahankan `order_id`. Percobaan berikutnya memeriksa order yang sama dahulu. Jika order sudah ada tetapi URL QR tidak tersedia, aplikasi meminta pemeriksaan pada dashboard; aplikasi tidak membuat order lain untuk menutupi timeout.

Di dashboard Sandbox, cocokkan nomor order dengan database. Tagihan Rp1.000 harus masih `pending`. Jika halaman menampilkan HTTP 503, baca pesannya untuk menentukan apakah Server Key kosong, izin Core API kurang, atau koneksi HTTPS gagal.

![Contoh tagihan Rp1.000 yang sudah dibuat. Status Midtrans masih pending. URL disamarkan pada gambar.](screenshots/15-laravel-tagihan-sandbox.png)

### 18. Selesaikan pembayaran pada simulator resmi

Pakai sesi uji dari Terminal C yang sudah dibuatkan tagihan di langkah 17. Biarkan Terminal A menjalankan Laravel.

Di browser, ikuti urutan ini.

1. Di browser laptop, buka halaman sesi Laravel. Cocokkan nomor sesi dan tarif Rp1.000. Klik **Salin URL** di bagian **Tagihan QRIS**. Jika tombol tidak tersedia, pilih dan salin isi kolom **URL gambar QRIS**. Alamat HTTPS yang benar diawali `https://api.sandbox.midtrans.com/`.
2. Klik **Buka simulator QRIS**. Tempel URL tadi ke **QR Code Image Url**, lalu klik **Scan QR**. [Simulator QRIS Midtrans Sandbox](https://simulator.sandbox.midtrans.com/v2/qris/index).
3. Pada halaman berikutnya, pilih **GoPay** di **Issuer** dan klik **Pay**. Tunggu sampai status **PAID** tampil.
4. Kembali ke halaman sesi Laravel dan tunggu status **Lunas**. Selama halaman terbuka, Laravel memeriksa status Midtrans setiap 10 detik.

**Jika memakai HP.** Halaman Laravel praktikum dibuka di laptop yang menjalankan server. Salin URL gambar QRIS dari halaman itu ke browser HP, lalu tempel di kolom **QR Code Image Url** pada situs simulator. Tombol **Scan QR** membaca gambar dari URL tanpa membuka kamera. Bayar di simulator. Midtrans memperingatkan agar QRIS Sandbox tidak dibayar lewat aplikasi bank atau dompet digital karena dana bisa masuk ke lingkungan transaksi sungguhan. [Panduan pembayaran Sandbox](https://docs.midtrans.com/docs/testing-payment-on-sandbox).

![Tempel URL gambar QRIS dari halaman Laravel ke kolom QR Code Image Url, lalu klik Scan QR.](screenshots/29-qris-scan-url.png)

Pemeriksaan di Terminal C bersifat opsional. Gunakan perintah berikut jika ingin memeriksa ulang status langsung dari Laravel. `$idUji` adalah variabel dari langkah 15. Jika membuka terminal baru, siapkan kembali PHP seperti langkah 12 dan masukkan nomor sesi sebagai argumen, misalnya `php artisan parking:sync 1` untuk sesi 1.

```powershell
php artisan parking:sync $idUji
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/16-powershell.txt)

Terminal menampilkan `paid`, `Midtrans: settlement`, dan `amount: 1000` setelah verifikasi berhasil. Jika baru saja memeriksa tagihan, tunggu 10 detik sebelum mencoba lagi. Saat pemeriksaan otomatis gagal atau JavaScript dimatikan, klik **Periksa ke Midtrans** pada halaman tagihan.

Kalau ada beberapa sesi yang perlu dipantau, jalankan `parking:watch` di Terminal B. Program ini membuat tagihan yang belum ada dan mengecek status setiap 10 detik. Untuk satu sesi, halaman tagihan sudah menjalankan pemeriksaan berkala. Tekan Ctrl+C untuk menghentikan `parking:watch`.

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

Biarkan Laravel di Terminal A dan database XAMPP tetap berjalan. Di VS Code pilih **File > New Window**, lalu buka **praktik/esp32-qris** di jendela baru. Buat PowerShell di folder firmware itu dan gunakan sebagai Terminal D.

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

Buka `versi/05_lengkap.cpp` di folder `praktik/esp32-qris`.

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

`parking_logic.h` mengatur kapan palang bergerak. Palang menutup setelah sensor di pintu mendeteksi kendaraan, lalu mendapat dua bacaan kosong berturut-turut. Bacaan gagal menghentikan hitungan. Aturan ini berlaku saat masuk dan keluar. Palang keluar membuka setelah `checkPayment()` menerima status lunas untuk sesi aktif.

Ada tiga HC-SR04. Klik sensor yang sesuai sebelum menggeser **Distance** di Wokwi.

| Label pada diagram | TRIG / ECHO | Fungsi |
|---|---|---|
| **SENSOR PALANG** | 13 / 12 | Mendeteksi mobil yang mendekati dan melewati pintu |
| **PETAK 1** | 26 / 25 | Menghitung ketersediaan petak pertama |
| **PETAK 2** | 33 / 32 | Menghitung ketersediaan petak kedua |

Atur **10 cm** untuk mewakili mobil dekat sensor dan **100 cm** untuk area kosong. Bacaan sampai 15 cm dianggap terisi. Bacaan minimal 20 cm dianggap kosong. Pada 16–19 cm, pembacaan mempertahankan keadaan terakhir. OLED menampilkan jumlah petak kosong dari kedua sensor petak, termasuk ketika tiket QR tampil. Tanda `?` muncul jika ada petak yang belum mendapat bacaan pasti.

![Rangkaian aktif di Wokwi dengan sensor palang, dua sensor petak, tombol MASUK, dan batang palang tertutup.](screenshots/25-qris-tiga-sensor.png)

Perhatikan batang merah-putih bertanda **PALANG PARKIR**. Posisi tutup mendatar dan posisi buka tegak. Di `include/gate_servo.h`, program mengubah sudut 2° setiap 30 milidetik, sehingga gerakan penuh berlangsung sekitar 1,4 detik. Model palang Wokwi membaca PWM pada GPIO 14. Komponen model dan berkas WASM sudah tersedia dalam proyek.

![Tiga posisi batang palang yang dihasilkan model Wokwi saat menerima sinyal PWM.](screenshots/24-model-palang.png)

Setelah build selesai, mulai Wokwi. Catat nomor baru dari baris `SESI id=...` saat kendaraan masuk. Seluruh tindakan pada langkah 20 memakai sesi dari ESP32 ini. Nomor sesi uji dari Terminal C pada langkah 15 hanya digunakan untuk latihan pembayaran sebelumnya.

**Masuk dan parkir.**

| Langkah | Tindakan | Hasil yang harus terlihat |
|---|---|---|
| 1 | Atur ketiga sensor ke 100 cm. | Palang tertutup dan OLED menampilkan `Slot kosong: 2/2`. |
| 2 | Atur **SENSOR PALANG** ke 10 cm. Tekan **MASUK** sekitar setengah detik, lalu lepas. | Serial mencetak ID sesi baru dan palang membuka. |
| 3 | Setelah palang terbuka penuh, kembalikan **SENSOR PALANG** ke 100 cm. | Palang menutup otomatis dan OLED menampilkan tiket parkir. |
| 4 | Atur **PETAK 1** ke 10 cm. Uji juga **PETAK 2** pada 10 cm, lalu kembalikan ke 100 cm. | Jumlah petak kosong berubah dari dua ke satu, ke nol, lalu kembali ke satu. |

![Saat GPIO 5 menerima sinyal masuk dan sensor membaca 10 cm, palang membuka. Serial Monitor menampilkan URL sesi.](screenshots/27-qris-masuk.png)

![Tiket di OLED dan log sesi yang sama. Saat kendaraan telah lewat, palang menutup dan status pembayaran masih pending.](screenshots/28-qris-tiket.png)

![Dua cuplikan Serial Monitor saat kapasitas berubah dari 2/2 menjadi 1/2, lalu 0/2.](screenshots/26-qris-petak.png)

**Bayar dan keluar.** Gunakan ID sesi dari Serial Monitor untuk membuka tagihan di browser laptop. Biarkan Terminal A menjalankan Laravel. Tidak perlu menekan tombol **MASUK** untuk keluar.

| Urutan | Tindakan | Hasil yang terlihat |
|---|---|---|
| 5 | Kembalikan **PETAK 1** ke 100 cm, lalu atur **SENSOR PALANG** ke 10 cm. | Mobil meninggalkan petak dan tiba di pintu. OLED menampilkan dua petak kosong. |
| 6 | Buka tautan sesi dari Serial Monitor, klik **Buat tagihan QRIS**, lalu bayar di simulator seperti langkah 18. Kembali ke halaman tagihan. | Laravel menampilkan **Lunas** dan Serial mencetak `cocok=YA`. Palang membuka otomatis. |
| 7 | Setelah palang terbuka penuh, kembalikan **SENSOR PALANG** ke 100 cm. | Palang menutup otomatis. Setelah gerakan selesai, Laravel mencatat `closed`. |

Jika klik singkat belum terbaca saat masuk, klik area kosong diagram, lalu tahan tombol **B** di keyboard sekitar setengah detik.

![Serial Monitor mencatat cocok=YA untuk sesi 14. Palang terbuka saat firmware masuk ke keadaan KELUAR.](screenshots/30-qris-keluar.png)

Jika simulator Midtrans menampilkan **PAID** tetapi palang masih tertutup, cocokkan nomor pada halaman tagihan dengan `BAYAR id=...` di Serial Monitor. Buka kembali halaman dengan ID dari Serial Monitor dan periksa status pembayaran di situ.

![Wokwi mencatat KELUAR → KOSONG dan sesi ditutup setelah area kembali kosong.](screenshots/31-qris-sesi-ditutup.png)

Setelah Serial Monitor menampilkan `SESI ditutup`, buka `http://localhost/phpmyadmin` di laptop. Pilih database `smart_parking_qris` lalu buka tab **SQL**. Jalankan perintah berikut dan cari baris dengan ID dari ESP32.

```sql
SELECT id, device_id, boot_id, status, expected_amount,
       amount, currency, order_id, payment_status, paid_at, closed_at
FROM parking_sessions
ORDER BY id DESC LIMIT 10;
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/qris/21-sql.txt)

Sesi ESP32 yang baru diuji harus `closed`, `amount = 1000`, `currency = IDR`, dan `payment_status = settlement`. Cocokkan order dengan dashboard Midtrans. Query ini hanya membaca data.

Tangkapan layar phpMyAdmin memakai contoh sesi 3 untuk menunjukkan letak kolom pada hasil query. Saat praktik, cari ID yang tampil pada Serial Monitor Anda.

![Setelah sensor membaca area kosong, sesi 3 tercatat closed di XAMPP dengan amount 1000, mata uang IDR, dan status Midtrans settlement.](screenshots/22-phpmyadmin-sesi-closed.png)

![Halaman tagihan sesi 14 menampilkan Selesai, settlement, dan nominal Rp1.000 yang sudah terverifikasi.](screenshots/32-laravel-selesai.png)

### 21. Kumpulkan bukti dari kedua percobaan

Gunakan satu tabel untuk mencatat hasil demo dan Sandbox. Untuk masing-masing percobaan, simpan ID sesi, tangkapan layar saat `TUNGGU_BAYAR` dan `KELUAR`, serta status `closed`. Sertakan pembacaan 10 cm saat slot terisi, 100 cm saat kosong, dan sudut palang yang terlihat pada Serial Monitor.

Pada baris demo, tunjukkan bahwa sesi masih terbaca dari SQLite setelah server Python dimulai ulang. Pada baris Sandbox, catat order Midtrans, status `settlement`, nominal Rp1.000, metode pemeriksaan seperti `parking:sync`, dan hasil query MySQL atau MariaDB. Cocokkan ID sesi ESP32 di Serial Monitor, API, dan database. Jika menguji webhook, catat hasilnya sendiri. Hindari menampilkan nilai dari `.env` atau header Authorization pada laporan.

Pilih satu kondisi gagal dari [Lampiran C](#lampiran-c-pengujian-tambahan-dan-webhook). Catat tindakan yang dicoba, status atau gerakan palang yang terlihat, dan cara mengulang uji setelah kondisi pulih.

## Lampiran A. Uji API demo dari PowerShell

Jalankan seluruh kotak PowerShell berikut secara berurutan di Terminal B pada `praktik/esp32-demo`. Biarkan Terminal A di folder yang sama menjalankan `python server/server_demo.py`. Kotak pertama menyiapkan alamat server. Kotak kedua menyimpan ID yang dipakai kotak berikutnya.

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

Pakai B1 sampai B6 untuk membaca dan mencoba bagian-bagian kode secara bertahap. Rujuk berkas lengkap di tabel saat perlu melihat letak setiap cuplikan.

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

Mulai setelah PHP dan database siap pada langkah 12 sampai 14. Untuk mencoba perubahan, salin `praktik/laravel-qris` ke folder lain dan gunakan database latihan tersendiri. Hentikan server Laravel yang sedang memakai port 8000 sebelum menjalankan salinan. Baca B1 dan B2 berurutan karena keduanya mengubah fungsi `create()` yang sama.

### B1. Terima dua identitas sebelum menyimpan sesi

[Buka berkas lengkap](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/parking_qris_laravel/app/Http/Controllers/ParkingController.php).

Di salinan Laravel, buka `app/Http/Controllers/ParkingController.php`. Cari `create(Request $request)`. Periksa deklarasi `use` berikut di atas kelas `ParkingController`. Tambahkan hanya deklarasi yang belum ada.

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

Di salinan latihan, ganti isi `create()` sementara dengan blok validasi di atas dan baris berikut. Posisi `return` tepat setelah deklarasi `$input`.

```php
return response()->json($input);
```

[Kode online](https://github.com/akhiyarwaladi/mk38-iot-lab/blob/8e3c582bfe81d05e0b42f9c8bebdd78209976297/smart-parking/cuplikan/latihan/03-php.txt)

Kirim permintaan POST seperti langkah 15. Respons sementara memuat `device_id` dan `boot_id` saja. Untuk melihat HTTP 422, sisipkan `status = "paid"` pada objek PowerShell sebelum `ConvertTo-Json`, lalu kirim permintaan lagi. Hapus properti itu dari data uji dan hapus `return` sementara di PHP sebelum lanjut ke B2.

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

`refresh()` membaca kembali isi baris dari database. Sesi baru punya status `pending` dan nominal 0. Respons HTTP 201 berarti sesi baru dibuat. HTTP 200 berarti Laravel menemukan sesi yang sudah ada. `deviceResponse()` memilih kolom yang dikirim sebagai JSON.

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

`order_id` berasal dari sesi yang dibuat pada B2. `expected_amount` berasal dari konfigurasi tarif. `charge()` memasukkan keduanya bersama `item_details` dan `acquirer` saat membentuk permintaan ke Midtrans.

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

Tabel berikut berisi contoh yang bisa diuji pada sesi Laravel baru. Kasus signature, respons Midtrans yang tidak cocok, dan notifikasi berulang ada di tes otomatis. Untuk mengamati palang, uji sesi `pending` langsung di Wokwi.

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

Tes otomatis ada di `praktik/laravel-qris/tests/Feature/ParkingPaymentTest.php`. Buat database `smart_parking_qris_test` dan pengguna `parking_test` melalui phpMyAdmin seperti pada langkah 13. Beri pengguna akses ke database tes itu. Di `praktik/laravel-qris`, salin `.env.example` menjadi `.env.testing`. Isi `APP_ENV=testing`, `DB_DATABASE=smart_parking_qris_test`, `DB_USERNAME=parking_test`, `DB_PASSWORD` milik pengguna tes, dan port database yang digunakan.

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

Webhook adalah latihan tambahan. Langkah 18 dan 20 sudah memakai `parking:sync` untuk mengambil status dari Midtrans. Untuk mencoba webhook, siapkan endpoint HTTPS yang dapat dijangkau Midtrans dan teruskan hanya rute notifikasi tersebut. Jaga phpMyAdmin dan halaman sesi praktikum tetap lokal.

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

Pada uji sesi 13, sensor palang membaca 10 cm saat mobil mendekat. Palang masuk menutup saat jarak kembali ke 98 cm. Setelah tagihan Rp1.000 terverifikasi, palang keluar membuka dan menunggu mobil mendekat. Palang menutup lagi setelah jarak berubah dari 10 cm ke 98 cm. MariaDB mencatat `closed` dan `settlement`.

Pada uji QRIS sesi 14, di Wokwi terlihat `paid` dan `cocok=YA` sebelum palang membuka. Setelah sensor palang membaca area kosong, Serial Monitor mencatat `SESI ditutup` dan API Laravel mengembalikan `closed`, `settlement`, 1000, serta IDR untuk sesi yang sama. Pada uji kapasitas, jumlah petak kosong turun dari dua menjadi satu dan nol saat kedua petak diisi.

Beberapa uji memakai sakelar sementara pada GPIO 5 untuk menahan sinyal tombol. Gunakan tombol biru **MASUK** pada diagram QRIS. Laravel memperoleh hasil pembayaran melalui pemeriksaan dari halaman tagihan.

| Pemeriksaan | Hasil |
|---|---|
| Laravel dan XAMPP | PHP 8.2.12, Laravel 12.74.0, dan MariaDB 10.4.32 pada port 3306. Migrasi, API, halaman tagihan, dan penyimpanan sesi berhasil diperiksa. |
| Tes respons tiruan | 25 tes dan 179 asersi lulus pada MariaDB XAMPP. Tes mencakup pemeriksaan status dari halaman tagihan, pembayaran dengan data berbeda, serta sesi dan notifikasi berulang. |
| ESP32 | Tahap 4 dan 5 berhasil dikompilasi. Tahap 4 berulang kali menerima `HEALTH http=200 valid=YA` dari Laravel lokal. |
| Paket hasil ekstraksi | Build PlatformIO, `composer install` dari `composer.lock`, dan `route:list` berhasil pada jalur folder pendek yang mengandung spasi. |
| Halaman Laravel | Daftar, tiket, galat, dan status selesai diperiksa pada lebar 320 sampai 1.366 piksel. Uji browser juga memeriksa tombol Salin URL, rincian transaksi dengan keyboard, serta pembaruan status. |

Pada pengujian Sandbox, Laravel mencatat `pending`, `settlement`, dan `closed` untuk sesi yang sama. Bandingkan status pada Serial Monitor, phpMyAdmin, dan halaman sesi di langkah 20.

Pada uji ulang dengan rangkaian demo ini, LED berubah mengikuti sensor. Servo tahap 2 bergerak dari 90° ke 180° dan kembali ke 90°, tahap 3 menampilkan QR, dan tahap 4 mendapat HTTP 200. Tahap 5 menyelesaikan satu sesi dari masuk hingga server SQLite mencatat `closed`.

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
