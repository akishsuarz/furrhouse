@extends('layouts.app')
@section('content')
<h1>Billing</h1>

<div class="grid-2">
    <div class="card">
        <h2>Create Bill</h2>
        <form method="POST" action="{{ route('frontdesk.billing.store') }}">
            @csrf
            <label>Completed Appointment</label>
            <select name="appointment_id" id="appt-select" required onchange="fillClient()">
                <option value="">-- Select --</option>
                @foreach($unbilled_appointments as $a)
                    <option value="{{ $a->id }}" data-client="{{ $a->client_id }}">
                        {{ $a->pet->pet_name }} — {{ $a->service_type }} ({{ $a->appointment_date }})
                    </option>
                @endforeach
            </select>
            <input type="hidden" name="client_id" id="client-id-field">

            <label>Service Fee</label>
            <input type="number" step="0.01" name="service_fee" min="0" required>

            <label>Medicine Fee</label>
            <input type="number" step="0.01" name="medicine_fee" min="0" value="0">

            <label>Other Fee</label>
            <input type="number" step="0.01" name="other_fee" min="0" value="0">

            <button class="btn" style="margin-top:16px;">Create Bill</button>
        </form>
    </div>

    <div class="card">
        <h2>All Bills</h2>
        <table>
            <tr><th>Pet</th><th>Client</th><th>Total</th><th>Status</th><th></th></tr>
            @forelse($bills as $b)
            <tr>
                <td>{{ $b->appointment->pet->pet_name }}</td>
                <td>{{ $b->client->full_name }}</td>
                <td>₱{{ number_format($b->total_amount, 2) }}</td>
                <td><span class="badge badge-{{ $b->payment_status }}">{{ $b->payment_status }}</span></td>
                <td>
                    @if($b->payment_status === 'unpaid')
                    <form method="POST" action="{{ route('frontdesk.billing.paid', $b) }}">
                        @csrf
                        <button class="btn" style="padding:4px 10px;">Mark Paid</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="5">No bills yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>

<script>
function fillClient() {
    const sel = document.getElementById('appt-select');
    const clientId = sel.options[sel.selectedIndex].dataset.client;
    document.getElementById('client-id-field').value = clientId || '';
}
</script>
@endsection
