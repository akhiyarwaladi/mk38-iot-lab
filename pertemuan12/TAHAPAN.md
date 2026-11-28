# Tahapan desain pertemuan 12

Jalankan pemeriksaan berikut dari rangkaian menuju kotak perangkat. Simpan satu versi berkas ketika hasil tahap cocok dengan acuan.

## 1. Susun koneksi di Fritzing

Buka Fritzing dan pilih **File > Open** untuk melihat `rangkaian/acuan_logika.fzz`. Klik **Schematic** untuk membaca jalur sinyal, lalu pilih **Breadboard** untuk membandingkan koneksi. Acuan memakai simbol fungsional. Buat proyek baru untuk varian board dan komponen fisik kelompok.

![Tangkapan layar Fritzing saat tab Schematic dipilih dan tab Breadboard terlihat di sebelah kiri](bukti/01-fritzing-schematic.jpg)

Buka `rangkaian/pinmap.csv`. Satu net adalah sekelompok kaki komponen yang terhubung secara listrik. Susun sambungan kelompok dari catu daya sampai LED.

1. Letakkan ESP32, DHT22, resistor 10 kΩ, resistor 220 Ω, dan LED tanpa kabel. Simpan sebagai `v01.fzz`.
2. Hubungkan **3V3** ESP32 ke VCC DHT22 dan kaki 1 resistor pull-up. Hubungkan GND ESP32 ke GND DHT22 dan katoda LED. Simpan `v02.fzz`.
3. Hubungkan GPIO 15, pin DATA DHT22, dan kaki 2 resistor pull-up. Pin DATA diberi label `SDA` pada Wokwi. Biarkan pin NC pada DHT22 empat kaki kosong. Simpan `v03.fzz`.
4. Hubungkan GPIO 23 ke kaki 1 resistor 220 Ω dan kaki 2 resistor ke anoda LED. Simpan `v04.fzz`.
5. Rapikan jalur di tab **Schematic**, lalu periksa kembali tabel pin. Pilih **File > Export** pada masing-masing tampilan. Simpan dua berkas dengan nama yang membedakan **Breadboard** dan **Schematic**. [Panduan ekspor Fritzing](https://fritzing.org/learning/tutorials/building-circuit)

Di PowerShell pada folder `pertemuan12`, jalankan `python cek_desain.py`. Untuk menguji perilaku firmware, buka proyek ESP32 pertemuan 11 di VS Code dan pakai Wokwi.

## 2. Bentuk kotak di OpenSCAD

Buka satu berkas dari `enclosure/tahapan` melalui **File > Open**. Tekan F5 untuk memperbarui pratinjau. Pilih **View > View All** jika objek terpotong.

| Berkas yang dibuka | Yang ditambahkan | Yang diperiksa |
|---|---|---|
| `01_balok.scad` | Balok luar. | Panjang 110 mm, lebar 80 mm, tinggi 35 mm. |
| `02_rongga.scad` | `difference()` mengurangi balok pemotong di dalam badan. | Rongga terbuka dengan dasar dan dinding 2 mm. |
| `03_usb.scad` | Balok pemotong kedua menembus salah satu dinding. | Bukaan USB terlihat dan dimensi luar tetap sama. |

![Tangkapan layar OpenSCAD pada tahap 03_usb.scad dengan rongga dan bukaan USB](bukti/02-openscad-bukaan-usb.jpg)

## 3. Periksa rakitan dan ekspor dua bagian

1. Buka `enclosure/enclosure.scad`. Atur `part = "assembly"` dan tekan F5. Periksa letak tutup, bukaan USB, serta empat dudukan sekrup penutup.
2. Ubah `part` ke `"base"`, tekan F6, lalu pilih **File > Export > Export as STL**. Simpan `base.stl` pada folder hasil kelompok.
3. Ulangi dengan `part = "lid"` dan simpan `lid.stl`. Pada file contoh, base setinggi 35 mm dan lid setinggi 5 mm dalam orientasi cetak. Bibir 3 mm masuk ke base saat pemasangan, sehingga tinggi rakitan 37 mm.
4. Impor STL ke slicer dengan satuan mm. Cocokkan ukuran dan jarak bebas setiap bagian dengan `template/ukuran_komponen.csv`. Periksa ulang bukaan dan jalur kabel sebelum mencetak. [Panduan ekspor STL OpenSCAD](https://files.openscad.org/documentation/manual/OpenSCAD_User_Manual.pdf)
