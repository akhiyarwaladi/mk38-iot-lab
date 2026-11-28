# Pertemuan 14 — Gateway MQTT dan antrean SQLite

[Unduh modul PDF](modul.pdf).

Gateway menerima telemetri dari broker MQTT lokal, menyimpannya di SQLite, lalu mengirimkannya ke broker tujuan. Saat broker tujuan berhenti, data menunggu di SQLite dan terkirim lagi setelah koneksi pulih.

Buka folder ini di Visual Studio Code dan mulai dari [panduan praktik](TAHAPAN.md). Empat tahap utama dapat dijalankan di Windows dengan Python dan dua broker Mosquitto lokal. `kirim_sensor.py` menyediakan data contoh untuk melihat alur pesan sebelum menghubungkan ESP32 di Wokwi. Modul PDF menjelaskan pemasangan gateway pada Raspberry Pi dan penggunaan broker publik sebagai latihan lanjutan.

Simpan bukti bahwa setidaknya dua pesan tetap menunggu setelah gateway dijalankan ulang, lalu cocokkan `event_id` yang diterima broker tujuan setelah koneksi pulih. Untuk mengolah hasil uji proyek, buka [latihan penghitungan metrik](proyek/README.md).
