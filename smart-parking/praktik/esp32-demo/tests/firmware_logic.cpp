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
  p.update(3, -1, true, true, false);
  expect(p.state == State::ENTERING, "sensor gagal: jangan tutup");
  p.update(4, OCCUPIED_CM, true, true, false);
  expect(p.state == State::WAIT_PAYMENT, "terisi dan tombol: tunggu bayar");
  p.update(5, OCCUPIED_CM, true, true, false);
  expect(p.state == State::WAIT_PAYMENT, "tombol tidak menggantikan pembayaran");
  p.update(6, OCCUPIED_CM, false, true, true);
  expect(p.state == State::EXITING, "paid yang sudah diperiksa: keluar");
  p.update(7, -1, false, true, true);
  expect(!p.clearTimer, "sensor gagal tidak memulai timer kosong");
  p.update(100, CLEAR_CM, false, true, true);
  p.update(2099, CLEAR_CM, false, true, true);
  expect(p.state == State::EXITING, "1999 ms belum cukup");
  p.update(2100, OCCUPIED_CM, false, true, true);
  expect(!p.clearTimer, "kendaraan kembali: timer diulang");
  p.update(3000, CLEAR_CM, false, true, true);
  p.update(4999, CLEAR_CM, false, true, true);
  expect(p.state == State::EXITING, "timer baru belum dua detik");
  p.update(5000, CLEAR_CM, false, true, true);
  expect(p.state == State::IDLE, "kosong dua detik: tutup");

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
