@extends('layouts.frontdesk-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Link RFID Tag & Generate QR</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Scan a blank tag's serial number and attach it to a pet — a QR code is generated automatically</p>
    </div>
</div>

<div class="portal-grid">
    <div class="panel">
        <div class="panel-head"><h2>Link New Tag</h2></div>
        <form method="POST" action="{{ route('frontdesk.link_tag.store') }}">
            @csrf
            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Pet</label>
            <select name="pet_id" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                <option value="">-- Select Pet --</option>
                @foreach($pets as $p)
                    <option value="{{ $p->id }}">{{ $p->pet_name }} ({{ $p->owner_name }}){{ $p->is_guest ? ' — not registered' : '' }}</option>
                @endforeach
            </select>

            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">RFID Serial Number</label>
            <input type="text" name="rfid_serial" placeholder="e.g. A1B2C3D4" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:14px;">

            <button class="confirm-btn">Link Tag & Generate QR</button>
        </form>
    </div>

    @if(session('linked_pet'))
    @php $linkedPet = session('linked_pet'); @endphp
    <div class="panel" style="text-align:center;">
        <div class="panel-head" style="justify-content:center;"><h2>QR Ready to Print</h2></div>
        <div id="qr-code" style="display:flex; justify-content:center; margin:16px 0;"></div>
        <p><strong>{{ $linkedPet->pet_name }}</strong></p>
        <p style="font-size:0.8rem; color:#8a877c; word-break:break-all;">{{ url('/pet/' . $linkedPet->qr_uuid) }}</p>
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
