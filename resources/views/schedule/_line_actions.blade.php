@php
    $isDone = $line->is_done;
    $active = $canAct && !in_array($appointment->status, ['cancelled', 'no_show'], true);
    $materials = $line->service?->materials ?? collect();
@endphp

<span style="display:inline-flex; gap:8px; align-items:center; flex-wrap:wrap;">
    @if($isDone)
        <span style="background:#4a7a1e; color:#fff; border-radius:999px; padding:2px 11px; font-size:0.7rem; font-weight:700;">Done</span>
        <span style="font-size:0.72rem; color:#8a877c;">
            {{ $line->done_at->format('g:i A') }}{{ $line->doneBy ? ' · ' . ($line->doneBy->role === 'vet' ? 'Dr. ' : '') . $line->doneBy->full_name : '' }}
        </span>
    @else
        <span style="background:#FFF1CF; color:#8A6D3B; border:1px solid #E6D3A8; border-radius:999px; padding:2px 11px; font-size:0.7rem; font-weight:700;">Not yet done</span>
    @endif

    @if($line->requires_consultation)
        @if(isset($entries) && $entries > 0)
            <span style="font-size:0.72rem; color:#6b675e;">{{ $entries }} {{ $entries === 1 ? 'entry' : 'entries' }}</span>
        @endif
        @if($active && $role === 'vet')
            <a href="{{ route('vet.consultation.create', ['pet' => $appointment->pet_id, 'appointment_id' => $appointment->id]) }}" class="pill-btn" style="text-decoration:none;">
                 {{ $isDone ? 'Add another entry' : 'New consultation entry' }}
            </a>
        @endif
    @elseif($active)
        @if($isDone)
            <form method="POST" action="{{ route($routeName . '.service.undo', $line) }}" style="margin:0;">
                @csrf
                <button type="submit" class="pill-btn" style="border:none; cursor:pointer; font-size:0.72rem;">Undo</button>
            </form>
        @else
            <form method="POST" action="{{ route($routeName . '.service.done', $line) }}" style="margin:0;">
                @csrf
                <button type="submit" class="confirm-btn" style="width:auto; padding:6px 18px; margin:0;">Done</button>
            </form>
        @endif
    @endif

    @if(!$line->requires_consultation && $materials->isNotEmpty())
        <span style="flex-basis:100%; font-size:0.72rem; color:#8a877c;">
             {{ $isDone ? 'Taken from stock:' : 'Done will take from stock:' }}
            {{ $materials->map(fn ($m) => $m->quantity . ' × ' . ($m->inventory?->item_name ?? '—'))->implode(', ') }}
        </span>
    @endif
</span>