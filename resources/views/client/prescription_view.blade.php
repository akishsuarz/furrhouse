@extends('layouts.app')
@section('content')

@php $items = $record->prescriptionItems; @endphp

<p style="margin:0 0 12px;">
    <a href="{{ route('client.pet.show', $record->pet_id) }}" class="btn" style="text-decoration:none; display:inline-block;">← Back to {{ $record->pet->pet_name }}'s profile</a>
</p>

<h1>Prescription</h1>

<div class="card" style="max-width:640px;">
    <p><strong>Date:</strong> {{ $record->record_date }}</p>
    <p><strong>Diagnosis:</strong> {{ $record->diagnosis }}</p>
    <p><strong>Medicines:</strong></p>

    @if($items->isNotEmpty())
        <table style="width:100%; border-collapse:collapse; font-size:0.9rem;">
            <tr>
                <th style="text-align:left; padding:6px 8px; border:1px solid var(--border);">Medicine</th>
                <th style="text-align:left; padding:6px 8px; border:1px solid var(--border);">Dosage</th>
                <th style="text-align:left; padding:6px 8px; border:1px solid var(--border);">How often</th>
                <th style="text-align:left; padding:6px 8px; border:1px solid var(--border);">For how long</th>
            </tr>
            @foreach($items as $i)
            <tr>
                <td style="padding:6px 8px; border:1px solid var(--border);"><strong>{{ $i->medicine_name }}</strong>@if($i->instructions)<div style="font-size:0.8rem; color:var(--muted);">{{ $i->instructions }}</div>@endif</td>
                <td style="padding:6px 8px; border:1px solid var(--border);">{{ $i->dosage ?: '—' }}</td>
                <td style="padding:6px 8px; border:1px solid var(--border);">{{ $i->frequency ?: '—' }}</td>
                <td style="padding:6px 8px; border:1px solid var(--border);">{{ $i->duration ?: '—' }}</td>
            </tr>
            @endforeach
        </table>
    @else
        <p style="white-space:pre-wrap;">{{ $record->prescription }}</p>
    @endif

    <p style="font-size:0.8rem; color:var(--muted); margin-top:20px;">This view was logged for security auditing purposes.</p>
</div>
@endsection