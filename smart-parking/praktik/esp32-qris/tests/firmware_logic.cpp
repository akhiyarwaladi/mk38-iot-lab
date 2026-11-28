#include <Arduino.h>
#include "parking_logic.h"

int checks = 0, failures = 0;

void expect(bool result, const char* name) {
  checks++;
  if (!result) failures++;
  Serial.printf("%s %02d %s\r\n", result ? "PASS" : "FAIL", checks, name);
}

void setup() {
  Serial.begin(115200);
  Parking p;
  p.update(0, CLEAR_CM, true, false, false);
  expect(p.state == State::IDLE, "sesi gagal: tetap tertutup");
  p.update(1, CLEAR_CM, true, true, false);
  expect(p.state == State::ENTERING, "sesi siap: masuk");
  p.update(2, OCCUPIED_CM + 1, true, true, false);
  expect(p.state == State::ENTERING, "belum terisi: jangan tutup");
  p.update(3, OCCUPIED_CM, false, true, false);
  p.update(253, -1, false, true, false);
  expect(p.state == State::ENTERING && !p.occupiedTimer, "bacaan gagal membatalkan hitung waktu masuk");
  p.update(500, OCCUPIED_CM, false, true, false);
  p.update(1499, OCCUPIED_CM, false, true, false);
  expect(p.state == State::ENTERING, "kendaraan belum terdeteksi satu detik");
  p.update(1500, OCCUPIED_CM, false, true, false);
  expect(p.state == State::WAIT_PAYMENT, "terisi satu detik: tutup tanpa tombol");
  p.update(1501, OCCUPIED_CM, true, true, false);
  expect(p.state == State::WAIT_PAYMENT, "tombol tidak menggantikan pembayaran");
  p.update(1502, OCCUPIED_CM, false, true, true);
  expect(p.state == State::EXITING, "paid yang sudah diperiksa: keluar");
  p.update(1503, -1, false, true, true);
  expect(!p.clearTimer, "sensor gagal tidak memulai timer kosong");
  p.update(2000, CLEAR_CM, false, true, true);
  p.update(3999, CLEAR_CM, false, true, true);
  expect(p.state == State::EXITING, "1999 ms belum cukup");
  p.update(4000, OCCUPIED_CM, false, true, true);
  expect(!p.clearTimer, "kendaraan kembali: timer diulang");
  p.update(4500, CLEAR_CM, false, true, true);
  p.update(6499, CLEAR_CM, false, true, true);
  expect(p.state == State::EXITING, "timer baru belum dua detik");
  p.update(6500, CLEAR_CM, false, true, true);
  expect(p.state == State::IDLE, "kosong dua detik: tutup");
  p.update(8000, CLEAR_CM, true, true, false);
  p.update(8500, OCCUPIED_CM, false, true, false);
  expect(p.state == State::ENTERING, "sesi berikutnya menghitung waktu masuk dari awal");

  Parking wrap;
  wrap.state = State::EXITING;
  wrap.update(UINT32_MAX - 999, CLEAR_CM, false, true, true);
  wrap.update(999, CLEAR_CM, false, true, true);
  expect(wrap.state == State::EXITING, "rollover: 1999 ms belum cukup");
  wrap.update(1000, CLEAR_CM, false, true, true);
  expect(wrap.state == State::IDLE, "rollover: tepat 2000 ms");

  Button b;
  expect(!b.pressed(0, true), "tombol belum stabil");
  expect(!b.pressed(39, true), "39 ms belum cukup");
  expect(b.pressed(40, true), "tekanan pertama pada 40 ms");
  expect(!b.pressed(2040, true), "ditahan dua detik: tidak berulang");
  expect(!b.pressed(2100, false), "awal pelepasan bukan tekanan");
  expect(!b.pressed(2110, true), "pantulan pendek tidak menjadi tekanan baru");
  expect(!b.pressed(2150, true), "keadaan tekan tetap menghasilkan satu kejadian");
  expect(!b.pressed(2200, false), "mulai pelepasan stabil");
  expect(!b.pressed(2240, false), "pelepasan stabil bukan tekanan");
  expect(!b.pressed(2300, true), "tekanan kedua menunggu debounce");
  expect(b.pressed(2340, true), "tekanan kedua diterima sekali");

  Serial.printf("LOGIC_SELFTEST %s checks=%d failures=%d\r\n",
      failures ? "FAIL" : "PASS", checks, failures);
}

void loop() { delay(20); }
