#include <Arduino.h>
#include "config.h"
#include "parking_logic.h"

Button button;
bool open = false;

void tulisServo(int angle) {
  unsigned long us = map(angle, 0, 180, 500, 2500);
  ledcWrite(0, (us * 65535UL + 10000UL) / 20000UL);
  Serial.printf("SERVO angle=%d\r\n", angle);
}

void setup() {
  Serial.begin(115200);
  pinMode(BUTTON_PIN, INPUT_PULLUP);
  ledcSetup(0, 50, 16); ledcAttachPin(SERVO_PIN, 0);
  tulisServo(CLOSED_ANGLE);
  Serial.println("TAHAP 2: satu tekan, satu perubahan.");
}

void loop() {
  if (button.pressed(millis(), digitalRead(BUTTON_PIN) == LOW)) {
    open = !open;
    tulisServo(open ? OPEN_ANGLE : CLOSED_ANGLE);
  }
  delay(2);
}
