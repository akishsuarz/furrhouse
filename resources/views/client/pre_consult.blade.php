@extends('layouts.app')
@section('content')
<h1>Pre-Consultation Symptom Check</h1>
<p style="color:var(--muted); font-size:0.9rem;">
    This is an administrative screening tool, not medical advice. It only helps you decide how soon to book — always call the clinic for anything urgent.
</p>

<div class="card" style="max-width:500px;">
    <form method="POST" action="{{ route('client.pre_consult.store') }}">
        @csrf
        <label>Pet</label>
        <select name="pet_id" required>
            @foreach($pets as $p)
                <option value="{{ $p->id }}">{{ $p->pet_name }}</option>
            @endforeach
        </select>

        <label>Describe the symptoms</label>
        <textarea name="symptoms" rows="4" placeholder="e.g. vomiting since this morning, not eating" required></textarea>

        <button class="btn" style="margin-top:16px;">Check</button>
    </form>
</div>
@endsection
