# Uji tambahan ESP32 dan API demo

Dari terminal di akar proyek, jalankan `python -m unittest discover -s tests -p test_server.py -v`. Uji HTTP ini memakai database sementara.

Untuk menguji kelas `Parking` dan `Button`, jalankan `python pilih_tahap.py uji-logika`, kompilasi dengan PlatformIO, lalu mulai simulator Wokwi. Cari `LOGIC_SELFTEST` dengan `failures=0` pada Serial Monitor. Setelah selesai, pilih kembali program utama dengan `python pilih_tahap.py 5` dan kompilasi ulang.

Uji servo dengan rangkaian utama. Jalankan tahap 2. Lengan mulai mendatar dan Serial Monitor menampilkan `SERVO angle=90 pulse_us=1472`. Tahan tombol biru **MASUK / TUTUP** sekitar setengah detik, lalu lepas. Lengan terangkat dan Serial menampilkan `SERVO angle=180 pulse_us=2400` satu kali. Tekan dan lepas lagi. Lengan kembali mendatar pada 90°.
