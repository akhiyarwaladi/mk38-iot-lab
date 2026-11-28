# Pertemuan 12 · Desain rangkaian dan kotak perangkat

[Unduh modul PDF](modul.pdf).

Siapkan arsitektur, pin map, dan rancangan kotak perangkat untuk laporan kemajuan 1. Gunakan contoh pemantauan ruangan dari pertemuan 11 dan sesuaikan desain dengan komponen kelompok.

## Siapkan alat dan berkas

| Alat | Berkas yang dibuka | Keluaran |
|---|---|---|
| diagrams.net | `desain/arsitektur.drawio` | Diagram arsitektur kelompok. |
| Fritzing | `rangkaian/acuan_logika.fzz` | Acuan untuk membuat dua tampilan rangkaian kelompok. |
| OpenSCAD | `enclosure/tahapan/01_balok.scad` | Model dasar. Ikuti tahap sampai base dan lid siap diekspor. |
| PowerShell di folder `pertemuan12` | `cek_desain.py` | Perbandingan lima jalur listrik pada berkas contoh. |

Mulai dari [tahapan desain](TAHAPAN.md). Simpan perubahan kelompok pada salinan proyek agar acuan tetap tersedia untuk dibandingkan.

## Catat rancangan kelompok

1. Buka `desain/arsitektur.drawio`. Tandai letak firmware, broker MQTT, dashboard, dan database. Beri nama jalur untuk data sensor dan perintah LED. Cocokkan dengan `desain/interface.json` dan tentukan satu topic root kelompok.
2. Isi varian, jumlah, dan peran komponen pada daftar komponen (BOM) kelompok. Gunakan `desain/bom_contoh.csv` sebagai format. Catat ukuran dan ruang gerak kabel di `template/ukuran_komponen.csv`. Gunakan ukuran hasil pengukuran saat menyesuaikan lubang dan dudukan.
3. Ikuti urutan sambungan pada [panduan tahapan](TAHAPAN.md#1-susun-koneksi-di-fritzing), lalu ekspor **Breadboard** dan **Schematic**. Cocokkan susunan kabel dengan pin map.
4. Buka PowerShell di folder `pertemuan12` dan jalankan skrip dengan Python 3.

```powershell
python cek_desain.py
```

Keluaran yang diharapkan adalah `PASS: pin map = Wokwi = Fritzing; 5 net, GPIO 15/23, command tanpa retain.` Pemeriksaan ini memakai berkas acuan di paket. Verifikasi rancangan kelompok secara terpisah, terutama posisi kaki fisik, varian board, serta kecocokan lubang dan dudukan.

![Diagram acuan pemantauan ruangan yang menunjukkan letak MQTT, HTTPS, Node-RED, dan SQLite](desain/arsitektur_preview.png)

## Siapkan penyerahan

Gunakan [template laporan kemajuan 1](template/progress_report_1.md). Lampirkan diagram arsitektur, pin map, BOM, ukuran komponen, dua ekspor Fritzing, sumber CAD yang dapat diedit, serta STL untuk base dan lid. Catat bagian yang sudah cocok dan bagian yang masih menunggu ukuran fisik.
