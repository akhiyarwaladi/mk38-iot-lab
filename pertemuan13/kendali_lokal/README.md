# Kendali lokal dengan dua ambang

Latihan LED sebagai indikator, memakai DHT22 GPIO 15 dan LED aktif HIGH GPIO 23. Tidak ada koneksi Wi-Fi atau MQTT pada proyek ini. Buka folder ini di VS Code, jalankan `pio run`, lalu `Wokwi: Start Simulator`.

1. Baca tabel transisi pada pertemuan 12 dan `include/aturan.h`.
2. Periksa pesan `UJI ATURAN 10/10 LULUS; GPIO=LOW` saat boot. Pemeriksaan menguji batas, keadaan sebelumnya, NaN, rentang sensor, serta baca GPIO.
3. Klik DHT22 dan atur suhu ke 27 °C. Pastikan LED mati. Atur ke 30 °C dan periksa bahwa LED menyala. Turunkan ke 29 °C dan pastikan LED tetap menyala. Turunkan lagi ke 28 °C dan periksa bahwa LED padam. Untuk mencapai angka tepat, pilih penggeser suhu lalu gunakan tombol panah kiri atau kanan. Tunggu baris suhu baru sebelum beralih.
4. Cocokkan nilai Serial dan LED. Simpan tangkapan layar serta versi firmware.
5. Baru setelah hasilnya cocok, rancang penggabungan dengan komunikasi. Pembacaan/keputusan lokal tidak boleh terlewati hanya karena loop jaringan keluar saat Wi-Fi putus. Tentukan prioritas manual/otomatis sebelum menggabungkan tombol.

Jika sensor gagal, contoh ini memadamkan LED. Ulangi pengujian setelah menggabungkan kendali lokal dengan MQTT.

### Amati batas untuk mematikan LED

Setelah LED menyala pada 30 °C, turunkan suhu ke 29 °C. LED tetap menyala. Turunkan lagi ke 28 °C. LED padam.

![LED tetap menyala pada 29 °C setelah melewati ambang nyala](../bukti/03-led-tetap-nyala-29.png)

![LED padam pada ambang 28 °C](../bukti/04-led-mati-28.png)
