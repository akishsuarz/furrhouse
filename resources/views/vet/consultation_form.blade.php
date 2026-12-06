@extends('layouts.staff-portal')
@section('content')

@php
    $urgencyColors = ['High' => '#b04a3a', 'Medium' => '#b7791f', 'Low' => '#4a7a1e'];

    // Inventory by lowercase name, for the medicine stock indicator.
    $stockMap = $inventoryItems->mapWithKeys(fn ($i) => [
        mb_strtolower($i->item_name) => ['name' => $i->item_name, 'unit' => $i->unit ?: 'pcs', 'qty' => (int) $i->quantity],
    ]);

    // Inventory by id, for the supplies list.
    $supplyMap = $inventoryItems->mapWithKeys(fn ($i) => [
        $i->id => ['name' => $i->item_name, 'unit' => $i->unit ?: 'pcs', 'qty' => (int) $i->quantity],
    ]);
@endphp

<style>
    .req { color:#c0392b; font-weight:700; }
    .cf-label { font-size:0.85rem; font-weight:600; display:block; margin:14px 0 4px; }
    .cf-input { width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; font-family:inherit; font-size:0.9rem; background:#fff; }
    .med-card { border:1.5px solid var(--line); border-radius:12px; padding:12px 14px 14px; margin-top:12px; background:#fcfbf7; }
    .med-head { display:flex; justify-content:space-between; align-items:center; }
    .med-head strong { color:var(--leaf-dark); font-size:0.88rem; }
    .med-remove { background:none; border:none; color:#b04a3a; cursor:pointer; font-size:0.8rem; font-weight:600; }
    .med-label { font-size:0.78rem; font-weight:600; display:block; margin:8px 0 3px; color:#4a463d; }
    .med-stock { font-size:0.76rem; margin-top:3px; }
    .sup-row { display:grid; grid-template-columns:2fr 0.7fr auto; gap:10px; align-items:end; margin-top:10px; }
</style>

<div style="margin-bottom:12px;">
    <a href="{{ route('vet.patient', ['pet' => $pet, 'tab' => 'consultations']) }}" class="pill-btn" style="text-decoration:none;">← Back to {{ $pet->pet_name }}'s record</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);"> New consultation</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">
            {{ $pet->pet_name }} · {{ $pet->species }}{{ $pet->breed ? ' · ' . $pet->breed : '' }} · Owner: {{ $pet->owner_formal_name }}
        </p>
    </div>
</div>

<div class="portal-grid" style="grid-template-columns:1.5fr 1fr; align-items:start;">
    <div class="panel">
        <form method="POST" action="{{ route('vet.consultation.store', $pet) }}" id="consultForm">
            @csrf
            <input type="hidden" name="appointment_id" value="{{ $appointmentId }}">

            <p style="font-size:0.75rem; color:#8a877c; margin:0;"><span class="req">*</span> Required field. Fill in at least one of the text fields, or add a medicine or supply.</p>

            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0 14px;">
                <div>
                    <label class="cf-label">Visit date <span class="req">*</span></label>
                    <input type="date" name="record_date" class="cf-input" value="{{ old('record_date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
                </div>
                <div>
                    <label class="cf-label">Weight (kg)</label>
                    <input type="number" step="0.01" min="0" name="weight_kg" class="cf-input" value="{{ old('weight_kg') }}" placeholder="{{ $pet->weight }}">
                </div>
                <div>
                    <label class="cf-label">Temperature (°C)</label>
                    <input type="number" step="0.1" min="30" max="45" name="temperature_c" class="cf-input" value="{{ old('temperature_c') }}">
                </div>
            </div>

            <label class="cf-label">Reason for the visit / complaint</label>
            <textarea name="reason" rows="3" class="cf-input" placeholder="Why did the owner bring {{ $pet->pet_name }}?">{{ old('reason', $suggestedReason) }}</textarea>

            <label class="cf-label">Examination findings</label>
            <textarea name="findings" rows="4" class="cf-input" placeholder="What you found on examination...">{{ old('findings') }}</textarea>

            <label class="cf-label">Diagnosis</label>
            <textarea name="diagnosis" rows="3" class="cf-input">{{ old('diagnosis') }}</textarea>

            <label class="cf-label">Treatment given / plan</label>
            <textarea name="treatment" rows="3" class="cf-input">{{ old('treatment') }}</textarea>

            <label class="cf-label"> Surgery / procedure performed (optional)</label>
            <input type="text" name="procedure_performed" maxlength="200" class="cf-input" value="{{ old('procedure_performed') }}" placeholder="e.g. Spay (ovariohysterectomy), wound suturing">
            <div style="font-size:0.74rem; color:#8a877c; margin-top:3px;">It goes on the pet's record and on the invoice. The front desk sets the price.</div>

            {{-- Supplies used --}}
            <div style="margin-top:20px; padding-top:6px; border-top:1px solid var(--line);">
                <h3 style="margin:12px 0 2px; font-size:0.98rem; color:var(--leaf-dark);"> Supplies used on {{ $pet->pet_name }}</h3>
                <p style="font-size:0.78rem; color:#8a877c; margin:0;">
                    Syringes, sutures, IV fluids and the like. They are taken from the inventory when you save, and added to the patient's invoice.
                </p>
                <div id="supList"></div>
                <button type="button" class="pill-btn" id="addSupBtn" style="margin-top:12px;">+ Add supply</button>
            </div>

            {{-- Medicines --}}
            <div style="margin-top:20px; padding-top:6px; border-top:1px solid var(--line);">
                <h3 style="margin:12px 0 2px; font-size:0.98rem; color:var(--leaf-dark);"> Medicines prescribed</h3>
                <p style="font-size:0.78rem; color:#8a877c; margin:0;">
                    Add each medicine on its own card. If a medicine is in the clinic inventory, you can take it from stock right here. It is logged in the Inventory activity history and added to the invoice.
                </p>

                <div id="medList"></div>
                <button type="button" class="pill-btn" id="addMedBtn" style="margin-top:12px;">+ Add medicine</button>

                <datalist id="medNames">
                    @foreach($inventoryItems as $i)
                        <option value="{{ $i->item_name }}">{{ $i->quantity }} {{ $i->unit }} in stock</option>
                    @endforeach
                </datalist>
                <datalist id="freqList">
                    <option value="Once a day"><option value="Twice a day"><option value="Three times a day">
                    <option value="Every 8 hours"><option value="Every 12 hours"><option value="As needed">
                </datalist>
                <datalist id="durList">
                    <option value="3 days"><option value="5 days"><option value="7 days"><option value="10 days">
                    <option value="14 days"><option value="30 days"><option value="Until finished">
                </datalist>
            </div>

            <label class="cf-label">Other medicines / notes (optional)</label>
            <textarea name="prescription" rows="2" class="cf-input" placeholder="Anything else the owner should know about the medicines...">{{ old('prescription') }}</textarea>

            <label class="cf-label">Follow-up date (optional)</label>
            <input type="date" name="follow_up_date" class="cf-input" style="max-width:220px;" value="{{ old('follow_up_date') }}" min="{{ now()->addDay()->format('Y-m-d') }}">

            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="submit" class="confirm-btn" style="width:auto; padding:11px 28px; margin:0;">Save consultation</button>
                <a href="{{ route('vet.patient', ['pet' => $pet, 'tab' => 'consultations']) }}" class="pill-btn" style="display:flex; align-items:center; text-decoration:none;">Cancel</a>
            </div>
            <p style="font-size:0.76rem; color:#8a877c; margin:10px 0 0;">The entry is added to {{ $pet->pet_name }}'s health record and appears on the pet owner's side right away. The owner views prescriptions with a one-time code.</p>
        </form>
    </div>

    {{-- For reference while writing the entry --}}
    <div>
        <div class="panel">
            <div class="panel-head"><h2> Owner's AI chat input</h2></div>
            @forelse($preConsultations as $p)
                <div style="border-bottom:1px solid var(--line); padding:10px 0; font-size:0.84rem;">
                    <div style="display:flex; justify-content:space-between; gap:6px;">
                        <strong>{{ $p->created_at->format('M d, Y') }}</strong>
                        <span style="background:{{ $urgencyColors[$p->urgency_level] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700;">{{ $p->urgency_level }}</span>
                    </div>
                    <div style="margin-top:3px;"><strong>Owner reported:</strong> {{ $p->symptoms }}</div>
                    <div style="color:#6b675e;"><strong>AI suggestion:</strong> {{ str_replace(' [AI-assisted]', '', $p->suggested_action) }}</div>
                </div>
            @empty
                <p style="color:#8a877c; font-size:0.85rem; margin:0;">The owner has not used the AI chat for this pet.</p>
            @endforelse
        </div>

        @if($lastRecord)
        <div class="panel">
            <div class="panel-head"><h2> Last consultation</h2></div>
            <div style="font-size:0.84rem;">
                <strong>{{ \Carbon\Carbon::parse($lastRecord->record_date)->format('M d, Y') }}</strong>
                <div><strong>Diagnosis:</strong> {{ $lastRecord->diagnosis ?: '—' }}</div>
                <div><strong>Treatment:</strong> {{ $lastRecord->treatment ?: '—' }}</div>
                @if($lastRecord->procedure_performed)<div><strong>Procedure:</strong> {{ $lastRecord->procedure_performed }}</div>@endif
                @if($lastRecord->prescription)<div style="white-space:pre-wrap;"><strong>Medicines:</strong> {{ $lastRecord->prescription }}</div>@endif
            </div>
        </div>
        @endif

        @if($pet->past_diseases)
        <div class="panel" style="background:var(--leaf-pale);">
            <div style="font-size:0.84rem;"><strong>Past diseases / notes from the owner:</strong> {{ $pet->past_diseases }}</div>
        </div>
        @endif
    </div>
</div>

<script>
const stock = @json($stockMap);
const supplyStock = @json($supplyMap);
const oldMedicines = @json(array_values(old('medicines', [])));
const oldSupplies = @json(array_values(old('supplies', [])));

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML.replace(/"/g, '&quot;');
}

// ======================= Supplies =======================
const supList = document.getElementById('supList');
const addSupBtn = document.getElementById('addSupBtn');
const MAX_SUP = 20;
let supIndex = 0;

function addSupply(v = {}) {
    const i = supIndex++;
    const row = document.createElement('div');
    row.className = 'sup-row';

    const options = Object.entries(supplyStock)
        .map(([id, s]) => `<option value="${id}" ${String(v.inventory_id) === String(id) ? 'selected' : ''} ${s.qty < 1 ? 'disabled' : ''}>${esc(s.name)} (${s.qty} ${esc(s.unit)})${s.qty < 1 ? ' – out of stock' : ''}</option>`)
        .join('');

    row.innerHTML = `
        <div>
            <label class="med-label" style="margin-top:0;">Item</label>
            <select name="supplies[${i}][inventory_id]" class="cf-input sup-item">
                <option value="">— Choose an item —</option>${options}
            </select>
        </div>
        <div>
            <label class="med-label" style="margin-top:0;">Quantity</label>
            <input type="number" min="1" name="supplies[${i}][quantity]" class="cf-input sup-qty" value="${esc(v.quantity)}">
        </div>
        <button type="button" class="med-remove" style="padding-bottom:10px;">Remove</button>
    `;

    const select = row.querySelector('.sup-item');
    const qty = row.querySelector('.sup-qty');
    select.addEventListener('change', () => {
        const item = supplyStock[select.value];
        qty.max = item ? item.qty : '';
    });
    if (v.inventory_id && supplyStock[v.inventory_id]) { qty.max = supplyStock[v.inventory_id].qty; }

    row.querySelector('.med-remove').addEventListener('click', () => {
        row.remove();
        addSupBtn.style.display = supList.querySelectorAll('.sup-row').length >= MAX_SUP ? 'none' : 'inline-block';
    });

    supList.appendChild(row);
    addSupBtn.style.display = supList.querySelectorAll('.sup-row').length >= MAX_SUP ? 'none' : 'inline-block';
}

addSupBtn.addEventListener('click', () => addSupply());
oldSupplies.forEach(s => addSupply(s));

// ======================= Medicines =======================
const medList = document.getElementById('medList');
const addMedBtn = document.getElementById('addMedBtn');
const MAX_MEDS = 15;
let medIndex = 0;

function addMedicine(v = {}) {
    const i = medIndex++;
    const card = document.createElement('div');
    card.className = 'med-card';

    card.innerHTML = `
        <div class="med-head">
            <strong class="med-title"></strong>
            <button type="button" class="med-remove">Remove</button>
        </div>

        <label class="med-label">Medicine</label>
        <input type="text" name="medicines[${i}][name]" list="medNames" maxlength="150" class="cf-input med-name" value="${esc(v.name)}" placeholder="Type or pick from the inventory" autocomplete="off">
        <div class="med-stock"></div>

        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0 10px;">
            <div>
                <label class="med-label">Dosage</label>
                <input type="text" name="medicines[${i}][dosage]" maxlength="100" class="cf-input" value="${esc(v.dosage)}" placeholder="e.g. 1 tablet">
            </div>
            <div>
                <label class="med-label">How often</label>
                <input type="text" name="medicines[${i}][frequency]" list="freqList" maxlength="100" class="cf-input" value="${esc(v.frequency)}" placeholder="e.g. Twice a day">
            </div>
            <div>
                <label class="med-label">For how long</label>
                <input type="text" name="medicines[${i}][duration]" list="durList" maxlength="100" class="cf-input" value="${esc(v.duration)}" placeholder="e.g. 7 days">
            </div>
        </div>

        <label class="med-label">Instructions</label>
        <input type="text" name="medicines[${i}][instructions]" maxlength="500" class="cf-input" value="${esc(v.instructions)}" placeholder="e.g. Give with food">

        <label class="med-label">Take from stock (quantity)</label>
        <input type="number" name="medicines[${i}][dispense_qty]" min="1" class="cf-input med-qty" style="max-width:160px;" value="${esc(v.dispense_qty)}" placeholder="optional">
    `;

    const nameInput = card.querySelector('.med-name');
    const qtyInput = card.querySelector('.med-qty');
    const stockNote = card.querySelector('.med-stock');

    // Shows whether the typed name is in the inventory, and limits the quantity to what is there.
    function refreshStock() {
        const key = nameInput.value.trim().toLowerCase();
        const item = key ? stock[key] : null;

        if (!key) {
            stockNote.textContent = '';
            qtyInput.disabled = true;
            qtyInput.value = '';
            return;
        }

        if (item) {
            stockNote.innerHTML = '<span style="color:#4a7a1e;">✔ In the inventory: ' + item.qty + ' ' + esc(item.unit) + ' in stock</span>';
            qtyInput.disabled = item.qty === 0;
            qtyInput.max = item.qty;
            if (item.qty === 0) { qtyInput.value = ''; }
        } else {
            stockNote.innerHTML = '<span style="color:#8a877c;">Not in the inventory. It will be recorded as a prescription only.</span>';
            qtyInput.disabled = true;
            qtyInput.value = '';
        }
    }

    nameInput.addEventListener('input', refreshStock);
    nameInput.addEventListener('change', refreshStock);

    card.querySelector('.med-remove').addEventListener('click', () => {
        card.remove();
        refreshMeds();
    });

    medList.appendChild(card);
    refreshStock();
    refreshMeds();
}

// Renumbers the cards and hides the add button at the limit.
function refreshMeds() {
    const cards = medList.querySelectorAll('.med-card');
    cards.forEach((c, n) => { c.querySelector('.med-title').textContent = 'Medicine ' + (n + 1); });
    addMedBtn.style.display = cards.length >= MAX_MEDS ? 'none' : 'inline-block';
}

addMedBtn.addEventListener('click', () => addMedicine());

// Rows come back after a validation error; otherwise start with one empty medicine card.
if (oldMedicines.length) {
    oldMedicines.forEach(m => addMedicine(m));
} else {
    addMedicine();
}
</script>
@endsection