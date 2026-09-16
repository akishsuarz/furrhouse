@extends('layouts.client-portal')
@section('content')

<div class="portal-greeting">
    <h1>▤ Lost Pet QR Code</h1>
    <p>No login needed for anyone who scans it — only your pet's appearance and your contact info are shown.</p>
</div>

@if($petsWithoutRfid->isNotEmpty())
<div class="panel" style="background:#F3ECE1; border-color:#C9A96A; margin-bottom:16px;">
    <p style="font-size:0.85rem; color:#8A6D3B; margin:0;">
        🔒 <strong>{{ $petsWithoutRfid->pluck('pet_name')->implode(', ') }}</strong>
        {{ $petsWithoutRfid->count() > 1 ? "don't" : "doesn't" }} have an RFID tag linked yet — QR codes are only generated once a tag is linked at the clinic during a visit.
    </p>
</div>
@endif

@if($pets->isEmpty())
    <div class="panel">
        <p style="color:#6b675e;">
            @if($petsWithoutRfid->isNotEmpty())
                None of your pets have an RFID tag linked yet. Visit the clinic so front desk can link one — your QR code will appear here automatically afterward.
            @else
                You don't have any pets registered yet. <a href="{{ route('client.my_pets') }}">Add one first</a>, then visit the clinic to get an RFID tag linked.
            @endif
        </p>
    </div>
@else
<div style="display:grid; grid-template-columns:1fr 1.1fr 1fr; gap:16px; align-items:start;">

    {{-- Select Pet + QR --}}
    <div>
        <div class="panel">
            <div class="panel-head"><h2>Select Pet</h2></div>
            @foreach($pets as $pet)
            <div class="select-card pet-select-card {{ $loop->first ? 'checked' : '' }}" data-pet-select="{{ $pet->id }}" style="display:flex; align-items:center; gap:10px; cursor:pointer;">
                <div class="pet-avatar" style="width:36px; height:36px;">
                    @if($pet->photo_url)
                        <img src="{{ $pet->photo_url }}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                    @else
                        🐾
                    @endif
                </div>
                <div>
                    <div class="title">{{ strtoupper($pet->pet_name) }}</div>
                    <div class="sub">{{ $pet->breed ?: $pet->species }} - {{ $pet->age ?? '—' }}</div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="panel" style="text-align:center;">
            <div class="panel-head" style="justify-content:center;"><h2 id="qrTitle">QR CODE</h2></div>
            <div id="qrDisplay" style="padding:12px; background:white; display:inline-block; border:1px solid var(--line); border-radius:10px;"></div>
            <p style="font-size:0.8rem; color:#6b675e; margin-top:10px;">Scan with any phone camera.<br>No app needed. No login required.</p>
            <div style="display:flex; gap:8px; justify-content:center; margin-top:12px;">
                <button class="pill-btn" onclick="downloadQr()">⬇ Download</button>
                <button class="pill-btn" onclick="printQr()">🖨 Print</button>
            </div>
        </div>
    </div>

    {{-- Phone preview --}}
    <div class="panel">
        <div class="panel-head"><h2>👁 What the finder sees when they scan</h2></div>
        <div style="max-width:260px; margin:0 auto; border:10px solid var(--charcoal); border-radius:28px; overflow:hidden; background:white;">
            <div style="background:#fde;"></div>
            <div style="padding:16px; text-align:center;">
                <img src="{{ asset('images/furrhouse-logo.jpeg') }}" style="width:36px; margin-bottom:8px;">
                <div style="background:#FBE7E2; color:var(--danger); border:1px solid #F2C6BD; border-radius:6px; padding:5px; font-size:0.72rem; font-weight:700; margin-bottom:10px;">
                    ⚠ LOST PET - Please Help!
                </div>
                <div id="previewPhoto" style="width:70px; height:70px; border-radius:50%; background:var(--leaf-pale); margin:0 auto 8px; display:flex; align-items:center; justify-content:center; font-size:1.6rem; overflow:hidden;">🐾</div>
                <div id="previewName" style="font-weight:700; font-size:1rem;">—</div>
                <div id="previewSub" style="font-size:0.78rem; color:#6b675e; margin-bottom:10px;">—</div>

                <div style="border:1px solid var(--line); border-radius:8px; padding:8px; text-align:left; font-size:0.76rem; margin-bottom:8px;">
                    <strong>PET DETAILS</strong><br>
                    Breed: <span id="previewBreed">—</span><br>
                    Color: <span id="previewColor">—</span><br>
                    Sex: <span id="previewSex">—</span><br>
                    Age: <span id="previewAge">—</span>
                </div>
                <div style="border:1px solid var(--line); border-radius:8px; padding:8px; text-align:left; font-size:0.76rem; margin-bottom:10px;">
                    <strong>OWNER CONTACT</strong><br>
                    <span id="previewOwner">—</span><br>
                    <span id="previewPhone">—</span>
                </div>
                <div style="background:var(--leaf); color:white; border-radius:999px; padding:7px; font-size:0.78rem; font-weight:700;">📞 CALL OWNER NOW</div>
                <p style="font-size:0.62rem; color:#a09c8f; margin-top:8px;">Powered by Furrhouse VCMS — medical records are private and not shown here.</p>
            </div>
        </div>
    </div>

    {{-- Info panels --}}
    <div>
        <div class="panel">
            <div class="panel-head"><h2>❗ How it works</h2></div>
            <ol style="font-size:0.84rem; padding-left:18px; margin:0;">
                <li style="margin-bottom:10px;"><strong>Print or attach QR</strong><br>Print the QR and attach it to your pet's collar or tag.</li>
                <li style="margin-bottom:10px;"><strong>Someone scans your QR</strong><br>Anyone with a smartphone can scan — no app or login needed.</li>
                <li style="margin-bottom:10px;"><strong>They see your contact</strong><br>Pet photo, breed, color, and your phone number are shown. Medical records stay private.</li>
                <li><strong>One tap to call you</strong><br>The "Call Owner Now" button lets them reach you instantly.</li>
            </ol>
        </div>

        <div class="panel" style="background:var(--leaf-pale); border-color:var(--leaf);">
            <div class="panel-head"><h2>Privacy & Safety</h2></div>
            <ul style="font-size:0.84rem; padding-left:18px; margin:0;">
                <li style="margin-bottom:6px;">Medical records are never shown on the public scan page</li>
                <li style="margin-bottom:6px;">Only pet appearance and owner contact number are visible</li>
                <li style="margin-bottom:6px;">Each pet has its own unique QR link — it can't be reused for another pet</li>
                <li>Info shown updates automatically if you edit your pet's profile, no need to reprint</li>
            </ul>
        </div>
    </div>
