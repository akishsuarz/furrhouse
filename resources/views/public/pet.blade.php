@extends('layouts.app')
@section('content')
<div class="card" style="max-width:450px; margin:0 auto; text-align:center;">
    <h1>🐾 {{ $pet_name }}</h1>
    <p><strong>Species:</strong> {{ $species }}</p>
    <p><strong>Breed:</strong> {{ $breed }}</p>
    <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
    <p>If you found this pet, please contact the owner:</p>
    <p style="font-size:1.3rem; font-weight:700; color:var(--clay);">{{ $owner_contact }}</p>
    <p style="font-size:0.85rem; color:var(--muted); margin-top:20px;">
        Or call Furrhouse Veterinary Clinic for assistance.
    </p>
</div>
@endsection
