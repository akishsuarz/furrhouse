@extends('layouts.staff-portal')
@section('content')

@php
    $urgencyColors = ['High' => '#b04a3a', 'Medium' => '#b7791f', 'Low' => '#4a7a1e'];
    $statusColors = ['pending' => '#b7791f', 'confirmed' => '#2a5d8a', 'checked_in' => '#6A4C9C', 'completed' => '#4a7a1e', 'cancelled' => '#b04a3a'];
    $card = 'background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px;';
    $consultUrl = route('vet.consultation.create', array_filter(['pet' => $pet->id, 'appointment_id' => $appointmentId]));
@endphp

<style>
    .tab-btn { padding:9px 18px; border-radius:999px; border:1.5px solid var(--line); background:#fff; font-weight:700; font-size:0.84rem; cursor:pointer; color:#4a463d; }
    .tab-btn.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .rec { border-bottom:1px solid var(--line); padding:14px 0; font-size:0.88rem; }
    .rec:last-child { border-bottom:none; }
    .rec .lbl { font-size:0.7rem; color:#8a877c; font-weight:700; text-transform:uppercase; margin-top:8px; }
    .vx-input { padding:8px 10px; border:1.5px solid var(--line); border-radius:8px; font-size:0.85rem; width:100%; font-family:inherit; }
    .vx-label { font-size:0.82rem; font-weight:600; display:block; margin:10px 0 3px; }
    .vx-type { display:flex; flex-direction:column; gap:6px; font-size:0.86rem; }
    .vx-type label { display:flex; align-items:center; gap:8px; padding:8px 10px; border:1.5px solid var(--line); border-radius:10px; cursor:pointer; }
    .med-table { width:100%; border-collapse:collapse; font-size:0.82rem; margin-top:6px; }
    .med-table th { text-align:left; background:#F7F5EF; color:#6b675e; padding:5px 8px; border:1px solid var(--line); }
    .med-table td { padding:5px 8px; border:1px solid var(--line); vertical-align:top; }
</style>

<div style="margin-bottom:12px;">
    <a href="{{ $backUrl }}" class="pill-btn" style="text-decoration:none;">← {{ $backLabel }}</a>
</div>

{{-- Header --}}
<div class="panel">
    <div style="display:flex; gap:18px; align-items:flex-start; flex-wrap:wrap;">
        @if($pet->photo_url)
            <img src="{{ $pet->photo_url }}" alt="{{ $pet->pet_name }}" style="width:100px; height:100px; border-radius:14px; object-fit:cover; border:1px solid var(--line);">
        @else
            <div style="width:100px; height:100px; border-radius:14px; background:#F3ECE1; display:flex; align-items:center; justify-content:center; font-size:2.2rem;">🐾</div>
        @endif

        <div style="flex:1; min-width:260px;">
            <h2 style="margin:0 0 6px; font-family:'Fredoka',sans-serif; color:var(--leaf-dark);">{{ $pet->pet_name }}</h2>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:5px 18px; font-size:0.86rem;">
                <div><strong>Species:</strong> {{ $pet->species ?: '—' }}</div>
                <div><strong>Breed:</strong> {{ $pet->breed ?: '—' }}</div>
                <div><strong>Sex:</strong> {{ $pet->sex ?: '—' }}</div>
                <div><strong>Age:</strong> {{ $pet->age ?: '—' }}</div>
                <div><strong>Weight:</strong> {{ $pet->weight ? $pet->weight . ' kg' : '—' }}</div>
                <div><strong>Size:</strong> {{ $pet->size_label ?: '—' }}</div>
                <div><strong>Owner:</strong> {{ $pet->owner_formal_name }}{{ $pet->is_guest ? ' (walk-in)' : '' }}</div>
                <div><strong>Contact:</strong> {{ $pet->owner_contact ?: '—' }}</div>
            </div>
            @if($pet->past_diseases)
                <div style="background:var(--leaf-pale); border-radius:8px; padding:8px 12px; font-size:0.83rem; margin-top:10px;">
                    <strong>Past diseases / notes from the owner:</strong> {{ $pet->past_diseases }}
                </div>
            @endif
        </div>

        <div>
            <a href="{{ $consultUrl }}" class="confirm-btn" style="width:auto; padding:11px 22px; display:inline-block; text-decoration:none;"> New consultation</a>
        </div>
    </div>
</div>

@if($todayAppointment)
<div style="background:#EAF1F8; border:1px solid #BFD3E6; color:#2a5d8a; border-radius:12px; padding:12px 16px; margin-bottom:14px; font-size:0.88rem;">
     <strong>Appointment today:</strong> {{ $todayAppointment->time_range }}
    · Services to do: <strong>{{ $todayAppointment->services->isNotEmpty() ? $todayAppointment->services->pluck('service_name')->implode(', ') : $todayAppointment->service_type }}</strong>
    @if($todayAppointment->notes)<div style="margin-top:4px;">Owner's note: {{ $todayAppointment->notes }}</div>@endif
</div>
@endif

{{-- Tabs --}}
<div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px;">
    <button type="button" class="tab-btn" data-tab-btn="overview">Overview</button>
    <button type="button" class="tab-btn" data-tab-btn="consultations">Consultations ({{ $pet->medicalRecords->count() }})</button>
    <button type="button" class="tab-btn" data-tab-btn="medicines">Medicines ({{ $medicines->count() }})</button>
    <button type="button" class="tab-btn" data-tab-btn="vaccinations">Vaccinations ({{ $pet->vaccinations->count() }})</button>
        <button type="button" class="tab-btn" data-tab-btn="procedures">Procedures ({{ $procedures->count() }})</button>
    <button type="button" class="tab-btn" data-tab-btn="appointments">Appointments ({{ $pet->appointments->count() }})</button>
    <button type="button" class="tab-btn" data-tab-btn="aichat"> AI chat ({{ $preConsultations->count() }})</button>
</div>

{{-- ================= Overview ================= --}}
<div data-tab-panel="overview">
    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; margin-bottom:16px;">
        <div style="{{ $card }}">
            <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">LAST VISIT</div>
            <div style="font-size:1.05rem; font-weight:700; margin-top:4px;">{{ $lastRecord ? \Carbon\Carbon::parse($lastRecord->record_date)->format('M d, Y') : '—' }}</div>
        </div>
        <div style="{{ $card }}">
            <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">CURRENT WEIGHT</div>
            <div style="font-size:1.05rem; font-weight:700; margin-top:4px;">{{ $pet->weight ? $pet->weight . ' kg' : '—' }}</div>
        </div>
        <div style="{{ $card }}">
            <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">VACCINES NEEDING ATTENTION</div>
            <div style="font-size:1.05rem; font-weight:700; margin-top:4px; color:{{ $vaccinesDue ? '#b04a3a' : 'inherit' }};">{{ $vaccinesDue }}</div>
        </div>
        <div style="{{ $card }}">
            <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">CONSULTATIONS</div>
            <div style="font-size:1.05rem; font-weight:700; margin-top:4px;">{{ $pet->medicalRecords->count() }}</div>
        </div>
    </div>

    <div class="panel" style="{{ $newInputs->isNotEmpty() ? 'border-color:#E6D3A8; background:#FFFCF3;' : '' }}">
        <div class="panel-head"><h2> Owner's AI chat input since the last visit</h2></div>
        <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 8px;">What the pet owner entered in the AI chat. It is a screening aid, not a diagnosis. Use it as a starting point for the check-up.</p>

        @forelse($newInputs as $p)
            <div class="rec">
                <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                    <strong>{{ $p->created_at->format('M d, Y · g:i A') }}</strong>
                    <span style="background:{{ $urgencyColors[$p->urgency_level] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.72rem; font-weight:700;">{{ $p->urgency_level }} urgency</span>
                </div>
                <div class="lbl">Owner reported</div>
                <div>{{ $p->symptoms }}</div>
                <div class="lbl">AI suggestion</div>
                <div>{{ str_replace(' [AI-assisted]', '', $p->suggested_action) }}</div>
            </div>
        @empty
            <p style="color:#8a877c; font-size:0.88rem; margin:0;">No new AI chat input since the last visit.</p>
        @endforelse
    </div>

    <div class="portal-grid" style="grid-template-columns:1fr 1fr;">
        <div class="panel">
            <div class="panel-head"><h2> Latest consultation</h2></div>
            @if($lastRecord)
                <div style="font-size:0.88rem;">
                    <strong>{{ \Carbon\Carbon::parse($lastRecord->record_date)->format('M d, Y') }}</strong>
                    @if($lastRecord->vet) · Dr. {{ $lastRecord->vet->full_name }}@endif
                    @if($lastRecord->reason)<div style="font-size:0.7rem; color:#8a877c; font-weight:700; margin-top:8px;">REASON</div><div>{{ $lastRecord->reason }}</div>@endif
                    <div style="font-size:0.7rem; color:#8a877c; font-weight:700; margin-top:8px;">DIAGNOSIS</div>
                    <div>{{ $lastRecord->diagnosis ?: '—' }}</div>
                    <div style="font-size:0.7rem; color:#8a877c; font-weight:700; margin-top:8px;">TREATMENT</div>
                    <div>{{ $lastRecord->treatment ?: '—' }}</div>
                    @if($lastRecord->follow_up_date)
                        <div style="margin-top:8px; color:#b7791f; font-weight:700;">Follow-up: {{ $lastRecord->follow_up_date->format('M d, Y') }}</div>
                    @endif
                </div>
            @else
                <p style="color:#8a877c; font-size:0.88rem; margin:0;">No consultations on record yet.</p>
            @endif
        </div>

        <div class="panel">
            <div class="panel-head"><h2> Weight history</h2></div>
            @forelse($weights->reverse()->take(6) as $w)
                <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--line); padding:6px 0; font-size:0.86rem;">
                    <span>{{ \Carbon\Carbon::parse($w->record_date)->format('M d, Y') }}</span>
                    <strong>{{ $w->weight_kg }} kg</strong>
                </div>
            @empty
                <p style="color:#8a877c; font-size:0.88rem; margin:0;">No weights recorded at consultations yet.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- ================= Consultations ================= --}}
