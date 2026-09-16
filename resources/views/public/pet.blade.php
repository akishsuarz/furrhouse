@extends('layouts.auth')
@section('content')
<div style="min-height:100vh; display:flex; align-items:center; justify-content:center; background:var(--auth-cream); padding:20px;">
    <div style="max-width:340px; width:100%; background:white; border-radius:20px; padding:24px; box-shadow:0 10px 30px rgba(0,0,0,0.08); text-align:center;">
        <img src="{{ asset('images/furrhouse-logo.jpeg') }}" style="width:44px; margin-bottom:10px;">

        <div style="background:#FBE7E2; color:#A23A2C; border:1px solid #F2C6BD; border-radius:8px; padding:8px; font-size:0.85rem; font-weight:700; margin-bottom:16px;">
            ⚠ LOST PET — Please Help!
        </div>

        <div style="width:100px; height:100px; border-radius:50%; margin:0 auto 12px; overflow:hidden; background:var(--leaf-pale); display:flex; align-items:center; justify-content:center; font-size:2.4rem;">
            @if($photo_url)
                <img src="{{ $photo_url }}" style="width:100%; height:100%; object-fit:cover;">
            @else
                🐾
            @endif
        </div>

        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0;">{{ $pet_name }}</h1>
        <p style="color:#6b675e; font-size:0.88rem; margin:2px 0 16px;">
            {{ $breed ?: $species }}{{ $sex ? ' - ' . $sex : '' }}{{ $color ? ' - ' . $color : '' }}
        </p>

        <div style="border:1px solid var(--auth-line); border-radius:10px; padding:12px; text-align:left; font-size:0.85rem; margin-bottom:14px;">
            <strong style="color:var(--leaf-dark);">PET DETAILS</strong>
            <div style="margin-top:6px; display:grid; grid-template-columns:auto 1fr; gap:4px 10px;">
                <span style="color:#8a877c;">Breed:</span><span>{{ $breed ?: $species }}</span>
                <span style="color:#8a877c;">Color:</span><span>{{ $color ?: '—' }}</span>
                <span style="color:#8a877c;">Sex:</span><span>{{ $sex ?: '—' }}</span>
                <span style="color:#8a877c;">Age:</span><span>{{ $age ?: '—' }}</span>
            </div>
        </div>

        <div style="border:1px solid var(--auth-line); border-radius:10px; padding:12px; text-align:left; font-size:0.85rem; margin-bottom:16px;">
            <strong style="color:var(--leaf-dark);">OWNER CONTACT</strong>
            <div style="margin-top:4px;">{{ $owner_name }}</div>
            <div>{{ $owner_contact ?: 'Not provided' }}</div>
        </div>

        @if($owner_contact)
        <a href="tel:{{ $owner_contact }}" style="display:block; background:var(--leaf); color:white; padding:12px; border-radius:999px; text-decoration:none; font-weight:700; font-size:0.92rem;">
            📞 Call Owner Now
        </a>
        @endif

        <p style="font-size:0.72rem; color:#a09c8f; margin-top:14px;">
            Powered by Furrhouse Veterinary Clinic — medical records are private and not shown here.
        </p>
    </div>
</div>
@endsection
