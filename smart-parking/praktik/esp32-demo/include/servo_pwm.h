#pragma once

#include <Arduino.h>
#include "config.h"

constexpr int SERVO_CHANNEL = 0;
constexpr int SERVO_PWM_HZ = 50;
constexpr int SERVO_PWM_BITS = 12;
constexpr int SERVO_MIN_PULSE_US = 544;
constexpr int SERVO_MAX_PULSE_US = 2400;

inline void servoAngle(int angle) {
  const unsigned long periodUs = 1000000UL / SERVO_PWM_HZ;
  const unsigned long pulseUs = map(angle, 0, 180,
      SERVO_MIN_PULSE_US, SERVO_MAX_PULSE_US);
  const unsigned long duty = (pulseUs * (1UL << SERVO_PWM_BITS) + periodUs / 2) / periodUs;
  ledcWrite(SERVO_CHANNEL, duty);
  Serial.printf("SERVO angle=%d pulse_us=%lu\r\n", angle, pulseUs);
}

inline void beginServo() {
  ledcSetup(SERVO_CHANNEL, SERVO_PWM_HZ, SERVO_PWM_BITS);
  ledcAttachPin(SERVO_PIN, SERVO_CHANNEL);
  servoAngle(CLOSED_ANGLE);
}