<div data-tab-panel="consultations" style="display:none;">
    <div class="panel">
        <div class="panel-head">
            <h2>Consultations</h2>
            <a href="{{ $consultUrl }}" class="pill-btn" style="text-decoration:none;"> New consultation</a>
        </div>

        @forelse($pet->medicalRecords as $r)
        <div class="rec">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <strong style="font-size:0.95rem;">{{ \Carbon\Carbon::parse($r->record_date)->format('F d, Y') }}</strong>
                <span style="color:#6b675e;">{{ $r->vet ? 'Dr. ' . $r->vet->full_name : '' }}</span>
            </div>
            @if($r->weight_kg || $r->temperature_c)
                <div style="color:#6b675e; margin-top:2px;">
                    {{ $r->weight_kg ? 'Weight ' . $r->weight_kg . ' kg' : '' }}{{ $r->weight_kg && $r->temperature_c ? ' · ' : '' }}{{ $r->temperature_c ? 'Temperature ' . $r->temperature_c . ' °C' : '' }}
                </div>
            @endif
            @if($r->reason)<div class="lbl">Reason for the visit</div><div>{{ $r->reason }}</div>@endif
                        @if($r->procedure_performed)<div class="lbl">Surgery / procedure</div><div style="font-weight:700; color:#6A4C9C;">{{ $r->procedure_performed }}</div>@endif
            @if($r->findings)<div class="lbl">Examination findings</div><div style="white-space:pre-wrap;">{{ $r->findings }}</div>@endif
            <div class="lbl">Diagnosis</div><div style="white-space:pre-wrap;">{{ $r->diagnosis ?: '—' }}</div>
            <div class="lbl">Treatment</div><div style="white-space:pre-wrap;">{{ $r->treatment ?: '—' }}</div>

            @if($r->prescriptionItems->isNotEmpty())
                <div class="lbl">Medicines prescribed</div>
                <table class="med-table">
                    <tr><th>Medicine</th><th>Dosage</th><th>How often</th><th>For</th><th>Instructions</th></tr>
                    @foreach($r->prescriptionItems as $i)
                    <tr>
                        <td><strong>{{ $i->medicine_name }}</strong>@if($i->quantity_dispensed)<div style="font-size:0.7rem; color:#8a877c;">{{ $i->quantity_dispensed }} taken from stock</div>@endif</td>
                        <td>{{ $i->dosage ?: '—' }}</td>
                        <td>{{ $i->frequency ?: '—' }}</td>
                        <td>{{ $i->duration ?: '—' }}</td>
                        <td>{{ $i->instructions ?: '—' }}</td>
                    </tr>
                    @endforeach
                </table>
            @elseif($r->prescription)
                <div class="lbl">Medicines prescribed</div><div style="white-space:pre-wrap;">{{ $r->prescription }}</div>
            @endif

            @if($r->vaccination)<div class="lbl">Vaccination noted</div><div>{{ $r->vaccination }}</div>@endif
            @if($r->follow_up_date)<div style="margin-top:8px; color:#b7791f; font-weight:700;">Follow-up: {{ $r->follow_up_date->format('M d, Y') }}</div>@endif
        </div>
        @empty
        <p style="color:#8a877c; font-size:0.9rem;">No consultations on record yet.</p>
        @endforelse
    </div>
