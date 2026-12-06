@extends('layouts.frontdesk-portal')
@section('content')

<style>
    .req { color:#c0392b; font-weight:700; }
    .reg-label { font-size:0.85rem; font-weight:600; display:block; margin:10px 0 4px; }
    .reg-input { width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; font-family:inherit; background:#fff; }
    .pet-card { border:1.5px solid var(--line); border-radius:12px; padding:12px 16px 16px; margin-top:12px; background:#fcfbf7; }
    .pet-card-head { display:flex; justify-content:space-between; align-items:center; }
    .pet-card-head strong { color:var(--leaf-dark); font-size:0.9rem; }
    .pet-remove { background:none; border:none; color:#b04a3a; cursor:pointer; font-size:0.82rem; font-weight:600; }
    .reg-table { width:100%; border-collapse:collapse; font-size:0.85rem; }
    .reg-table th { text-align:left; color:#6b675e; font-weight:600; padding:8px 6px; border-bottom:1.5px solid var(--line); }
    .reg-table td { padding:9px 6px; border-bottom:1px solid var(--line); vertical-align:middle; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Registration</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Register a walk-in pet owner and their pets. Everything is saved and searchable in Admin → Records.</p>
    </div>
</div>

<div class="panel" style="max-width:820px;">
    <form method="POST" action="{{ route('frontdesk.quick_visit.store') }}">
        @csrf

        <h3 style="color:var(--leaf-dark); font-size:0.95rem; margin:0;">Owner Information</h3>
        <p style="font-size:0.75rem; color:#8a877c; margin:2px 0 0;"><span class="req">*</span> Required field</p>

        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0 12px;">
            <div>
                <label class="reg-label">Last Name <span class="req">*</span></label>
                <input class="reg-input" type="text" name="owner_last_name" value="{{ old('owner_last_name') }}" maxlength="50" required>
            </div>
            <div>
                <label class="reg-label">First Name <span class="req">*</span></label>
                <input class="reg-input" type="text" name="owner_first_name" value="{{ old('owner_first_name') }}" maxlength="50" required>
            </div>
            <div>
                <label class="reg-label">Middle Name</label>
                <input class="reg-input" type="text" name="owner_middle_name" value="{{ old('owner_middle_name') }}" maxlength="50" placeholder="Optional">
            </div>
        </div>

        <label class="reg-label">Contact Number</label>
        <input class="reg-input" type="text" name="owner_contact" value="{{ old('owner_contact') }}" maxlength="30" placeholder="+63 9XX XXX XXXX">

        <h3 style="color:var(--leaf-dark); font-size:0.95rem; margin:22px 0 0;">Pets</h3>
        <p style="font-size:0.8rem; color:#6b675e; margin:2px 0 0;">Register every pet the owner brought in.</p>

        <div id="petList"></div>
        <button type="button" class="pill-btn" id="addPetBtn" style="margin-top:12px;">+ Add another pet</button>

        <div class="portal-alert-success" style="margin-top:18px;">
            This owner won't have website login access yet. Their pets are saved, and you can create an online account later from the list below.
        </div>

        @if(session('duplicates'))
        <div style="margin-top:16px; background:#FFF6DD; border:1.5px solid #E3C76B; border-radius:12px; padding:14px 16px;">
            <strong style="color:#7A5A00;">Possible duplicate: this owner may already be registered</strong>
            <ul style="margin:8px 0; padding-left:20px; font-size:0.85rem;">
                @foreach(session('duplicates') as $d)
                    <li style="margin:4px 0;">
                        <a href="{{ $d['url'] }}" target="_blank" rel="noopener" style="font-weight:700; color:var(--leaf-dark);">{{ $d['name'] }}</a>
                        ({{ $d['kind'] === 'account' ? 'online account' : 'walk-in' }}{{ $d['contact'] ? ' · ' . $d['contact'] : '' }})
                        · pets: {{ implode(', ', $d['pets']) ?: 'none yet' }}
                    </li>
                @endforeach
            </ul>
            <label style="display:flex; align-items:flex-start; gap:8px; font-size:0.84rem; cursor:pointer;">
                <input type="checkbox" name="allow_duplicate" value="1" style="width:18px; height:18px; padding:0; margin:2px 0 0; flex:none;">
                <span>This is a different person (or a different pet). Register anyway.</span>
            </label>
        </div>
        @endif

        <label style="display:flex; align-items:flex-start; gap:10px; margin-top:16px; font-size:0.84rem; line-height:1.5; cursor:pointer;">
            <input type="checkbox" name="consent" value="1" required {{ old('consent') ? 'checked' : '' }} style="width:18px; height:18px; padding:0; margin:2px 0 0; flex:none;">
            <span>The pet owner has been given the
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" style="font-weight:700; color:var(--leaf-dark);">Terms of Service</a> and the
                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" style="font-weight:700; color:var(--leaf-dark);">Privacy Policy</a> and agrees to them.
                They consent to the clinic collecting and storing their information and their pets' health records, and sharing them with the clinic's veterinarians and staff
                and with the services that make the system work, as explained in the Privacy Policy. <strong style="color:#B3392B;">*</strong></span>
        </label>

        <button class="confirm-btn">Register Owner &amp; Pets</button>
    </form>
</div>

<div class="panel" style="max-width:820px;">
    <div class="panel-head"><h2>Recently registered walk-ins</h2></div>

    @if($recentPets->isEmpty())
        <p style="font-size:0.85rem; color:#8a877c;">No walk-in registrations yet.</p>
    @else
        <table class="reg-table">
            <thead>
                <tr>
                    <th>Pet</th>
                    <th>Owner</th>
                    <th>Contact</th>
                    <th>Registered</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentPets as $p)
                <tr>
                    <td>
                        <strong>{{ $p->pet_name }}</strong><br>
                        <span style="color:#8a877c; font-size:0.78rem;">{{ $p->species }}{{ $p->size_label ? ' · ' . $p->size_label : '' }}</span>
                    </td>
                    <td>{{ $p->guest_owner_formal_name }}</td>
                    <td>{{ $p->guest_owner_contact ?: '—' }}</td>
                    <td>{{ $p->created_at->format('M d, Y') }}</td>
                    <td style="text-align:right; white-space:nowrap;">
                        <a href="{{ route('frontdesk.create_account', $p) }}" class="pill-btn">Create online account</a>
                        <a href="{{ route('frontdesk.billing', ['search' => $p->pet_name]) }}" class="pill-btn">Billing</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

<script>
const speciesOptions = @json($speciesOptions).concat(['Other']);
const sizeOptions = @json(\App\Models\Pet::SIZES);
const initialPets = @json(array_values(old('pets', [[]])));
const petList = document.getElementById('petList');
const addPetBtn = document.getElementById('addPetBtn');
let petIndex = 0;

// Escapes text for use inside HTML and attribute values.
function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML.replace(/"/g, '&quot;');
}

function sizeFromWeight(kg) {
    if (!kg || kg <= 0) return '';
    return kg < 10 ? 'small' : kg < 25 ? 'medium' : kg < 40 ? 'large' : 'extra_large';
}

function addPet(v = {}) {
    const i = petIndex++;
    const card = document.createElement('div');
    card.className = 'pet-card';

    const speciesHtml = speciesOptions
        .map(s => `<option value="${esc(s)}" ${v.species === s ? 'selected' : ''}>${esc(s)}</option>`)
        .join('');
    const sizeHtml = Object.entries(sizeOptions)
        .map(([value, label]) => `<option value="${value}" ${v.size === value ? 'selected' : ''}>${esc(label)}</option>`)
        .join('');
    const sexHtml = ['', 'Male', 'Female']
        .map(s => `<option value="${s}" ${v.sex === s ? 'selected' : ''}>${s || '— Select —'}</option>`)
        .join('');
    const showOther = v.species === 'Other';

    card.innerHTML = `
        <div class="pet-card-head">
            <strong class="pet-title"></strong>
            <button type="button" class="pet-remove">Remove</button>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 12px;">
            <div>
                <label class="reg-label">Pet Name <span class="req">*</span></label>
                <input class="reg-input" type="text" name="pets[${i}][pet_name]" value="${esc(v.pet_name)}" maxlength="100" required>
            </div>
            <div>
                <label class="reg-label">Species <span class="req">*</span></label>
                <select class="reg-input species-select" name="pets[${i}][species]" required>
                    <option value="">— Select —</option>${speciesHtml}
                </select>
                <input class="reg-input species-other" type="text" name="pets[${i}][species_other]" value="${esc(v.species_other)}" placeholder="Please specify" maxlength="50" style="margin-top:6px; display:${showOther ? 'block' : 'none'};" ${showOther ? 'required' : ''}>
            </div>
            <div>
                <label class="reg-label">Size <span class="req">*</span></label>
                <select class="reg-input size-select" name="pets[${i}][size]" required>
                    <option value="">— Select —</option>${sizeHtml}
                </select>
            </div>
            <div>
                <label class="reg-label">Weight (kg)</label>
                <input class="reg-input weight-input" type="number" step="0.01" min="0" name="pets[${i}][weight]" value="${esc(v.weight)}">
            </div>
            <div>
                <label class="reg-label">Breed</label>
                <input class="reg-input" type="text" name="pets[${i}][breed]" value="${esc(v.breed)}" maxlength="100">
            </div>
            <div>
                <label class="reg-label">Sex</label>
                <select class="reg-input" name="pets[${i}][sex]">${sexHtml}</select>
            </div>
            <div>
                <label class="reg-label">Color / Markings</label>
                <input class="reg-input" type="text" name="pets[${i}][color]" value="${esc(v.color)}" maxlength="50">
            </div>
            <div>
                <label class="reg-label">Date of Birth</label>
                <input class="reg-input" type="date" name="pets[${i}][birthdate]" value="${esc(v.birthdate)}">
            </div>
        </div>`;

    const speciesSelect = card.querySelector('.species-select');
    const speciesOther = card.querySelector('.species-other');
    speciesSelect.addEventListener('change', function () {
        const isOther = this.value === 'Other';
        speciesOther.style.display = isOther ? 'block' : 'none';
        speciesOther.required = isOther;
        if (!isOther) speciesOther.value = '';
    });

    // Suggest a size from the weight (staff can still change it).
    const sizeSelect = card.querySelector('.size-select');
    sizeSelect.addEventListener('change', () => { sizeSelect.dataset.touched = '1'; });
    card.querySelector('.weight-input').addEventListener('input', function () {
        const suggested = sizeFromWeight(parseFloat(this.value));
        if (suggested && !sizeSelect.dataset.touched) sizeSelect.value = suggested;
    });

    card.querySelector('.pet-remove').addEventListener('click', () => {
        card.remove();
        refreshPets();
    });

    petList.appendChild(card);
    refreshPets();
}

// Renumbers the cards and hides "Remove" when only one pet is left.
function refreshPets() {
    const cards = petList.querySelectorAll('.pet-card');
    cards.forEach((c, n) => {
        c.querySelector('.pet-title').textContent = 'Pet ' + (n + 1);
        c.querySelector('.pet-remove').style.display = cards.length > 1 ? 'inline' : 'none';
    });
    addPetBtn.style.display = cards.length >= 10 ? 'none' : 'inline-block';
}

addPetBtn.addEventListener('click', () => addPet());
initialPets.forEach(p => addPet(p));
</script>
@endsection