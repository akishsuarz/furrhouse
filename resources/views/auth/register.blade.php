@extends('layouts.auth')
@section('content')

<style>
    .req { color:#c0392b; font-weight:700; }
    .req-note { font-size:0.75rem; color:#8a877c; margin:0 0 10px; }
    .field-hint { font-size:0.74rem; color:#8a877c; margin:2px 0 8px; }
</style>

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
            <div style="background:rgba(255,255,255,0.15); border-radius:8px; padding:9px 14px; font-size:0.82rem; color:#ffffff;">Book appointments online</div>
             <div style="background:rgba(255,255,255,0.15); border-radius:8px; padding:9px 14px; font-size:0.82rem; color:#ffffff;">AI symptom screening</div>
             <div style="background:rgba(255,255,255,0.15); border-radius:8px; padding:9px 14px; font-size:0.82rem; color:#ffffff;">View pet health records</div>
             <div style="background:rgba(255,255,255,0.15); border-radius:8px; padding:9px 14px; font-size:0.82rem; color:#ffffff;">Lost pet QR code</div>
        </div>
    </div>

    <div class="auth-form-side">
        <div class="auth-form-wrap" style="max-width:440px;">
            <div style="margin-bottom: 20px;">
            <p style="font-size:0.82rem; margin:0 0 6px 0; text-align:right;">
        Already have an account? <a href="{{ route('login') }}" style="color:var(--leaf-dark); font-weight:600;">Sign in</a>
             </p>
         <h1 style="margin:0;">Tell us about you & your pet! </h1>
    </div>

            <div style="display:flex; align-items:center; justify-content:center; gap:8px; margin-bottom:24px;">
                <span id="stepLabel1" style="font-size:0.8rem; font-weight:700; color:var(--leaf-dark);">Your Info</span>
                <div style="width:40px; height:2px; background:var(--leaf);"></div>
                <span id="stepLabel2" style="font-size:0.8rem; font-weight:700; color:#a09c8f;"> Pet Info</span>
                <div style="width:40px; height:2px; background:var(--auth-line);"></div>
                <span style="font-size:0.8rem; color:#a09c8f;">✓ Done</span>
            </div>

            @if($errors->any())
                <div class="auth-alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" id="registerForm">
                @csrf

                <div id="step1">
                    <p style="font-weight:700; color:var(--leaf-dark); font-size:0.9rem; margin-bottom:4px;">Owner Information</p>
                    <p class="req-note"><span class="req">*</span> Required field</p>

                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0 14px;">
                        <div>
                            <label>Last Name <span class="req">*</span></label>
                            <input type="text" name="last_name" value="{{ old('last_name') }}" maxlength="50" required>
                        </div>
                        <div>
                            <label>First Name <span class="req">*</span></label>
                            <input type="text" name="first_name" value="{{ old('first_name') }}" maxlength="50" required>
                        </div>
                        <div>
                            <label>Middle Name</label>
                            <input type="text" name="middle_name" value="{{ old('middle_name') }}" maxlength="50" placeholder="Optional">
                        </div>
                    </div>

                    <label>Contact Number</label>
                    <input type="text" name="contact_number" value="{{ old('contact_number') }}" placeholder="+63 9XX XXX XXXX">

                    <label>Email Address <span class="req">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required>

                    <label>Home Address</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="Santa Maria, Bulacan">

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
                        <div>
                            <label>Password <span class="req">*</span></label>
                            <input type="password" name="password" id="passwordField" required minlength="6">
                        </div>
                        <div>
                            <label>Confirm Password <span class="req">*</span></label>
                            <input type="password" name="password_confirmation" id="passwordConfirmField" required minlength="6">
                        </div>
                    </div>

                    <label style="display:flex; align-items:flex-start; gap:10px; margin-top:16px; font-weight:400; font-size:0.82rem; line-height:1.5; cursor:pointer;">
                        <input type="checkbox" id="tosCheck" name="terms" value="1" required {{ old('terms') ? 'checked' : '' }} style="width:18px; height:18px; padding:0; margin:2px 0 0; flex:none;">
                        <span>I have read and agree to the
                            <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" style="font-weight:700; color:var(--leaf-dark, #4A7A1E);">Terms of Service</a> and the
                            <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" style="font-weight:700; color:var(--leaf-dark, #4A7A1E);">Privacy Policy</a>.
                            I consent to Furrhouse collecting and storing my information and my pets' health records, and sharing them with the clinic's veterinarians and staff
                            and with the services that make the system work (payments, AI screening and email), as explained in the Privacy Policy. <span class="req">*</span></span>
                    </label>

                    @if(session('duplicate_warning'))
                    <label style="display:flex; align-items:flex-start; gap:10px; margin-top:12px; font-weight:600; font-size:0.84rem; cursor:pointer; background:#FFF6DD; border:1.5px solid #E3C76B; border-radius:10px; padding:10px 12px;">
                        <input type="checkbox" name="allow_duplicate" value="1" style="width:18px; height:18px; padding:0; margin:2px 0 0; flex:none;">
                        <span>I am a different person with the same name. Register me anyway.</span>
                    </label>
                    @endif

                    <div style="display:flex; justify-content:flex-end; margin-top:20px;">
                        <button type="button" class="auth-btn-primary" style="width:auto; padding:12px 28px;" onclick="goToStep2()">Continue to Pet Info</button>
                    </div>
                </div>

                <div id="step2" style="display:none;">
                    <p style="font-weight:700; color:var(--leaf-dark); font-size:0.9rem; margin-bottom:4px;">Pet Information</p>
                    <p class="req-note"><span class="req">*</span> Required field (you can also skip this step and add your pet later)</p>

                    <div style="display:flex; gap:14px; align-items:flex-start;">
                        <div style="text-align:center; flex-shrink:0;">
                            <div style="width:70px; height:70px; border-radius:10px; background:var(--auth-cream); border:1.5px dashed var(--auth-line); display:flex; align-items:center; justify-content:center; overflow:hidden;" id="photoPreviewBox">
                                <span style="font-size:1.4rem;"></span>
                            </div>
                            <label style="font-size:0.72rem; color:var(--leaf-dark); cursor:pointer; display:block; margin-top:4px;">
                                Add photo
                                <input type="file" name="photo" id="photoInput" accept="image/*" style="display:none;">
                            </label>
                        </div>

                        <div style="flex:1; display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
                            <div>
                                <label>Pet Name <span class="req">*</span></label>
                                <input type="text" name="pet_name" value="{{ old('pet_name') }}" required>
                            </div>
                            <div>
                                <label>Species <span class="req">*</span></label>
                                <select name="species_select" id="regSpeciesSelect" required>
                                    <option value="">-- Select --</option>
                                    @foreach(\App\Http\Controllers\Client\MyPetsController::SPECIES_OPTIONS as $sp)
                                        <option value="{{ $sp }}" {{ old('species_select') === $sp ? 'selected' : '' }}>{{ $sp }}</option>
                                    @endforeach
                                    <option value="Other" {{ old('species_select') === 'Other' ? 'selected' : '' }}>Other</option>
                                </select>
                                <input type="text" name="species_other" id="regSpeciesOther" value="{{ old('species_other') }}" placeholder="Please specify" style="display:{{ old('species_select') === 'Other' ? 'block' : 'none' }}; margin-top:6px;">
                            </div>
                        </div>
                    </div>

                    <label>Size <span class="req">*</span></label>
                    <select name="pet_size" id="petSize" required>
                        <option value="">-- Select size --</option>
                        @foreach(\App\Models\Pet::SIZES as $value => $label)
                            <option value="{{ $value }}" {{ old('pet_size') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="field-hint">Used to price grooming. Not sure? Enter your pet's weight below and we'll suggest a size.</div>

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
                        <label style="display:flex; align-items:center; gap:6px; font-weight:400; font-size:0.9rem;"><input type="radio" name="sex" value="Male" {{ old('sex', 'Male') === 'Male' ? 'checked' : '' }}> Male</label>
                        <label style="display:flex; align-items:center; gap:6px; font-weight:400; font-size:0.9rem;"><input type="radio" name="sex" value="Female" {{ old('sex') === 'Female' ? 'checked' : '' }}> Female</label>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
                        <div>
                            <label>Weight (kg)</label>
                            <input type="number" step="0.01" name="weight" id="weightInput" value="{{ old('weight') }}">
                        </div>
                        <div>
                            <label>Color / Markings</label>
                            <input type="text" name="color" value="{{ old('color') }}">
                        </div>
                    </div>

                    <div style="background:var(--leaf-pale); border-radius:8px; padding:10px 14px; font-size:0.8rem; margin-top:14px; color:var(--leaf-dark);">
                        An RFID tag will be assigned by clinic staff on your first visit. A unique QR code will also be generated for lost-pet recovery.
                    </div>

                    <div style="display:flex; justify-content:space-between; margin-top:20px;">
                        <button type="button" class="auth-btn-secondary" style="width:auto; padding:11px 22px;" onclick="goToStep1()">Back</button>
                        <div style="display:flex; gap:10px;">
                            <button type="submit" name="skip_pet" value="1" formnovalidate class="auth-btn-secondary" style="width:auto; padding:11px 22px;">Skip for now</button>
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
    const required = ['last_name', 'first_name', 'email', 'password', 'password_confirmation'];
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

// Pressing Enter (or "Go" on a phone keyboard) on the first step must open Pet Info.
// Before, it submitted the form through the hidden "Skip for now" button and registered without a pet.
document.getElementById('registerForm').addEventListener('submit', function (e) {
    if (document.getElementById('step2').style.display === 'none') {
        e.preventDefault();
        goToStep2();
    }
});
// On the pet step, Enter inside a box should not trigger "Skip for now" either.
document.getElementById('registerForm').addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT' && document.getElementById('step2').style.display !== 'none') {
        e.preventDefault();
    }
});

function goToStep1() {
    document.getElementById('step2').style.display = 'none';
    document.getElementById('step1').style.display = 'block';
    document.getElementById('stepLabel1').style.color = 'var(--leaf-dark)';
    document.getElementById('stepLabel2').style.color = '#a09c8f';
}

// "Other" species needs a text box, and the box becomes required.
const speciesSelect = document.getElementById('regSpeciesSelect');
const speciesOther = document.getElementById('regSpeciesOther');
speciesSelect.addEventListener('change', function () {
    const isOther = this.value === 'Other';
    speciesOther.style.display = isOther ? 'block' : 'none';
    speciesOther.required = isOther;
});
speciesOther.required = speciesSelect.value === 'Other';

// Suggest a size from the weight (the owner can still change it).
const petSize = document.getElementById('petSize');
petSize.addEventListener('change', () => { petSize.dataset.touched = '1'; });
document.getElementById('weightInput').addEventListener('input', function () {
    const kg = parseFloat(this.value);
    if (!kg || kg <= 0 || petSize.dataset.touched) return;
    petSize.value = kg < 10 ? 'small' : kg < 25 ? 'medium' : kg < 40 ? 'large' : 'extra_large';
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
@include('partials.breed-dropdown')
@endsection