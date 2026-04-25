export async function fetchGoogleBusySlots({ calendarId, timeMin, timeMax, accessToken }) {
  const response = await fetch('https://www.googleapis.com/calendar/v3/freeBusy', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Authorization: `Bearer ${accessToken}`,
    },
    body: JSON.stringify({
      timeMin,
      timeMax,
      items: [{ id: calendarId }],
    }),
  });

  if (!response.ok) {
    const text = await response.text();
    throw new Error(`Google Calendar freeBusy failed: ${response.status} ${text}`);
  }

  const data = await response.json();
  return data.calendars?.[calendarId]?.busy || [];
}

export function mapBusySlots(busyPeriods = []) {
  return busyPeriods.map((period) => ({
    start: new Date(period.start),
    end: new Date(period.end),
  }));
}

export async function getAvailabilityForDate({ calendarId, date, accessToken }) {
  const startOfDay = new Date(`${date}T00:00:00+02:00`).toISOString();
  const endOfDay = new Date(`${date}T23:59:59+02:00`).toISOString();
  const busy = await fetchGoogleBusySlots({
    calendarId,
    timeMin: startOfDay,
    timeMax: endOfDay,
    accessToken,
  });
  return mapBusySlots(busy);
}