</div>

{{-- ================= Medicines ================= --}}
<div data-tab-panel="medicines" style="display:none;">
    <div class="panel">
        <div class="panel-head"><h2>Past medicines</h2></div>

        @forelse($medicines as $r)
        <div class="rec">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <strong>{{ \Carbon\Carbon::parse($r->record_date)->format('M d, Y') }}</strong>
                <span style="color:#6b675e; font-size:0.82rem;">{{ $r->vet ? 'Dr. ' . $r->vet->full_name : '' }}{{ $r->diagnosis ? ' · for ' . \Illuminate\Support\Str::limit($r->diagnosis, 60) : '' }}</span>
            </div>

            @if($r->prescriptionItems->isNotEmpty())
                <table class="med-table">
                    <tr><th>Medicine</th><th>Dosage</th><th>How often</th><th>For</th><th>Instructions</th></tr>
                    @foreach($r->prescriptionItems as $i)
                    <tr>
                        <td><strong>{{ $i->medicine_name }}</strong></td>
                        <td>{{ $i->dosage ?: '—' }}</td>
                        <td>{{ $i->frequency ?: '—' }}</td>
                        <td>{{ $i->duration ?: '—' }}</td>
                        <td>{{ $i->instructions ?: '—' }}</td>
                    </tr>
                    @endforeach
                </table>
            @else
                <div style="white-space:pre-wrap; margin-top:6px;">{{ $r->prescription }}</div>
            @endif
        </div>
        @empty
        <p style="color:#8a877c; font-size:0.9rem;">No medicines prescribed yet.</p>
        @endforelse
    </div>
