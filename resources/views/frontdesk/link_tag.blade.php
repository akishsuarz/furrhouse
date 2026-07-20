@extends('layouts.app')
@section('content')
<h1>Link RFID Tag & Generate QR Code</h1>
<p style="color:var(--muted);">Scan a blank RFID tag's serial number and attach it to a pet's record. A QR code linking to the pet's public profile is generated automatically — print it and stick it to the tag.</p>

<div class="grid-2">
    <div class="card">
        <h2>Link New Tag</h2>
        <form method="POST" action="{{ route('frontdesk.link_tag.store') }}">
            @csrf
            <label>Pet</label>
            <select name="pet_id" required>
                <option value="">-- Select Pet --</option>
                @foreach($pets as $p)
                    <option value="{{ $p->id }}">{{ $p->pet_name }} (Owner: {{ $p->owner->full_name }})</option>
                @endforeach
            </select>

            <label>RFID Serial Number</label>
            <input type="text" name="rfid_serial" placeholder="e.g. A1B2C3D4" required>

            <button class="btn" style="margin-top:16px;">Link Tag & Generate QR</button>
        </form>
    </div>

    @if(session('linked_pet'))
    @php $linkedPet = session('linked_pet'); @endphp
    <div class="card" style="text-align:center;">
        <h2>QR Ready to Print</h2>
        <div id="qr-code" style="display:flex; justify-content:center; margin:16px 0;"></div>
        <p><strong>{{ $linkedPet->pet_name }}</strong></p>
        <p style="font-size:0.85rem; color:var(--muted); word-break:break-all;">
            {{ url('/pet/' . $linkedPet->qr_uuid) }}
        </p>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        new QRCode(document.getElementById("qr-code"), {
            text: "{{ url('/pet/' . $linkedPet->qr_uuid) }}",
            width: 180,
            height: 180
        });
    </script>
    @endif
</div>
@endsection
