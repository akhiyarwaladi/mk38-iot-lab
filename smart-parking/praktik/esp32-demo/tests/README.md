# Uji tambahan ESP32 dan API demo

Dari terminal di akar proyek, jalankan `python -m unittest discover -s tests -p test_server.py -v`. Uji HTTP ini memakai database sementara.

Untuk menguji kelas `Parking` dan `Button`, jalankan `python pilih_tahap.py uji-logika`, kompilasi dengan PlatformIO, lalu mulai simulator Wokwi. Cari `LOGIC_SELFTEST` dengan `failures=0` pada Serial Monitor. Setelah selesai, pilih kembali program utama dengan `python pilih_tahap.py 5` dan kompilasi ulang.

Pengujian GPIO dengan sakelar memakai [diagram uji](diagram-uji-gpio5.json). Simpan salinan `diagram.json`, hentikan simulator, lalu salin diagram uji ke `diagram.json`. Pilih tahap 2 dan kompilasi ulang. Tarik sakelar ke kiri untuk memberi masukan LOW dan periksa servo hanya bergerak sekali selama ditahan. Geser ke kanan untuk melepas. Pulihkan diagram dan program utama setelah uji.