</div>

{{-- ================= Vaccinations ================= --}}
<div data-tab-panel="vaccinations" style="display:none;">
    <div class="portal-grid" style="grid-template-columns:1.4fr 1fr; align-items:start;">
        <div>
            <div class="panel">
                <div class="panel-head"><h2>Where each vaccine stands</h2></div>

                @forelse($latestVaccines as $v)
                    @php [$stateKey, $stateLabel, $stateColor] = $v->state(true); @endphp
                    <div class="rec">
                        <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; align-items:center;">
                            <strong style="font-size:0.95rem;">{{ $v->vaccine_name }}</strong>
                            <span style="background:{{ $stateColor }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.72rem; font-weight:700;">{{ $stateLabel }}</span>
                        </div>

                        @if($v->status === 'declined')
                            <div style="color:#8A6D3B;">
                                The owner declined on {{ $v->date_given->format('M d, Y') }}.
                                @if($v->remind_on) Reminder date: <strong>{{ $v->remind_on->format('M d, Y') }}</strong>.@endif
                                @if($v->notes)<br>Reason: {{ $v->notes }}@endif
                            </div>
                        @else
                            <div style="color:#6b675e;">
                                Given {{ $v->date_given->format('M d, Y') }}{{ $v->time_label ? ' at ' . $v->time_label : '' }}
                                @if($v->is_external) · <span style="background:#EAF1F8; color:#2a5d8a; border-radius:999px; padding:1px 8px; font-size:0.68rem; font-weight:700;">Given elsewhere: {{ $v->place }}</span>@endif
                                {{ $v->due_date ? ' · next due ' . $v->due_date->format('M d, Y') : '' }}
                                @if($v->vet && !$v->is_external) · Dr. {{ $v->vet->full_name }}@endif
                            </div>
                            @if($v->notes)<div style="color:#6b675e;">Note: {{ $v->notes }}</div>@endif
                        @endif

                        @if(in_array($stateKey, ['overdue', 'due_soon', 'declined']))
                            <div style="margin-top:8px;">
                                <button type="button" class="confirm-btn" style="width:auto; padding:7px 16px; margin:0;" onclick='prefillVaccine(@json($v->vaccine_name))'> Renew now</button>
                            </div>
                        @endif
                    </div>
                @empty
                    <p style="color:#8a877c; font-size:0.9rem; margin:0;">No vaccinations recorded yet.</p>
                @endforelse
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Full history</h2></div>
                @forelse($pet->vaccinations as $v)
                    @php [$k, $label, $color] = $v->state(in_array($v->id, $latestVaccineIds)); @endphp
                    <div style="display:flex; justify-content:space-between; gap:8px; border-bottom:1px solid var(--line); padding:7px 0; font-size:0.83rem;">
                        <span>
                            <strong>{{ $v->vaccine_name }}</strong>
                            · {{ $v->date_given->format('M d, Y') }}{{ $v->time_label ? ' ' . $v->time_label : '' }}
                            @if($v->status === 'declined') <span style="color:#8A6D3B;">(declined)</span>@endif
                            @if($v->is_external) <span style="color:#2a5d8a;">(at {{ $v->place }})</span>@endif
                        </span>
                        <span style="color:{{ $color }}; font-weight:700; white-space:nowrap;">{{ $label }}</span>
                    </div>
                @empty
                    <p style="color:#8a877c; font-size:0.88rem; margin:0;">Nothing recorded yet.</p>
                @endforelse
            </div>
        </div>

        <div class="panel" id="vxFormPanel">
            <div class="panel-head"><h2>Record a vaccination</h2></div>
            <form method="POST" action="{{ route('vet.ehr.vaccination.store') }}" id="vxForm">
                @csrf
                <input type="hidden" name="pet_id" value="{{ $pet->id }}">

                <div class="vx-type">
                    <label><input type="radio" name="type" value="given" checked>  Given today at this clinic</label>
                    <label><input type="radio" name="type" value="external">  Given at another clinic</label>
                    <label><input type="radio" name="type" value="declined">  Owner declined</label>
                </div>

                <label class="vx-label">Vaccine <span style="color:#c0392b;">*</span></label>
                <input type="text" name="vaccine_name" id="vxName" list="vaccineNames" required maxlength="100" class="vx-input" placeholder="e.g. Anti-Rabies Vaccine">
                <datalist id="vaccineNames">
                    @foreach($vaccineNames as $n)<option value="{{ $n }}">@endforeach
                </datalist>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 10px;">
                    <div>
                        <label class="vx-label" id="vxDateLabel">Date given <span style="color:#c0392b;">*</span></label>
                        <input type="date" name="date_given" id="vxDate" required max="{{ now()->format('Y-m-d') }}" value="{{ now()->format('Y-m-d') }}" class="vx-input">
                    </div>
                    <div id="vxTimeBox">
                        <label class="vx-label">Time given</label>
                        <input type="time" name="administered_time" id="vxTime" value="{{ now()->format('H:i') }}" class="vx-input">
                    </div>
                </div>

                <div id="vxPlaceBox" style="display:none;">
                    <label class="vx-label">Clinic where it was given <span style="color:#c0392b;">*</span></label>
                    <input type="text" name="place" id="vxPlace" maxlength="150" class="vx-input" placeholder="e.g. Santa Maria Vet Clinic">
                </div>

                <div id="vxDueBox">
                    <label class="vx-label">Next dose due</label>
                    <input type="date" name="due_date" id="vxDue" class="vx-input">
                    <div style="font-size:0.72rem; color:#8a877c; margin-top:2px;">Suggested: 12 months after the date given. You can change it.</div>
                </div>

                <div id="vxRemindBox" style="display:none;">
                    <label class="vx-label">Remind the owner in</label>
                    <select name="remind_in_days" class="vx-input">
                        <option value="3">3 days</option>
                        <option value="7" selected>1 week</option>
                        <option value="14">2 weeks</option>
                        <option value="30">1 month</option>
                    </select>
                    <div style="font-size:0.72rem; color:#8a877c; margin-top:2px;">The owner gets a reminder right away and again on that day.</div>
                </div>

                <label class="vx-label" id="vxNotesLabel">Notes (optional)</label>
                <input type="text" name="notes" maxlength="500" class="vx-input" id="vxNotes">

                <button class="confirm-btn" style="margin-top:14px;" id="vxSubmit">Save vaccination</button>
            </form>
        </div>
    </div>
