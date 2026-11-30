@extends('layouts.client-portal')
@section('content')

<style>
    .req { color:#c0392b; font-weight:700; }
    .field-hint { font-size:0.74rem; color:#8a877c; margin:-8px 0 12px; }
</style>

<div class="portal-greeting">
    <h1>My Pet Records</h1>
    <p>Your pets' health records, vaccinations and basic info.</p>
</div>

<div class="portal-grid">
    <div>
        @forelse($pets as $pet)
        <div class="panel">
            <div class="panel-head">
                <h2>
                    @if($pet->photo_url)
                        <img src="{{ $pet->photo_url }}" alt="{{ $pet->pet_name }}" style="width:28px; height:28px; border-radius:50%; object-fit:cover; vertical-align:middle; margin-right:6px;">
                    @else
                        
                    @endif
                    {{ $pet->pet_name }}
                </h2>
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <a href="{{ route('client.pet.show', $pet) }}" class="pill-btn">View Full Profile</a>
                    @if($pet->hasQr())
                        <a href="{{ route('pet.public', $pet->qr_uuid) }}" target="_blank" class="pill-btn">Preview public page</a>
                    @else
                        <span class="pill-btn" style="background:#F3ECE1; color:#8A6D3B;">No RFID tag yet</span>
                    @endif
                </div>
            </div>

            <div style="display:flex; gap:18px; align-items:flex-start; margin-bottom:14px;">
                <div style="text-align:center; flex-shrink:0;">
                    @if($pet->hasQr())
                        <div id="qr-{{ $pet->id }}" style="padding:8px; background:white; border:1px solid var(--line); border-radius:8px; display:inline-block;"></div>
                        <div style="font-size:0.72rem; color:#8a877c; margin-top:4px;">Scan to identify {{ $pet->pet_name }}</div>
                    @else
                        <div style="width:100px; height:100px; background:#F3ECE1; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.6rem;"></div>
                        <div style="font-size:0.68rem; color:#8a877c; margin-top:4px; max-width:100px;">Visit the clinic to link an RFID tag and unlock this pet's QR code</div>
                    @endif
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px 18px; font-size:0.88rem; flex:1;">
                    <div><strong>Species:</strong> {{ $pet->species }}</div>
                    <div><strong>Breed:</strong> {{ $pet->breed ?: '—' }}</div>
                    <div><strong>Size:</strong> {{ $pet->size_label ?: '—' }}</div>
                    <div><strong>Color:</strong> {{ $pet->color ?: '—' }}</div>
                    <div><strong>Sex:</strong> {{ $pet->sex ?: '—' }}</div>
                    <div><strong>Birthdate:</strong> {{ $pet->birthdate ? \Carbon\Carbon::parse($pet->birthdate)->format('M d, Y') : '—' }}</div>
                    <div><strong>Weight:</strong> {{ $pet->weight ? $pet->weight . ' kg' : '—' }}</div>
                </div>
            </div>

            @if($pet->past_diseases)
            <div style="background:var(--leaf-pale); border-radius:8px; padding:10px 12px; font-size:0.85rem; margin-bottom:10px;">
                <strong>Past diseases / notes:</strong> {{ $pet->past_diseases }}
            </div>
            @endif

            <h3 style="font-size:0.88rem; margin:14px 0 6px;">Medical Records</h3>
            @forelse($pet->medicalRecords as $r)
                <div style="border-bottom:1px solid var(--line); padding:8px 0; font-size:0.85rem;">
                    <strong>{{ $r->record_date }}</strong> — {{ $r->diagnosis ?: 'No diagnosis noted' }}
                    @if($r->prescription)
                        <a href="{{ route('client.prescription.otp', $r) }}" class="pill-btn" style="margin-left:8px;">View Prescription</a>
                    @endif
                </div>
            @empty
                <p style="font-size:0.85rem; color:#6b675e;">No medical records yet.</p>
            @endforelse
        </div>
        @empty
        <div class="panel">
            <p style="color:#6b675e; font-size:0.9rem;">No pets registered yet — add your first one using the form.</p>
        </div>
        @endforelse
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2>+ Add a Pet</h2></div>
            <p style="font-size:0.75rem; color:#8a877c; margin:-6px 0 10px;"><span class="req">*</span> Required field</p>

            <form method="POST" action="{{ route('client.my_pets.store') }}" enctype="multipart/form-data">
                @csrf
                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Pet Photo</label>
                <input type="file" name="photo" accept="image/*" style="width:100%; margin-bottom:12px;">

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Pet Name <span class="req">*</span></label>
                <input type="text" name="pet_name" value="{{ old('pet_name') }}" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Species <span class="req">*</span></label>
                <select name="species_select" id="speciesSelect" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:8px;">
                    <option value="">-- Select Species --</option>
                    @foreach($speciesOptions as $sp)
                        <option value="{{ $sp }}" {{ old('species_select') === $sp ? 'selected' : '' }}>{{ $sp }}</option>
                    @endforeach
                    <option value="Other" {{ old('species_select') === 'Other' ? 'selected' : '' }}>Other</option>
                </select>

                <input type="text" name="species_other" id="speciesOtherInput" value="{{ old('species_other') }}" placeholder="Please specify species"
                       style="display:{{ old('species_select') === 'Other' ? 'block' : 'none' }}; width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Size <span class="req">*</span></label>
                <select name="size" id="sizeSelect" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                    <option value="">-- Select size --</option>
                    @foreach(\App\Models\Pet::SIZES as $value => $label)
                        <option value="{{ $value }}" {{ old('size') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="field-hint">Used to price grooming. Enter the weight below and we'll suggest a size.</div>

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Breed</label>
                <input type="text" name="breed" value="{{ old('breed') }}" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Color</label>
                <input type="text" name="color" value="{{ old('color') }}" placeholder="e.g. Brown, White, Black" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Sex</label>
                <select name="sex" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                    <option value="Male" {{ old('sex') === 'Male' ? 'selected' : '' }}>Male</option>
                    <option value="Female" {{ old('sex') === 'Female' ? 'selected' : '' }}>Female</option>
                </select>

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Birthdate</label>
                <input type="date" name="birthdate" value="{{ old('birthdate') }}" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Weight (kg)</label>
                <input type="number" step="0.01" name="weight" id="weightInput" value="{{ old('weight') }}" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Past Diseases / Notes</label>
                <textarea name="past_diseases" rows="3" placeholder="e.g. previous ear infection, allergy to chicken..." style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:14px; font-family:inherit;">{{ old('past_diseases') }}</textarea>

                <button type="submit" class="confirm-btn">Add Pet</button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const petQrData = @json($pets->filter(fn($p) => $p->hasQr())->map(fn($p) => ['id' => $p->id, 'url' => route('pet.public', $p->qr_uuid)])->values());

petQrData.forEach(pet => {
    const el = document.getElementById('qr-' + pet.id);
    if (el) {
        new QRCode(el, { text: pet.url, width: 100, height: 100 });
    }
});

// "Other" species needs a text box, and the box becomes required.
const speciesSelect = document.getElementById('speciesSelect');
const speciesOther = document.getElementById('speciesOtherInput');
speciesSelect.addEventListener('change', () => {
    speciesOther.style.display = speciesSelect.value === 'Other' ? 'block' : 'none';
    speciesOther.required = speciesSelect.value === 'Other';
});
speciesOther.required = speciesSelect.value === 'Other';

// Suggest a size from the weight (the owner can still change it).
const sizeSelect = document.getElementById('sizeSelect');
sizeSelect.addEventListener('change', () => { sizeSelect.dataset.touched = '1'; });
document.getElementById('weightInput').addEventListener('input', function () {
    const kg = parseFloat(this.value);
    if (!kg || kg <= 0 || sizeSelect.dataset.touched) return;
    sizeSelect.value = kg < 10 ? 'small' : kg < 25 ? 'medium' : kg < 40 ? 'large' : 'extra_large';
});
</script>
@endsection