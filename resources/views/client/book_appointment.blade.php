@extends('layouts.client-portal')
@section('content')

<div class="portal-greeting">
    <h1>Book an Appointment</h1>
</div>

<form method="POST" action="{{ route('client.book.store') }}" id="bookingForm">
    @csrf
    <input type="hidden" name="pet_id" id="field_pet_id">
    <input type="hidden" name="service_type" id="field_service_type">
    <input type="hidden" name="appointment_date" id="field_date">
    <input type="hidden" name="appointment_time" id="field_time">

    <div class="booking-grid">
        <div>
            <div class="panel">
                <div class="panel-head"><h2>Select Pet</h2></div>
                @forelse($pets as $pet)
                <label class="select-card" data-pet="{{ $pet->id }}" data-petname="{{ $pet->pet_name }}">
                    <input type="radio" name="pet_radio" value="{{ $pet->id }}">
                    <div class="title">{{ $pet->pet_name }}</div>
                    <div class="sub">{{ $pet->breed ?: $pet->species }}</div>
                </label>
                @empty
                <p style="font-size:0.85rem; color:#6b675e;">No pets on file — <a href="{{ route('client.my_pets') }}">register one first</a>.</p>
                @endforelse
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Service Type</h2></div>
                @foreach($services as $s)
                <label class="select-card" data-service="{{ $s['name'] }}" data-price="{{ $s['price'] }}" data-duration="{{ $s['duration'] }}">
                    <input type="radio" name="service_radio" value="{{ $s['name'] }}">
                    <div class="title">{{ $s['name'] }}</div>
                    <div class="sub">{{ $s['duration'] }} min · ₱{{ number_format($s['price'], 2) }}</div>
                </label>
                @endforeach
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head"><h2>Pick a Date</h2></div>
                <div class="cal-head">
                    <button type="button" id="prevMonth">‹</button>
                    <div class="month-label" id="monthLabel"></div>
                    <button type="button" id="nextMonth">›</button>
                </div>
                <div class="cal-grid" id="calGrid"></div>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Select Time</h2></div>
                <div class="time-input-row">
                    <input type="number" id="hourInput" min="1" max="12" value="9">
                    <strong>:</strong>
                    <input type="number" id="minuteInput" min="0" max="59" value="0">
                    <div class="time-toggle">
                        <button type="button" id="amBtn" class="active">AM</button>
                        <button type="button" id="pmBtn">PM</button>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head"><h2>Booking Summary</h2></div>
                <div class="summary-row"><span>Pet</span><strong id="sumPet">—</strong></div>
                <div class="summary-row"><span>Service</span><strong id="sumService">—</strong></div>
                <div class="summary-row"><span>Date</span><strong id="sumDate">—</strong></div>
                <div class="summary-row"><span>Time</span><strong id="sumTime">—</strong></div>
                <div class="summary-row"><span>Duration</span><strong id="sumDuration">—</strong></div>
                <div class="summary-total"><span>Total</span><span id="sumTotal">₱0.00</span></div>

                <button type="submit" class="confirm-btn" id="confirmBtn" disabled>Confirm Booking</button>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Additional Notes (optional)</h2></div>
                <textarea name="notes" class="notes-box" placeholder="Anything the vet should know beforehand..."></textarea>
            </div>
        </div>
    </div>
</form>

<script>
// ---- Selection state ----
let selected = { petId: null, petName: null, service: null, price: 0, duration: null, date: null, time: null };

document.querySelectorAll('[data-pet]').forEach(card => {
    card.addEventListener('click', () => {
        document.querySelectorAll('[data-pet]').forEach(c => c.classList.remove('checked'));
        card.classList.add('checked');
        card.querySelector('input').checked = true;
        selected.petId = card.dataset.pet;
        selected.petName = card.dataset.petname;
        updateSummary();
    });
});

document.querySelectorAll('[data-service]').forEach(card => {
    card.addEventListener('click', () => {
        document.querySelectorAll('[data-service]').forEach(c => c.classList.remove('checked'));
        card.classList.add('checked');
        card.querySelector('input').checked = true;
        selected.service = card.dataset.service;
        selected.price = parseFloat(card.dataset.price);
        selected.duration = card.dataset.duration;
        updateSummary();
    });
});

