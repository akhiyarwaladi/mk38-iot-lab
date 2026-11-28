#pragma once
#if __has_include("secrets.h")
#include "secrets.h"
#endif
#ifndef PARKING_API_BASE
#define PARKING_API_BASE "http://host.wokwi.internal:8000"
#endif
#ifndef PARKING_API_TOKEN
#define PARKING_API_TOKEN ""
#endif
#ifndef PARKING_QR_BASE
#define PARKING_QR_BASE "http://localhost:8000/p/"
#endif
constexpr int TRIG_PIN = 13, ECHO_PIN = 12;
constexpr int RED_PIN = 4, GREEN_PIN = 2, BLUE_PIN = 15;
constexpr int BUTTON_PIN = 5, SERVO_PIN = 14;
constexpr int SDA_PIN = 21, SCL_PIN = 22;
constexpr int OCCUPIED_CM = 15, CLEAR_CM = 20;
constexpr int CLOSED_ANGLE = 180, OPEN_ANGLE = 0;
constexpr int PRICE = 1000;
constexpr const char* DEVICE_ID = "parkir-kelompok-01";
constexpr const char* API_BASE = PARKING_API_BASE;
constexpr const char* API_TOKEN = PARKING_API_TOKEN;
constexpr const char* QR_BASE = PARKING_QR_BASE;
