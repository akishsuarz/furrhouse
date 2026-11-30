@extends('layouts.client-portal')
@section('content')

<style>
    .mode-btn { padding:10px 20px; border-radius:999px; border:1.5px solid var(--line); background:#fff; font-weight:700; font-size:0.88rem; cursor:pointer; }
    .mode-btn.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .mode-btn.er.active { background:#c0392b; border-color:#c0392b; }
    .slot-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:8px; }
    .slot-btn { padding:10px 8px; border:1.5px solid var(--line); border-radius:10px; background:#fff; font-size:0.82rem; cursor:pointer; text-align:center; font-family:inherit; }
    .slot-btn:hover:not(:disabled) { border-color:var(--leaf); background:#F6FAEF; }
    .slot-btn.selected { background:var(--leaf); border-color:var(--leaf); color:#fff; font-weight:700; }
    .slot-btn:disabled { opacity:0.5; cursor:not-allowed; background:#F3F1EA; }
    .slot-note { display:block; font-size:0.68rem; margin-top:2px; }
    .slot-lunch { grid-column:1 / -1; text-align:center; background:#F3ECE1; color:#8A6D3B; border-radius:10px; padding:8px; font-size:0.8rem; }
</style>

<div class="portal-greeting">
    <h1>Book an Appointment</h1>
</div>

<form method="POST" action="{{ route('client.book.store') }}" id="bookingForm">
    @csrf
    <input type="hidden" name="mode" id="field_mode" value="{{ $initialMode }}">
    <input type="hidden" name="pet_id" id="field_pet_id">
    <input type="hidden" name="appointment_date" id="field_date">
    <input type="hidden" name="appointment_time" id="field_time">

    <div class="panel" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; padding:12px 16px;">
        <button type="button" class="mode-btn" data-mode="regular">Regular appointment</button>
        <button type="button" class="mode-btn er" data-mode="er">Emergency (ER) · +₱{{ number_format($erFee, 0) }}</button>
        <span style="font-size:0.78rem; color:#8a877c;">Clinic hours: {{ $hoursText }}</span>
    </div>

    <div class="booking-grid">
        <div>
            <div class="panel">
                <div class="panel-head"><h2>Select Pet</h2></div>
                @forelse($pets as $pet)
                <label class="select-card" data-pet="{{ $pet->id }}" data-petname="{{ $pet->pet_name }}" data-species="{{ $pet->species }}" data-size="{{ $pet->effective_size }}">
                    <input type="radio" name="pet_radio" value="{{ $pet->id }}">
                    <div class="title">{{ $pet->pet_name }}</div>
                    <div class="sub">{{ $pet->breed ?: $pet->species }}{{ $pet->size_label ? ' · ' . $pet->size_label : '' }}</div>
                </label>
                @empty
                <p style="font-size:0.85rem; color:#6b675e;">No pets on file — <a href="{{ route('client.my_pets') }}">register one first</a>.</p>
                @endforelse

                {{-- Shown only when the selected pet has no size on file --}}
                <div id="sizeFallback" style="display:none; margin-top:12px; background:#F3ECE1; border-radius:8px; padding:10px 12px;">
                    <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">We don't have this pet's size yet <span style="color:#c0392b;">*</span></label>
                    <select name="pet_size" id="sizeFallbackSelect" disabled style="width:100%; padding:8px 10px; border:1.5px solid var(--line); border-radius:8px;">
                        <option value="">-- Select size --</option>
                        @foreach(\App\Models\Pet::SIZES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div style="font-size:0.74rem; color:#8a877c; margin-top:4px;">It sets the grooming price, and we'll save it for next time.</div>
                </div>
            </div>

            <div class="panel" id="servicesPanel">
                <div class="panel-head"><h2>Select Services</h2></div>
                <p style="font-size:0.78rem; color:#6b675e; margin:0 0 4px;">You can choose more than one. Pick your pet first to see prices for its size.</p>

                @foreach($grouped as $category => $items)
                <div class="service-group">
                    <h3 style="font-size:0.82rem; color:var(--leaf-dark); margin:14px 0 6px;">{{ $category }}</h3>
                    @foreach($items as $s)
                    @php $sizeMap = $s->size_based_pricing ? $s->sizePriceMap() : []; @endphp
                    <label class="select-card" data-service="{{ $s->id }}" data-name="{{ $s->name }}" data-price="{{ $s->price }}" data-duration="{{ $s->duration_minutes }}" data-species="{{ $s->species }}"
                           @if(count($sizeMap)) data-sizeprices="{{ json_encode($sizeMap) }}" @endif>
                        <input type="checkbox" name="service_ids[]" value="{{ $s->id }}">
                        <div class="title">{{ $s->name }}</div>
                        <div class="sub">{{ $s->duration_minutes }} min · <span class="price-label"></span></div>
                        @if($s->description)
                            <div class="sub">{{ $s->description }}</div>
                        @endif
                    </label>
                    @endforeach
                </div>
                @endforeach
            </div>
        </div>

        <div>
            <div class="panel" id="datePanel">
                <div class="panel-head"><h2>Pick a Date</h2></div>
                <div class="cal-head">
                    <button type="button" id="prevMonth">‹</button>
                    <div class="month-label" id="monthLabel"></div>
                    <button type="button" id="nextMonth">›</button>
                </div>
                <div class="cal-grid" id="calGrid"></div>
            </div>

            <div class="panel" id="timePanel">
                <div class="panel-head"><h2>Select Time</h2></div>
                <p id="slotInfo" style="font-size:0.8rem; color:#6b675e; margin:0 0 10px;">Choose your services and a date to see the available times.</p>
                <div class="slot-grid" id="slotGrid"></div>
            </div>

            {{-- Emergency mode --}}
            <div class="panel" id="erPanel" style="display:none; border-color:#E8B9B1;">
                <div class="panel-head"><h2>Emergency (ER) visit</h2></div>
                <ul style="font-size:0.88rem; color:#4a463d; line-height:1.7; padding-left:18px; margin:0;">
                    <li>Choose this when your pet needs urgent care, for example when the AI chat showed a <strong>red</strong> result.</li>
                    <li>You <strong>must arrive within 2 hours</strong> of booking.</li>
                    <li>An extra ER fee of <strong>₱{{ number_format($erFee, 2) }}</strong> applies. Treatment is billed separately at the clinic.</li>
                    <li>No time slot is needed. The front desk assigns a vet right away.</li>
                    <li>ER visits can be booked <strong>24 hours a day, every day</strong>.</li>
                </ul>
                @unless($erOpen)
                    <div style="margin-top:12px; background:#FBEAE7; color:#8E2F22; border-radius:8px; padding:10px 12px; font-size:0.85rem;">
                        The clinic is closed right now ({{ $hoursText }}). ER visits can be booked during clinic hours. Outside them, please call the clinic.
                    </div>
                @endunless
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head"><h2>Booking Summary</h2></div>
                <div class="summary-row"><span>Type</span><strong id="sumType">Regular appointment</strong></div>
                <div class="summary-row"><span>Pet</span><strong id="sumPet">—</strong></div>
                <div id="sumServices"></div>
                <div class="summary-row" id="rowDate"><span>Date</span><strong id="sumDate">—</strong></div>
                <div class="summary-row" id="rowTime"><span>Time</span><strong id="sumTime">—</strong></div>
                <div class="summary-row" id="rowDuration"><span>Total time</span><strong id="sumDuration">—</strong></div>
                <div class="summary-row" id="rowArrive" style="display:none;"><span>Arrive</span><strong>within 2 hours</strong></div>
                <div class="summary-row"><span>Payment</span><strong>Online (Maya or GCash)</strong></div>
                <div class="summary-total"><span>Total</span><span id="sumTotal">₱0.00</span></div>

                <button type="submit" class="confirm-btn" id="confirmBtn" disabled>Confirm Booking</button>
                <p id="confirmHint" style="font-size:0.75rem; color:#6b675e; margin:10px 0 0;">After confirming, you'll choose how to pay online: Maya, or the clinic's GCash QR code.</p>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Additional Notes (optional)</h2></div>
                <textarea name="notes" class="notes-box" placeholder="Anything the vet should know beforehand..."></textarea>
            </div>
        </div>
    </div>
</form>

<script>
const sizeNames = @json(\App\Models\Pet::SIZE_NAMES);
const slotsUrl = "{{ route('client.book.slots') }}";
const closedDays = @json($closedDays);
const maxDate = new Date("{{ $maxDate }}T00:00:00");
const erFee = {{ $erFee }};
const erOpen = @json($erOpen);
const initialPet = @json($initialPet);

// ---- Selection state ----
let mode = @json($initialMode);
let selected = { petId: null, petName: null, species: '', petSize: '', date: null, time: null, timeLabel: null };
const serviceBoxes = document.querySelectorAll('input[name="service_ids[]"]');
const sizeFallbackBox = document.getElementById('sizeFallback');
const sizeFallbackSelect = document.getElementById('sizeFallbackSelect');

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
}

function money(n) {
    return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatMinutes(total) {
    if (!total) return '—';
    const h = Math.floor(total / 60), m = total % 60;
    if (h && m) return h + ' hr ' + m + ' min';
    return h ? h + ' hr' : m + ' min';
}

// The size used for pricing: the pet's own, or the one picked in the fallback box.
function currentSize() {
    return selected.petSize || sizeFallbackSelect.value || '';
}

function sizeMap(card) {
    return card.dataset.sizeprices ? JSON.parse(card.dataset.sizeprices) : null;
}

// ---- Regular / Emergency switch ----
function setMode(m) {
    mode = m;
    const er = m === 'er';
    document.getElementById('field_mode').value = m;
    document.querySelectorAll('.mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === m));
    ['servicesPanel', 'datePanel', 'timePanel'].forEach(id => document.getElementById(id).style.display = er ? 'none' : '');
    document.getElementById('erPanel').style.display = er ? '' : 'none';
    // Ticked services are not sent for an ER booking.
    serviceBoxes.forEach(b => b.disabled = er);
    updateSummary();
}
document.querySelectorAll('.mode-btn').forEach(b => b.addEventListener('click', () => setMode(b.dataset.mode)));

// ---- Prices and species filter ----
function refreshPrices() {
    const size = currentSize();
    document.querySelectorAll('[data-service]').forEach(card => {
        const label = card.querySelector('.price-label');
        const map = sizeMap(card);
        if (!map) { label.textContent = money(card.dataset.price); return; }
        if (size && map[size] != null) {
            label.textContent = money(map[size]) + ' · ' + (sizeNames[size] || size);
            return;
        }
        const values = Object.values(map).map(Number);
        label.textContent = money(Math.min(...values)) + ' – ' + money(Math.max(...values)) + ' by size';
    });
}

// Hides services made for a different species (e.g. dog vaccines for a cat).
function applySpeciesFilter() {
    const species = (selected.species || '').toLowerCase();
    document.querySelectorAll('[data-service]').forEach(card => {
        const only = (card.dataset.species || '').toLowerCase();
        const hide = species && only && only !== species;
        card.style.display = hide ? 'none' : '';
        if (hide) {
            const box = card.querySelector('input');
            if (box.checked) { box.checked = false; card.classList.remove('checked'); }
        }
    });
    document.querySelectorAll('.service-group').forEach(group => {
        const anyVisible = Array.from(group.querySelectorAll('[data-service]')).some(c => c.style.display !== 'none');
        group.style.display = anyVisible ? '' : 'none';
    });
}

function chosenServices() {
    const size = currentSize();
    return Array.from(serviceBoxes).filter(b => b.checked).map(b => {
        const card = b.closest('[data-service]');
        const map = sizeMap(card);
        let price = parseFloat(card.dataset.price);
        let needsSize = false;
        if (map) {
            if (size && map[size] != null) price = parseFloat(map[size]);
            else if (!size) needsSize = true;
        }
        return { id: b.value, name: card.dataset.name, price, needsSize, duration: parseInt(card.dataset.duration, 10) };
    });
}

document.querySelectorAll('[data-pet]').forEach(card => {
    card.addEventListener('click', () => {
        document.querySelectorAll('[data-pet]').forEach(c => c.classList.remove('checked'));
        card.classList.add('checked');
        card.querySelector('input').checked = true;

        selected.petId = card.dataset.pet;
        selected.petName = card.dataset.petname;
        selected.species = card.dataset.species || '';
        selected.petSize = card.dataset.size || '';

        // Ask for the size only when we don't have one for this pet.
        const needsSizeInput = !selected.petSize;
        sizeFallbackBox.style.display = needsSizeInput ? 'block' : 'none';
        sizeFallbackSelect.disabled = !needsSizeInput;
        sizeFallbackSelect.value = '';

        applySpeciesFilter();
        refreshPrices();
        loadSlots();
        updateSummary();
    });
});

sizeFallbackSelect.addEventListener('change', () => { refreshPrices(); updateSummary(); });

// Services are tick boxes: the label toggles the box itself, we only react to the change.
serviceBoxes.forEach(box => {
    box.addEventListener('change', () => {
        box.closest('[data-service]').classList.toggle('checked', box.checked);
        loadSlots();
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
        const iso = year + '-' + String(month + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');

        if (thisDate.getTime() === today.getTime()) cell.classList.add('today');
        if (selected.date === iso) cell.classList.add('selected');

        const unavailable = thisDate < today || thisDate > maxDate || closedDays.includes(thisDate.getDay());
        if (unavailable) {
            cell.style.opacity = '0.35';
            cell.style.cursor = 'not-allowed';
        } else {
            cell.addEventListener('click', () => {
                document.querySelectorAll('.cal-day').forEach(c => c.classList.remove('selected'));
                cell.classList.add('selected');
                // Built from the local date parts. (toISOString() converts to UTC and
                // can shift the date back one day on computers set to Philippine time.)
                selected.date = iso;
                loadSlots();
                updateSummary();
            });
        }
        calGrid.appendChild(cell);
    }
}
document.getElementById('prevMonth').addEventListener('click', () => { calDate.setMonth(calDate.getMonth()-1); renderCalendar(); });
document.getElementById('nextMonth').addEventListener('click', () => { calDate.setMonth(calDate.getMonth()+1); renderCalendar(); });
renderCalendar();

// ---- Time slots (fetched for the chosen date and services) ----
let slotRequest = 0;

function loadSlots() {
    const grid = document.getElementById('slotGrid');
    const info = document.getElementById('slotInfo');
    const ids = chosenServices().map(s => s.id);

    if (!selected.date || ids.length === 0) {
        grid.innerHTML = '';
        info.textContent = 'Choose your services and a date to see the available times.';
        selected.time = null; selected.timeLabel = null;
        return;
    }

    const params = new URLSearchParams();
    params.set('date', selected.date);
    ids.forEach(id => params.append('services[]', id));

    const requestId = ++slotRequest;
    info.textContent = 'Checking available times...';

    fetch(slotsUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            if (requestId !== slotRequest) return;   // a newer request replaced this one
            renderSlots(data);
        })
        .catch(() => {
            info.textContent = 'Could not load the available times. Please try again.';
        });
}

function renderSlots(data) {
    const grid = document.getElementById('slotGrid');
    const info = document.getElementById('slotInfo');
    grid.innerHTML = '';

    if (!data.open) {
        info.textContent = data.message || 'No times available on that date.';
        selected.time = null; selected.timeLabel = null;
        updateSummary();
        return;
    }

    const hours = data.slot_count;
    info.textContent = 'Your visit takes about ' + formatMinutes(data.minutes) + ', so each time below holds '
        + hours + (hours === 1 ? ' hour' : ' hours') + '. Tap a time to choose it.';

    let stillAvailable = false;

    data.slots.forEach(s => {
        if (s.lunch) {
            const row = document.createElement('div');
            row.className = 'slot-lunch';
            row.textContent = s.label + ' · Lunch break';
            grid.appendChild(row);
            return;
        }

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-btn';
        btn.disabled = !s.available;
        btn.innerHTML = esc(s.label) + (s.available ? '' : '<span class="slot-note">' + esc(s.note || '') + '</span>');

        if (s.available && selected.time === s.time) {
            btn.classList.add('selected');
            stillAvailable = true;
            selected.timeLabel = s.label;
        }

        btn.addEventListener('click', () => {
            grid.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            selected.time = s.time;
            selected.timeLabel = s.label;
            updateSummary();
        });
        grid.appendChild(btn);
    });

    if (!stillAvailable) { selected.time = null; selected.timeLabel = null; }
    updateSummary();
}

// ---- Summary + submit gating ----
function updateSummary() {
    const er = mode === 'er';
    const items = er ? [] : chosenServices();
    const needsSize = items.some(i => i.needsSize);
    const totalPrice = er ? erFee : items.reduce((sum, i) => sum + (i.needsSize ? 0 : i.price), 0);
    const totalMinutes = items.reduce((sum, i) => sum + i.duration, 0);

    document.getElementById('sumType').textContent = er ? 'Emergency (ER) visit' : 'Regular appointment';
    document.getElementById('sumPet').textContent = selected.petName || '—';

    document.getElementById('sumServices').innerHTML = er
        ? `<div class="summary-row"><span>ER visit fee</span><strong>${money(erFee)}</strong></div>`
        : (items.length
            ? items.map(i => `<div class="summary-row"><span>${esc(i.name)}</span><strong>${i.needsSize ? 'choose size' : money(i.price)}</strong></div>`).join('')
            : '<div class="summary-row"><span>Services</span><strong>—</strong></div>');

    document.getElementById('rowDate').style.display = er ? 'none' : '';
    document.getElementById('rowTime').style.display = er ? 'none' : '';
    document.getElementById('rowDuration').style.display = er ? 'none' : '';
    document.getElementById('rowArrive').style.display = er ? '' : 'none';

    document.getElementById('sumDate').textContent = selected.date
        ? new Date(selected.date + 'T00:00:00').toLocaleDateString('en-US', { weekday:'short', month:'short', day:'numeric', year:'numeric' })
        : '—';
    document.getElementById('sumTime').textContent = selected.timeLabel || '—';
    document.getElementById('sumDuration').textContent = formatMinutes(totalMinutes);
    document.getElementById('sumTotal').textContent = money(totalPrice);

    document.getElementById('field_pet_id').value = selected.petId || '';
    document.getElementById('field_date').value = selected.date || '';
    document.getElementById('field_time').value = selected.time || '';

    const ready = er
        ? (selected.petId && erOpen)
        : (selected.petId && items.length > 0 && !needsSize && selected.date && selected.time);

    document.getElementById('confirmBtn').disabled = !ready;
    document.getElementById('confirmBtn').textContent = er ? 'Book emergency visit' : 'Confirm Booking';
}

refreshPrices();
setMode(mode);

// Coming from the AI chat's red result: the pet is already chosen.
if (initialPet) {
    const card = document.querySelector('[data-pet="' + initialPet + '"]');
    if (card) card.click();
}
</script>
@endsection