// ---- Calendar ----
let calDate = new Date();
const monthLabel = document.getElementById('monthLabel');
const calGrid = document.getElementById('calGrid');
const dowNames = ['Su','Mo','Tu','We','Th','Fr','Sa'];

function renderCalendar() {
    calGrid.innerHTML = '';
    dowNames.forEach(d => {
        const el = document.createElement('div');
        el.className = 'dow';
        el.textContent = d;
        calGrid.appendChild(el);
    });

    const year = calDate.getFullYear(), month = calDate.getMonth();
    monthLabel.textContent = calDate.toLocaleString('default', { month: 'long', year: 'numeric' });

    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const today = new Date(); today.setHours(0,0,0,0);

    for (let i = 0; i < firstDay; i++) {
        const empty = document.createElement('div');
        empty.className = 'cal-day empty';
        calGrid.appendChild(empty);
    }

    for (let d = 1; d <= daysInMonth; d++) {
        const cell = document.createElement('div');
        cell.className = 'cal-day';
        cell.textContent = d;
        const thisDate = new Date(year, month, d);
        if (thisDate.getTime() === today.getTime()) cell.classList.add('today');
        if (thisDate < today) {
            cell.style.opacity = '0.35';
            cell.style.cursor = 'not-allowed';
        } else {
            cell.addEventListener('click', () => {
                document.querySelectorAll('.cal-day').forEach(c => c.classList.remove('selected'));
                cell.classList.add('selected');
                const iso = thisDate.toISOString().split('T')[0];
                selected.date = iso;
                updateSummary();
            });
        }
        calGrid.appendChild(cell);
    }
}
document.getElementById('prevMonth').addEventListener('click', () => { calDate.setMonth(calDate.getMonth()-1); renderCalendar(); });
document.getElementById('nextMonth').addEventListener('click', () => { calDate.setMonth(calDate.getMonth()+1); renderCalendar(); });
renderCalendar();

// ---- Time picker ----
const hourInput = document.getElementById('hourInput');
const minuteInput = document.getElementById('minuteInput');
const amBtn = document.getElementById('amBtn');
const pmBtn = document.getElementById('pmBtn');
let meridiem = 'AM';

function updateTime() {
    let h = parseInt(hourInput.value) || 12;
    let m = parseInt(minuteInput.value) || 0;
    h = Math.min(Math.max(h,1),12);
    m = Math.min(Math.max(m,0),59);
    let hour24 = meridiem === 'AM' ? (h % 12) : (h % 12) + 12;
    selected.time = String(hour24).padStart(2,'0') + ':' + String(m).padStart(2,'0');
    updateSummary();
}
hourInput.addEventListener('input', updateTime);
minuteInput.addEventListener('input', updateTime);
amBtn.addEventListener('click', () => { meridiem='AM'; amBtn.classList.add('active'); pmBtn.classList.remove('active'); updateTime(); });
pmBtn.addEventListener('click', () => { meridiem='PM'; pmBtn.classList.add('active'); amBtn.classList.remove('active'); updateTime(); });
updateTime();

// ---- Summary + submit gating ----
function updateSummary() {
    document.getElementById('sumPet').textContent = selected.petName || '—';
    document.getElementById('sumService').textContent = selected.service || '—';
    document.getElementById('sumDate').textContent = selected.date
        ? new Date(selected.date + 'T00:00:00').toLocaleDateString('en-US', { weekday:'short', month:'short', day:'numeric', year:'numeric' })
        : '—';
    document.getElementById('sumTime').textContent = selected.time
        ? (hourInput.value + ':' + String(minuteInput.value).padStart(2,'0') + ' ' + meridiem)
        : '—';
    document.getElementById('sumDuration').textContent = selected.duration ? selected.duration + ' min' : '—';
    document.getElementById('sumTotal').textContent = '₱' + (selected.price || 0).toFixed(2);

    document.getElementById('field_pet_id').value = selected.petId || '';
    document.getElementById('field_service_type').value = selected.service || '';
    document.getElementById('field_date').value = selected.date || '';
    document.getElementById('field_time').value = selected.time || '';

    const ready = selected.petId && selected.service && selected.date && selected.time;
    document.getElementById('confirmBtn').disabled = !ready;
}
</script>
@endsection