</div>

{{-- ================= Procedures ================= --}}
<div data-tab-panel="procedures" style="display:none;">
    <div class="panel">
        <div class="panel-head"><h2> Surgeries &amp; procedures</h2></div>
        <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 8px;">Surgeries and procedures from this pet's invoices, and ones written in a consultation that are not billed yet. Record a new one in <strong>New consultation</strong>.</p>

        @forelse($procedures as $pr)
            @php
                $prColor = ['Paid' => '#4a7a1e', 'Billed' => '#2a5d8a', 'Not billed yet' => '#b7791f'][$pr['status']] ?? '#6b675e';
            @endphp
            <div class="rec">
                <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                    <strong style="font-size:0.95rem;">{{ $pr['name'] }}</strong>
                    <span style="background:{{ $prColor }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.7rem; font-weight:700;">{{ $pr['status'] }}</span>
                </div>
                <div style="color:#6b675e;">{{ $pr['date']->format('F d, Y') }}{{ $pr['vet'] ? ' · Dr. ' . $pr['vet'] : '' }}</div>
            </div>
        @empty
            <p style="color:#8a877c; font-size:0.9rem; margin:0;">No surgeries or procedures on record for {{ $pet->pet_name }}.</p>
        @endforelse
    </div>
</div>

{{-- ================= Appointments ================= --}}
<div data-tab-panel="appointments" style="display:none;">
    <div class="panel">
        <div class="panel-head"><h2>Appointments</h2></div>
        @forelse($pet->appointments as $a)
        <div class="rec">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <strong>{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }} · {{ $a->time_range }}</strong>
                <span style="background:{{ $a->is_emergency ? '#c0392b' : ($statusColors[$a->status] ?? '#6b675e') }}; color:#fff; border-radius:999px; padding:2px 10px; font-size:0.7rem; font-weight:700;">
                    {{ $a->is_emergency ? 'Emergency · ' : '' }}{{ ucfirst(str_replace('_', ' ', $a->status)) }}
                </span>
            </div>
            <div style="margin-top:4px;">
                @forelse($a->services as $s)
                    • {{ $s->service_name }}<br>
                @empty
                    {{ $a->service_type }}
                @endforelse
            </div>
            @if($a->vet)<div style="color:#6b675e; font-size:0.82rem;">Dr. {{ $a->vet->full_name }}</div>@endif
            @if($a->notes)<div style="color:#6b675e; font-size:0.82rem;">Owner's note: {{ $a->notes }}</div>@endif
        </div>
        @empty
        <p style="color:#8a877c; font-size:0.9rem;">No appointments yet.</p>
        @endforelse
    </div>
