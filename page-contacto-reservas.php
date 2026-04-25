<?php
/**
 * Template Name: Contacto Reservas Adrihosan
 */

get_header();
?>
<main id="primary" class="site-main contacto-reservas-page">
  <section class="contacto-reservas-hero">
    <div class="contacto-reservas-shell">
      <p class="eyebrow">Adrihosan · Cita previa</p>
      <h1>Reserva tu visita al showroom o por videollamada</h1>
      <p class="lead">Elige tipo de visita, selecciona día y hora, y cuéntanos qué quieres ver para prepararlo antes de atenderte.</p>
      <div class="contacto-reservas-meta">
        <span>45 min</span>
        <span>Showroom: Calle Los Centelles, 48</span>
        <span>Horario: Lun-Jue 08:00-15:00 · Vie 08:00-13:30 · Sáb 09:00-13:00</span>
      </div>
    </div>
  </section>

  <section class="contacto-reservas-flow">
    <div class="contacto-reservas-shell">
      <div class="contacto-reservas-cards">
        <article class="contacto-reservas-card">
          <h2>Visita presencial</h2>
          <p>En el showroom de Valencia. Ideal para ver materiales, comparar acabados y resolver dudas en persona.</p>
          <ul>
            <li>Duración: 45 min</li>
            <li>Ubicación: Calle Los Centelles, 48</li>
            <li>Solo dentro del horario de apertura</li>
          </ul>
        </article>
        <article class="contacto-reservas-card">
          <h2>Visita virtual</h2>
          <p>Videollamada con Ricardo para ver catálogo, resolver dudas y avanzar sin desplazarte.</p>
          <ul>
            <li>Duración: 45 min</li>
            <li>Reunión online</li>
            <li>Solo dentro del horario de atención</li>
          </ul>
        </article>
      </div>

      <div class="contacto-reservas-panel">
        <div class="contacto-reservas-panel-header">
          <h2>Reserva tu cita</h2>
          <p>Calendario propio con disponibilidad real, respetando horario y huecos bloqueados en Google Calendar.</p>
        </div>
        <div class="contacto-reservas-booking">
          <div class="contacto-reservas-booking-step contacto-reservas-booking-step-active">
            <strong>1</strong>
            <span>Tipo de visita</span>
          </div>
          <div class="contacto-reservas-booking-step">
            <strong>2</strong>
            <span>Fecha y hora</span>
          </div>
          <div class="contacto-reservas-booking-step">
            <strong>3</strong>
            <span>Datos y notas</span>
          </div>
          <div class="contacto-reservas-summary">
            <h3>Resumen de reglas</h3>
            <ul>
              <li>Citas de 45 minutos</li>
              <li>Última cita: 50 min antes del cierre</li>
              <li>No se reserva con menos de 12 horas de antelación</li>
              <li>Se ocultan los huecos ocupados en Google Calendar</li>
            </ul>
          </div>
          <div class="contacto-reservas-calendar" id="reservas-calendar">
            <div class="contacto-reservas-calendar-header">
              <span>Calendario de disponibilidad</span>
              <span>45 min</span>
            </div>
            <div class="contacto-reservas-calendar-grid" id="reservas-calendar-grid"></div>
          </div>
        </div>
      </div>

      <div class="contacto-reservas-panel contacto-reservas-form">
        <h2>Cuéntanos qué quieres ver</h2>
        <form class="contacto-reservas-form-grid" id="reservas-form">
          <input name="name" type="text" placeholder="Nombre y apellidos" required />
          <input name="email" type="email" placeholder="Email" required />
          <input name="phone" type="tel" placeholder="Teléfono" required />
          <textarea name="needs" placeholder="Qué quieres ver en la visita" required></textarea>
          <input type="hidden" name="visitType" value="presencial" />
          <input type="hidden" name="startDate" value="" />
          <input type="hidden" name="startTime" value="" />
          <button type="submit">Solicitar cita</button>
        </form>
      </div>
    </div>
  </section>
