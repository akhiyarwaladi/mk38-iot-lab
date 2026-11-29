#include <Arduino.h>
#include "parking_logic.h"
#include "servo_pwm.h"

Button button;

void setup() {
  Serial.begin(115200);
  pinMode(BUTTON_PIN, INPUT_PULLUP);
  beginServo();
  Serial.println("TAHAP 2: satu tekan, satu perubahan.");
}

void loop() {
  static bool palangTerbuka = false;
  if (button.pressed(millis(), digitalRead(BUTTON_PIN) == LOW)) {
    palangTerbuka = !palangTerbuka;
    servoAngle(palangTerbuka ? OPEN_ANGLE : CLOSED_ANGLE);
  }
  delay(2);
}