</div>

{{-- ================= AI chat ================= --}}
<div data-tab-panel="aichat" style="display:none;">
    <div class="panel">
        <div class="panel-head"><h2> AI chat history</h2></div>
        <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 8px;">Everything the pet owner entered in the AI chat for {{ $pet->pet_name }}. It is a screening aid, not a diagnosis.</p>
        @forelse($preConsultations as $p)
            <div class="rec">
                <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                    <strong>{{ $p->created_at->format('M d, Y · g:i A') }}</strong>
                    <span style="background:{{ $urgencyColors[$p->urgency_level] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.72rem; font-weight:700;">{{ $p->urgency_level }} urgency</span>
                </div>
                <div class="lbl">Owner reported</div>
                <div>{{ $p->symptoms }}</div>
                <div class="lbl">AI suggestion</div>
                <div>{{ str_replace(' [AI-assisted]', '', $p->suggested_action) }}</div>
            </div>
        @empty
            <p style="color:#8a877c; font-size:0.9rem;">The owner has not used the AI chat for this pet yet.</p>
        @endforelse
    </div>
</div>

<script>
// ---- Tabs ----
const tabButtons = document.querySelectorAll('[data-tab-btn]');
const tabPanels = document.querySelectorAll('[data-tab-panel]');

function showTab(name) {
    tabButtons.forEach(b => b.classList.toggle('active', b.dataset.tabBtn === name));
    tabPanels.forEach(p => p.style.display = p.dataset.tabPanel === name ? '' : 'none');
}
tabButtons.forEach(b => b.addEventListener('click', () => showTab(b.dataset.tabBtn)));
showTab(@json($tab));

