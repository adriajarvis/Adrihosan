const OPEN_HOURS = {
  1: [{ start: '08:00', end: '15:00' }],
  2: [{ start: '08:00', end: '15:00' }],
  3: [{ start: '08:00', end: '15:00' }],
  4: [{ start: '08:00', end: '15:00' }],
  5: [{ start: '08:00', end: '13:30' }],
  6: [{ start: '09:00', end: '13:00' }],
  0: [],
};

const DURATION_MINUTES = {
  presencial: 45,
  virtual: 45,
};

const MIN_ADVANCE_HOURS = 12;
const LAST_SLOT_BUFFER_MINUTES = 50;

function toMinutes(time) {
  const [h, m] = time.split(':').map(Number);
  return h * 60 + m;
}

function toTime(totalMinutes) {
  const h = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
  const m = String(totalMinutes % 60).padStart(2, '0');
  return `${h}:${m}`;
}

export function getOpeningWindows(dayIndex) {
  return OPEN_HOURS[dayIndex] || [];
}

export function isWithinOpeningHours(date, startTime, durationMinutes = 45) {
  const windows = getOpeningWindows(date.getDay());
  const start = toMinutes(startTime);
  const end = start + durationMinutes;
  return windows.some(({ start: windowStart, end: windowEnd }) => {
    const ws = toMinutes(windowStart);
    const we = toMinutes(windowEnd);
    return start >= ws && end <= we;
  });
}

export function generateSlots(date, visitType = 'presencial', existingBusy = []) {
  const duration = DURATION_MINUTES[visitType] || 45;
  const windows = getOpeningWindows(date.getDay());
  const slots = [];

  for (const window of windows) {
    let current = toMinutes(window.start);
    const limit = toMinutes(window.end) - duration - LAST_SLOT_BUFFER_MINUTES;

    while (current <= limit) {
      const startTime = toTime(current);
      const endTime = toTime(current + duration);
      const overlap = existingBusy.some((busy) => {
        const busyStart = toMinutes(busy.start);
        const busyEnd = toMinutes(busy.end);
        return current < busyEnd && current + duration > busyStart;
      });

      if (!overlap) {
        slots.push({ startTime, endTime, available: true });
      }
      current += 15;
    }
  }

  return slots;
}

export function normalizeReservationInput(input) {
  const visitType = input.visitType === 'virtual' ? 'virtual' : 'presencial';
  return {
    ...input,
    visitType,
    durationMinutes: DURATION_MINUTES[visitType],
  };
}

export function validateReservation(input) {
  const errors = [];
  if (!input.name) errors.push('name');
  if (!input.email) errors.push('email');
  if (!input.phone) errors.push('phone');
  if (!input.startDate) errors.push('startDate');
  if (!input.startTime) errors.push('startTime');
  if (!input.visitType) errors.push('visitType');
  if (!input.startDate || !input.startTime) return errors;

  const date = new Date(input.startDate);
  if (Number.isNaN(date.getTime())) {
    errors.push('startDate_invalid');
    return errors;
  }

  const startDateTime = new Date(`${input.startDate}T${input.startTime}:00`);
  const diffHours = (startDateTime.getTime() - Date.now()) / (1000 * 60 * 60);
  if (diffHours < MIN_ADVANCE_HOURS) {
    errors.push('minimum_advance_12h');
  }

  if (!isWithinOpeningHours(date, input.startTime, DURATION_MINUTES[input.visitType] || 45)) {
    errors.push('outside_opening_hours');
  }

  return errors;
}

export function createReservationSummary(input) {
  const normalized = normalizeReservationInput(input);
  const date = new Date(normalized.startDate);
  const slots = generateSlots(date, normalized.visitType, normalized.busy || []);

  return {
    normalized,
    availableSlots: slots,
    validationErrors: validateReservation(normalized),
  };
}
