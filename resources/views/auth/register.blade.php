@extends('layouts.auth')
@section('content')
<div class="auth-screen">
    <div class="auth-brand auth-brand-photo" style="background-size: cover; background-position: center; background-repeat: no-repeat;">
    <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse Veterinary Clinic" class="auth-logo" style="filter:none; background:white; border-radius:12px; padding:6px;">
    
         <h2 style="font-family:'Fredoka',sans-serif; margin:14px 0 4px; color: #ffffff; text-shadow: 0 2px 4px rgba(0,0,0,0.4);">
        Create your<br>pet owner <em style="font-family:'Caveat',cursive; font-style:normal; color:#e2f1d8;">account</em>
         </h2>
    
         <p class="auth-subtext" style="max-width:260px; color:rgba(255,255,255,0.9); text-shadow: 0 1px 3px rgba(0,0,0,0.4);">
        Join the Furrhouse community and unlock online appointments, AI screening, and digital health records for your pets.
         </p>

        <div style="display:flex; flex-direction:column; gap:8px; margin-top:20px; width:100%; max-width:270px;">
            <div style="background:rgba(255,255,255,0.15); border-radius:8px; padding:9px 14px; font-size:0.82rem; color:#ffffff;">📅 Book appointments online</div>
             <div style="background:rgba(255,255,255,0.15); border-radius:8px; padding:9px 14px; font-size:0.82rem; color:#ffffff;">💬 AI symptom screening</div>
             <div style="background:rgba(255,255,255,0.15); border-radius:8px; padding:9px 14px; font-size:0.82rem; color:#ffffff;">📋 View pet health records</div>
             <div style="background:rgba(255,255,255,0.15); border-radius:8px; padding:9px 14px; font-size:0.82rem; color:#ffffff;">▤ Lost pet QR code</div>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="auth-form-wrap" style="max-width:440px;">
            <div style="margin-bottom: 20px;">
            <p style="font-size:0.82rem; margin:0 0 6px 0; text-align:right;">
        Already have an account? <a href="{{ route('login') }}" style="color:var(--leaf-dark); font-weight:600;">Sign in</a>
             </p>
         <h1 style="margin:0;">Tell us about you & your pet! 🐾</h1>
    </div>

            <div style="display:flex; align-items:center; justify-content:center; gap:8px; margin-bottom:24px;">
                <span id="stepLabel1" style="font-size:0.8rem; font-weight:700; color:var(--leaf-dark);">👤 Your Info</span>
                <div style="width:40px; height:2px; background:var(--leaf);"></div>
                <span id="stepLabel2" style="font-size:0.8rem; font-weight:700; color:#a09c8f;">🐾 Pet Info</span>
                <div style="width:40px; height:2px; background:var(--auth-line);"></div>
                <span style="font-size:0.8rem; color:#a09c8f;">✓ Done</span>
            </div>

            @if($errors->any())
                <div class="auth-alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" id="registerForm">
                @csrf

                <div id="step1">
                    <p style="font-weight:700; color:var(--leaf-dark); font-size:0.9rem; margin-bottom:10px;">👤 Owner Information</p>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
                        <div>
                            <label>Full Name</label>
                            <input type="text" name="full_name" value="{{ old('full_name') }}" required>
                        </div>
                        <div>
                            <label>Contact Number</label>
                            <input type="text" name="contact_number" value="{{ old('contact_number') }}" placeholder="+63 9XX XXX XXXX">
                        </div>
                    </div>

                    <label>Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" required>

                    <label>Home Address</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="Santa Maria, Bulacan">

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
                        <div>
                            <label>Password</label>
                            <input type="password" name="password" id="passwordField" required minlength="6">
                        </div>
                        <div>
                            <label>Confirm Password</label>
                            <input type="password" name="password_confirmation" id="passwordConfirmField" required minlength="6">
                        </div>
                    </div>

                    <label style="display:flex; align-items:center; gap:8px; margin-top:16px; font-weight:400; font-size:0.82rem; cursor:pointer;">
                        <input type="checkbox" id="tosCheck" required style="margin-top:0;">
                        <span>I agree to the <strong>Terms of Service</strong> and <strong>Privacy Policy</strong>. I consent to Furrhouse storing my pet's health records digitally.</span>
                    </label>

                    <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                        <button type="button" class="auth-btn-primary" style="width:auto; padding:12px 28px;" onclick="goToStep2()">Continue to Pet Info</button>
                    </div>
                </div>

                <div id="step2" style="display:none;">
                    <p style="font-weight:700; color:var(--leaf-dark); font-size:0.9rem; margin-bottom:10px;">🐾 Patient Information</p>

                    <div style="display:flex; gap:14px; align-items:flex-start;">
                        <div style="text-align:center; flex-shrink:0;">
                            <div style="width:70px; height:70px; border-radius:10px; background:var(--auth-cream); border:1.5px dashed var(--auth-line); display:flex; align-items:center; justify-content:center; overflow:hidden;" id="photoPreviewBox">
                                <span style="font-size:1.4rem;">📷</span>
                            </div>
                            <label style="font-size:0.72rem; color:var(--leaf-dark); cursor:pointer; display:block; margin-top:4px;">
                                Add photo
                                <input type="file" name="photo" id="photoInput" accept="image/*" style="display:none;">
                            </label>
                        </div>

                        <div style="flex:1; display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
                            <div>
                                <label>Pet Name</label>
                                <input type="text" name="pet_name" value="{{ old('pet_name') }}">
                            </div>
                            <div>
                                <label>Species</label>
                                <select name="species_select" id="regSpeciesSelect">
                                    <option value="">-- Select --</option>
                                    @foreach(\App\Http\Controllers\Client\MyPetsController::SPECIES_OPTIONS as $sp)
                                        <option value="{{ $sp }}">{{ $sp }}</option>
                                    @endforeach
                                    <option value="Other">Other</option>
                                </select>
                                <input type="text" name="species_other" id="regSpeciesOther" placeholder="Please specify" style="display:none; margin-top:6px;">
                            </div>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
                        <div>
                            <label>Breed</label>
                            <input type="text" name="breed" value="{{ old('breed') }}">
                        </div>
                        <div>
                            <label>Date of Birth</label>
                            <input type="date" name="birthdate" value="{{ old('birthdate') }}">
                        </div>
                    </div>

                    <label>Sex</label>
                    <div style="display:flex; gap:16px; margin-bottom:6px;">
                        <label style="display:flex; align-items:center; gap:6px; font-weight:400; font-size:0.9rem;"><input type="radio" name="sex" value="Male" checked> Male</label>
                        <label style="display:flex; align-items:center; gap:6px; font-weight:400; font-size:0.9rem;"><input type="radio" name="sex" value="Female"> Female</label>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
                        <div>
                            <label>Weight (kg)</label>
                            <input type="number" step="0.01" name="weight" value="{{ old('weight') }}">
                        </div>
                        <div>
                            <label>Color / Markings</label>
                            <input type="text" name="color" value="{{ old('color') }}">
                        </div>
                    </div>

                    <div style="background:var(--leaf-pale); border-radius:8px; padding:10px 14px; font-size:0.8rem; margin-top:14px; color:var(--leaf-dark);">
                        ℹ️ An RFID tag will be assigned by clinic staff on your first visit. A unique QR code will also be generated for lost-pet recovery.
                    </div>

                    <div style="display:flex; justify-content:space-between; margin-top:20px;">
                        <button type="button" class="auth-btn-secondary" style="width:auto; padding:11px 22px;" onclick="goToStep1()">Back</button>
                        <div style="display:flex; gap:10px;">
                            <button type="submit" name="skip_pet" value="1" class="auth-btn-secondary" style="width:auto; padding:11px 22px;">Skip for now</button>
                            <button type="submit" class="auth-btn-primary" style="width:auto; padding:11px 24px;">Create Account</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function goToStep2() {
    const required = ['full_name', 'email', 'password', 'password_confirmation'];
    for (const name of required) {
        const el = document.querySelector(`[name="${name}"]`);
        if (!el.value) { el.reportValidity(); return; }
    }
    if (document.getElementById('passwordField').value !== document.getElementById('passwordConfirmField').value) {
        alert('Passwords do not match.');
        return;
    }
    if (!document.getElementById('tosCheck').checked) {
        alert('Please agree to the Terms of Service to continue.');
        return;
    }
    document.getElementById('step1').style.display = 'none';
    document.getElementById('step2').style.display = 'block';
    document.getElementById('stepLabel1').style.color = '#a09c8f';
    document.getElementById('stepLabel2').style.color = 'var(--leaf-dark)';
}

function goToStep1() {
    document.getElementById('step2').style.display = 'none';
    document.getElementById('step1').style.display = 'block';
    document.getElementById('stepLabel1').style.color = 'var(--leaf-dark)';
    document.getElementById('stepLabel2').style.color = '#a09c8f';
}

document.getElementById('regSpeciesSelect').addEventListener('change', function () {
    const other = document.getElementById('regSpeciesOther');
    other.style.display = this.value === 'Other' ? 'block' : 'none';
});

document.getElementById('photoInput').addEventListener('change', function () {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('photoPreviewBox').innerHTML = `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>
@endsection