// ---- Vaccination form ----
const vxForm = document.getElementById('vxForm');
const vxType = () => vxForm.querySelector('input[name="type"]:checked').value;
const vxDate = document.getElementById('vxDate');
const vxDue = document.getElementById('vxDue');
let dueTouched = false;

vxDue.addEventListener('input', () => { dueTouched = true; });

function suggestDue() {
    if (dueTouched || vxType() === 'declined' || !vxDate.value) return;
    const d = new Date(vxDate.value + 'T00:00:00');
    d.setFullYear(d.getFullYear() + 1);
    vxDue.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

function refreshVxForm() {
    const type = vxType();
    document.getElementById('vxPlaceBox').style.display = type === 'external' ? '' : 'none';
    document.getElementById('vxPlace').required = type === 'external';
    document.getElementById('vxRemindBox').style.display = type === 'declined' ? '' : 'none';
    document.getElementById('vxDueBox').style.display = type === 'declined' ? 'none' : '';
    document.getElementById('vxTimeBox').style.display = type === 'declined' ? 'none' : '';
    document.getElementById('vxDateLabel').firstChild.textContent = type === 'declined' ? 'Date declined ' : (type === 'external' ? 'Date it was given ' : 'Date given ');
    document.getElementById('vxNotesLabel').textContent = type === 'declined' ? 'Reason the owner declined (optional)' : 'Notes (optional)';
    document.getElementById('vxSubmit').textContent = type === 'declined' ? 'Save and notify the owner' : 'Save vaccination';
    suggestDue();
}

vxForm.querySelectorAll('input[name="type"]').forEach(r => r.addEventListener('change', refreshVxForm));
vxDate.addEventListener('change', suggestDue);

// "Renew now": jump to the form with this vaccine ready to record as given today.
function prefillVaccine(name) {
    vxForm.querySelector('input[name="type"][value="given"]').checked = true;
    document.getElementById('vxName').value = name;
    vxDate.value = @json(now()->format('Y-m-d'));
    dueTouched = false;
    vxDue.value = '';
    refreshVxForm();
    document.getElementById('vxFormPanel').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

refreshVxForm();
</script>
@endsection