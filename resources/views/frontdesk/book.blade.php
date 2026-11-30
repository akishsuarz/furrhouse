@extends('layouts.frontdesk-portal')
@section('content')

<style>
    .result-row { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border:1.5px solid var(--line); border-radius:10px; margin-bottom:8px; text-decoration:none; color:inherit; background:#fff; }
    .result-row:hover { border-color:var(--leaf); background:#F6FAEF; }
    .result-row .sub { font-size:0.78rem; color:#8a877c; }
    .result-row .arrow { color:var(--leaf-dark); font-size:1.2rem; }
    .req { color:#c0392b; font-weight:700; }
    .bk-label { font-size:0.85rem; font-weight:600; display:block; margin:12px 0 4px; }
    .bk-input { width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; font-family:inherit; background:#fff; }
    .slot-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(140px, 1fr)); gap:8px; }
    .slot-btn { padding:10px 8px; border:1.5px solid var(--line); border-radius:10px; background:#fff; font-size:0.8rem; cursor:pointer; text-align:center; font-family:inherit; }
    .slot-btn:hover:not(:disabled) { border-color:var(--leaf); background:#F6FAEF; }
    .slot-btn.selected { background:var(--leaf); border-color:var(--leaf); color:#fff; font-weight:700; }
    .slot-btn:disabled { opacity:0.5; cursor:not-allowed; background:#F3F1EA; }
    .slot-note { display:block; font-size:0.66rem; margin-top:2px; }
    .slot-lunch { grid-column:1 / -1; text-align:center; background:#F3ECE1; color:#8A6D3B; border-radius:10px; padding:8px; font-size:0.8rem; }
</style>

@if(!$pet)
{{-- ================= Step 1: find the pet ================= --}}
<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Book an Appointment</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Find the pet first, then choose the services, doctor, date and time.</p>
    </div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('frontdesk.book') }}" style="display:flex; gap:10px;">
        <input type="search" name="q" value="{{ $q }}" autofocus autocomplete="off" placeholder="Pet or owner name — e.g. bro"
               style="flex:1; padding:11px 18px; border:1.5px solid var(--line); border-radius:999px; font-size:0.95rem;">
        <button type="submit" class="confirm-btn" style="width:auto; padding:10px 26px;">Search</button>
        @if($q !== '')
            <a href="{{ route('frontdesk.book') }}" class="pill-btn" style="display:flex; align-items:center;">Clear</a>
        @endif
    </form>
</div>

@if($q === '')
    <div class="panel">
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">Type the first letters of the pet's name or the owner's name, then click the pet you want to book for.</p>
    </div>
@else
    <div class="panel">
        <div class="panel-head"><h2>Choose a pet ({{ $matches->count() }})</h2></div>
        @forelse($matches as $p)
            <a class="result-row" href="{{ route('frontdesk.book', ['pet' => $p->id, 'q' => $q]) }}">
                <div>
                    <strong>{{ $p->pet_name }}</strong>
                    <div class="sub">{{ $p->species }}{{ $p->size_label ? ' · ' . $p->size_label : '' }} · Owner: {{ $p->owner_formal_name }}</div>
                </div>
                <span class="arrow">›</span>
            </a>
        @empty
            <p style="color:#8a877c; font-size:0.85rem;">No pet or owner names start with “{{ $q }}”.</p>
        @endforelse
    </div>
@endif

@else
{{-- ================= Step 2: the booking form ================= --}}
<div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
    <a href="{{ route('frontdesk.find.pet', ['pet' => $pet, 'q' => $q]) }}" class="pill-btn">← Back to {{ $pet->pet_name }}'s information</a>
    <a href="{{ route('frontdesk.book', ['q' => $q]) }}" class="pill-btn">Change pet</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Book for {{ $pet->pet_name }}</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">
            {{ $pet->species }}{{ $pet->size_label ? ' · ' . $pet->size_label : '' }} · Owner: {{ $pet->owner_formal_name }}{{ $pet->is_guest ? ' (walk-in)' : '' }} · Hours: {{ $hoursText }}
        </p>
    </div>
</div>

<form method="POST" action="{{ route('frontdesk.book.store') }}" id="bookForm">
    @csrf
    <input type="hidden" name="pet_id" value="{{ $pet->id }}">
    <input type="hidden" name="q" value="{{ $q }}">
    <input type="hidden" name="appointment_time" id="field_time">

    <div class="portal-grid" style="grid-template-columns:1.2fr 1fr;">
        <div>
            <div class="panel">
                <div class="panel-head"><h2>Services</h2></div>
                <p style="font-size:0.78rem; color:#6b675e; margin:0 0 4px;">Tick one or more. <span class="req">*</span> At least one is required.</p>

                @if(!$pet->effective_size)
                <div style="background:#F3ECE1; border-radius:8px; padding:10px 12px; margin:8px 0;">
                    <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:4px;">{{ $pet->pet_name }}'s size is not on file <span class="req">*</span></label>
                    <select name="pet_size" id="sizeFallbackSelect" class="bk-input">
                        <option value="">-- Select size --</option>
                        @foreach(\App\Models\Pet::SIZES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div style="font-size:0.74rem; color:#8a877c; margin-top:4px;">It sets the grooming price and is saved for next time.</div>
                </div>
                @endif

                @forelse($grouped as $category => $items)
                <h3 style="font-size:0.82rem; color:var(--leaf-dark); margin:14px 0 6px;">{{ $category }}</h3>
                @foreach($items as $s)
                    @php $sizeMap = $s->size_based_pricing ? $s->sizePriceMap() : []; @endphp
                    <label class="select-card" data-service="{{ $s->id }}" data-name="{{ $s->name }}" data-price="{{ $s->price }}" data-duration="{{ $s->duration_minutes }}" data-provider="{{ $s->provider_role }}"
                           @if(count($sizeMap)) data-sizeprices="{{ json_encode($sizeMap) }}" @endif>
                        <input type="checkbox" name="service_ids[]" value="{{ $s->id }}">
                        <div class="title">{{ $s->name }}@if(!$s->online_bookable) <span style="font-size:0.68rem; color:#8A6D3B;">(staff only)</span>@endif</div>
                        <div class="sub">{{ $s->duration_minutes }} min · <span class="price-label"></span></div>
                        @if($s->description)<div class="sub">{{ $s->description }}</div>@endif
                    </label>
                @endforeach
                @empty
                    <p style="color:#8a877c; font-size:0.85rem;">No services are available for this species.</p>
                @endforelse
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Doctor</h2></div>

                <div id="vetBox" style="display:none;">
                    <label class="bk-label" style="margin-top:0;">Veterinarian</label>
                    <select name="vet_id" id="vetSelect" class="bk-input">
                        <option value="">Assign later (in the Schedule tab)</option>
                        @foreach($vets as $v)
                            <option value="{{ $v->id }}">Dr. {{ $v->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="groomerBox" style="display:none;">
                    <label class="bk-label">Groomer</label>
                    <select name="groomer_id" id="groomerSelect" class="bk-input">
                        <option value="">Assign later (in the Schedule tab)</option>
                        @foreach($groomers as $g)
                            <option value="{{ $g->id }}">{{ $g->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <p id="doctorHint" style="font-size:0.8rem; color:#8a877c; margin:0;">Tick a service to choose who will do it. When you pick a doctor, only the times that doctor is free are shown.</p>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel-head"><h2>Date &amp; time</h2></div>

                <label class="bk-label" style="margin-top:0;">Date <span class="req">*</span></label>
                <input type="date" name="appointment_date" id="dateInput" class="bk-input" min="{{ now()->format('Y-m-d') }}" value="{{ old('appointment_date', now()->format('Y-m-d')) }}" required>

                <label class="bk-label">Time <span class="req">*</span></label>
                <p id="slotInfo" style="font-size:0.78rem; color:#6b675e; margin:0 0 8px;">Choose the services to see the available times.</p>
                <div class="slot-grid" id="slotGrid"></div>

                <label class="bk-label">Payment method <span class="req">*</span></label>
                <div style="display:flex; gap:18px; font-size:0.9rem;">
                    <label style="display:flex; align-items:center; gap:6px;"><input type="radio" name="payment_method" value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'checked' : '' }}> Cash</label>
                    <label style="display:flex; align-items:center; gap:6px;"><input type="radio" name="payment_method" value="gcash" {{ old('payment_method') === 'gcash' ? 'checked' : '' }}> GCash</label>
                </div>
                <div style="font-size:0.74rem; color:#8a877c; margin-top:4px;">The payment is recorded as pending. Cash is collected at the clinic; for GCash, record it under Payments once the owner has paid.</div>

                <label class="bk-label">Notes (optional)</label>
                <textarea name="notes" rows="3" class="bk-input" placeholder="Anything the vet should know...">{{ old('notes') }}</textarea>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Summary</h2></div>
                <div class="summary-row"><span>Pet</span><strong>{{ $pet->pet_name }}</strong></div>
                <div id="sumServices"></div>
                <div class="summary-row"><span>Time</span><strong id="sumTime">—</strong></div>
                <div class="summary-row"><span>Total time</span><strong id="sumDuration">—</strong></div>
                <div class="summary-total"><span>Total</span><span id="sumTotal">₱0.00</span></div>

                <button type="submit" class="confirm-btn" id="confirmBtn" disabled>Book appointment</button>
            </div>
        </div>
    </div>
</form>

<script>
const sizeNames = @json(\App\Models\Pet::SIZE_NAMES);
const petSize = @json($pet->effective_size);
const bookUrl = "{{ route('frontdesk.book') }}";
const sizeFallbackSelect = document.getElementById('sizeFallbackSelect');
const serviceBoxes = document.querySelectorAll('input[name="service_ids[]"]');
const vetSelect = document.getElementById('vetSelect');
const groomerSelect = document.getElementById('groomerSelect');
const dateInput = document.getElementById('dateInput');
let selected = { time: null, timeLabel: null };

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

// The pet's own size, or the one chosen in the box above.
function currentSize() {
    return petSize || (sizeFallbackSelect ? sizeFallbackSelect.value : '') || '';
}

function sizeMap(card) {
    return card.dataset.sizeprices ? JSON.parse(card.dataset.sizeprices) : null;
}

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
        return { id: b.value, name: card.dataset.name, provider: card.dataset.provider, price, needsSize, duration: parseInt(card.dataset.duration, 10) };
    });
}

// Show the doctor choices that the ticked services need.
function refreshDoctorBoxes() {
    const items = chosenServices();
    const needsVet = items.some(i => i.provider === 'vet');
    const needsGroomer = items.some(i => i.provider === 'groomer');
    document.getElementById('vetBox').style.display = needsVet ? '' : 'none';
    document.getElementById('groomerBox').style.display = needsGroomer ? '' : 'none';
    document.getElementById('doctorHint').style.display = (needsVet || needsGroomer) ? 'none' : '';
    // A hidden box must not send a doctor.
    vetSelect.disabled = !needsVet;
    groomerSelect.disabled = !needsGroomer;
}

// ---- Time slots ----
let slotRequest = 0;

function loadSlots() {
    const grid = document.getElementById('slotGrid');
    const info = document.getElementById('slotInfo');
    const items = chosenServices();

    if (!dateInput.value || items.length === 0) {
        grid.innerHTML = '';
        info.textContent = 'Choose the services to see the available times.';
        selected.time = null; selected.timeLabel = null;
        updateSummary();
        return;
    }

    const params = new URLSearchParams();
    params.set('slots', '1');
    params.set('date', dateInput.value);
    items.forEach(i => params.append('services[]', i.id));
    if (!vetSelect.disabled && vetSelect.value) params.set('vet_id', vetSelect.value);
    if (!groomerSelect.disabled && groomerSelect.value) params.set('groomer_id', groomerSelect.value);

    const requestId = ++slotRequest;
    info.textContent = 'Checking available times...';

    fetch(bookUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => { if (requestId === slotRequest) renderSlots(data); })
        .catch(() => { info.textContent = 'Could not load the available times. Please try again.'; });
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

    info.textContent = 'This visit takes about ' + formatMinutes(data.minutes) + ' (' + data.slot_count + (data.slot_count === 1 ? ' hour' : ' hours') + ' per slot).';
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

function updateSummary() {
    const items = chosenServices();
    const needsSize = items.some(i => i.needsSize);
    const total = items.reduce((sum, i) => sum + (i.needsSize ? 0 : i.price), 0);
    const minutes = items.reduce((sum, i) => sum + i.duration, 0);

    document.getElementById('sumServices').innerHTML = items.length
        ? items.map(i => `<div class="summary-row"><span>${esc(i.name)}</span><strong>${i.needsSize ? 'choose size' : money(i.price)}</strong></div>`).join('')
        : '<div class="summary-row"><span>Services</span><strong>—</strong></div>';
    document.getElementById('sumTime').textContent = selected.timeLabel || '—';
    document.getElementById('sumDuration').textContent = formatMinutes(minutes);
    document.getElementById('sumTotal').textContent = money(total);
    document.getElementById('field_time').value = selected.time || '';

    document.getElementById('confirmBtn').disabled = !(items.length > 0 && !needsSize && dateInput.value && selected.time);
}

// Services are tick boxes: the label toggles the box itself, we only react to the change.
serviceBoxes.forEach(box => {
    box.addEventListener('change', () => {
        box.closest('[data-service]').classList.toggle('checked', box.checked);
        refreshDoctorBoxes();
        loadSlots();
    });
});

if (sizeFallbackSelect) sizeFallbackSelect.addEventListener('change', () => { refreshPrices(); updateSummary(); });
dateInput.addEventListener('change', loadSlots);
vetSelect.addEventListener('change', loadSlots);
groomerSelect.addEventListener('change', loadSlots);

refreshPrices();
refreshDoctorBoxes();
updateSummary();
</script>
@endif
@endsection