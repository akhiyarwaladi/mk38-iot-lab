#pragma once
#include <stdint.h>
#include "config.h"

enum class State { IDLE, ENTERING, WAIT_PAYMENT, EXITING };

struct Parking {
  State state = State::IDLE;
  uint32_t occupiedSince = 0;
  bool occupiedTimer = false;
  uint32_t clearSince = 0;
  bool clearTimer = false;

  void update(uint32_t now, int cm, bool pressed, bool sessionReady, bool paid) {
    if (state == State::IDLE && pressed && sessionReady) {
      state = State::ENTERING;
    } else if (state == State::ENTERING) {
      if (cm > 0 && cm <= OCCUPIED_CM) {
        if (!occupiedTimer) {
          occupiedSince = now;
          occupiedTimer = true;
        }
        if (uint32_t(now - occupiedSince) >= 1000) {
          state = State::WAIT_PAYMENT;
          occupiedTimer = false;
        }
      } else {
        occupiedTimer = false;
      }
    } else if (state == State::WAIT_PAYMENT && paid) {
      state = State::EXITING;
      clearTimer = false;
    } else if (state == State::EXITING) {
      if (cm >= CLEAR_CM) {
        if (!clearTimer) { clearSince = now; clearTimer = true; }
        if (uint32_t(now - clearSince) >= 2000) state = State::IDLE;
      } else {
        clearTimer = false;
      }
    }
  }
};

class Button {
  bool raw = false, stable = false;
  uint32_t changed = 0;
public:
  bool pressed(uint32_t now, bool down) {
    if (raw != down) { raw = down; changed = now; }
    if (uint32_t(now - changed) < 40 || stable == raw) return false;
    stable = raw;
    return stable;
  }
};