</div>
@endif

@php
    $petsJs = $pets->map(function ($p) {
        return [
            'id' => $p->id,
            'name' => $p->pet_name,
            'breed' => $p->breed,
            'species' => $p->species,
            'color' => $p->color,
            'sex' => $p->sex,
            'age' => $p->age,
            'photo' => $p->photo_url,
            'ownerName' => $p->owner->full_name ?? '',
            'ownerPhone' => $p->owner->contact_number ?? '',
            'url' => route('pet.public', $p->qr_uuid),
        ];
    });
@endphp
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const petsData = @json($petsJs);

let currentQr = null;

function renderPet(pet) {
    document.getElementById('qrTitle').textContent = 'QR CODE — ' + pet.name.toUpperCase();
    document.getElementById('qrDisplay').innerHTML = '';
    currentQr = new QRCode(document.getElementById('qrDisplay'), { text: pet.url, width: 190, height: 190 });

    document.getElementById('previewPhoto').innerHTML = pet.photo ? `<img src="${pet.photo}" style="width:100%;height:100%;object-fit:cover;">` : '🐾';
    document.getElementById('previewName').textContent = pet.name.toUpperCase();
    document.getElementById('previewSub').textContent = `${pet.breed || pet.species} - ${pet.sex || ''} - ${pet.color || ''}`;
    document.getElementById('previewBreed').textContent = pet.breed || pet.species || '—';
    document.getElementById('previewColor').textContent = pet.color || '—';
    document.getElementById('previewSex').textContent = pet.sex || '—';
    document.getElementById('previewAge').textContent = pet.age || '—';
    document.getElementById('previewOwner').textContent = pet.ownerName;
    document.getElementById('previewPhone').textContent = pet.ownerPhone;
}

document.querySelectorAll('[data-pet-select]').forEach(card => {
    card.addEventListener('click', () => {
        document.querySelectorAll('[data-pet-select]').forEach(c => c.classList.remove('checked'));
        card.classList.add('checked');
        const pet = petsData.find(p => p.id == card.dataset.petSelect);
        renderPet(pet);
    });
});

function getQrImageSrc() {
    const img = document.querySelector('#qrDisplay img');
    const canvas = document.querySelector('#qrDisplay canvas');
    if (canvas) return canvas.toDataURL('image/png');
    if (img) return img.src;
    return null;
}

function downloadQr() {
    const src = getQrImageSrc();
    if (!src) return;
    const activeName = document.querySelector('[data-pet-select].checked')?.querySelector('.title')?.textContent || 'pet';
    const a = document.createElement('a');
    a.href = src;
    a.download = `furrhouse-qr-${activeName.toLowerCase()}.png`;
    a.click();
}

function printQr() {
    const src = getQrImageSrc();
    if (!src) return;
    const activeName = document.querySelector('[data-pet-select].checked')?.querySelector('.title')?.textContent || '';
    const w = window.open('', '_blank');
    w.document.write(`
        <html><head><title>Print QR</title></head>
        <body style="text-align:center; font-family:sans-serif; padding-top:40px;">
            <h3>${activeName}</h3>
            <img src="${src}" style="width:220px; height:220px;">
            <p style="font-size:12px; color:#666;">Furrhouse Veterinary Clinic</p>
            <script>window.onload = () => { window.print(); }<\/script>
        </body></html>
    `);
    w.document.close();
}

if (petsData.length > 0) renderPet(petsData[0]);
</script>
@endsection