</main>
<script>
const RESERVAS_CONFIG = {
  timezone: 'Europe/Madrid',
  durationMinutes: 45,
  minimumAdvanceHours: 12,
  lastSlotBufferMinutes: 50,
  openingHours: {
    1: [{ start: '08:00', end: '15:00' }],
    2: [{ start: '08:00', end: '15:00' }],
    3: [{ start: '08:00', end: '15:00' }],
    4: [{ start: '08:00', end: '15:00' }],
    5: [{ start: '08:00', end: '13:30' }],
    6: [{ start: '09:00', end: '13:00' }],
    0: []
  },
  busy: []
};

const DAY_LABELS = ['D', 'L', 'M', 'X', 'J', 'V', 'S'];

function toMinutes(time) { const [h, m] = time.split(':').map(Number); return h * 60 + m; }
function toTime(total) { return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0'); }

function generateSlots(date) {
  const duration = RESERVAS_CONFIG.durationMinutes;
  const windows = RESERVAS_CONFIG.openingHours[date.getDay()] || [];
  const slots = [];
  windows.forEach(window => {
    let current = toMinutes(window.start);
    const limit = toMinutes(window.end) - duration - RESERVAS_CONFIG.lastSlotBufferMinutes;
    while (current <= limit) {
      const startTime = toTime(current);
      const endTime = toTime(current + duration);
      const startDateTime = new Date(date.toISOString().slice(0, 10) + 'T' + startTime + ':00');
      const tooSoon = (startDateTime.getTime() - Date.now()) < RESERVAS_CONFIG.minimumAdvanceHours * 3600 * 1000;
      const overlap = RESERVAS_CONFIG.busy.some(busy => {
        const busyStart = toMinutes(busy.start);
        const busyEnd = toMinutes(busy.end);
        return current < busyEnd && current + duration > busyStart;
      });
      if (!tooSoon && !overlap) slots.push({ startTime, endTime });
      current += 15;
    }
  });
  return slots;
}

async function renderCalendar() {
  const grid = document.getElementById('reservas-calendar-grid');
  if (!grid) return;
  const now = new Date();
  const date = new Date(now);
  date.setDate(now.getDate() + 1);
  try {
    const res = await fetch('/wp-json/adrihosan/v1/availability?date=' + date.toISOString().slice(0, 10));
    if (res.ok) {
      const json = await res.json();
      RESERVAS_CONFIG.busy = json.busy || [];
    }
  } catch (e) {}
  const slots = generateSlots(date);
  const day = DAY_LABELS[date.getDay()];
  grid.innerHTML = '';
  grid.insertAdjacentHTML('beforeend', '<div class="contacto-reservas-day">' + day + '</div>');
  slots.slice(0, 9).forEach(slot => {
    grid.insertAdjacentHTML('beforeend', '<button type="button" class="contacto-reservas-slot" data-start="' + slot.startTime + '" data-end="' + slot.endTime + '">' + slot.startTime + '</button>');
  });
  if (!slots.length) grid.insertAdjacentHTML('beforeend', '<div class="contacto-reservas-slot disabled">Sin huecos</div>');

  grid.querySelectorAll('button[data-start]').forEach(button => {
    button.addEventListener('click', () => {
      const startDateInput = document.querySelector('input[name="startDate"]');
      const startTimeInput = document.querySelector('input[name="startTime"]');
      const all = grid.querySelectorAll('button[data-start]');
      all.forEach(b => b.classList.remove('selected'));
      button.classList.add('selected');
      if (startDateInput) startDateInput.value = date.toISOString().slice(0, 10);
      if (startTimeInput) startTimeInput.value = button.dataset.start;
    });
  });
}

const form = document.getElementById('reservas-form');
if (form) {
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());
    const response = await fetch('/wp-json/adrihosan/v1/bookings', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await response.json();
    alert(result.ok ? 'Reserva enviada' : 'No se pudo reservar');
  });
}

renderCalendar();
</script>
<?php
get_footer();
