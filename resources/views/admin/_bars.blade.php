@php
    $money = $money ?? false;
    $color = $color ?? '#6FA828';
    $height = 130;
    $max = max(1, collect($series)->max($field));
    $many = count($series) > 16;
@endphp

<div style="display:flex; align-items:flex-end; gap:{{ $many ? 2 : 6 }}px; overflow-x:auto; padding-bottom:4px;">
    @foreach($series as $s)
        @php
            $v = $s[$field];
            $h = $v > 0 ? max(3, (int) round($v / $max * $height)) : 2;
            $shown = $money ? ($v >= 1000 ? number_format($v / 1000, 1) . 'k' : number_format($v)) : $v;
        @endphp
        <div title="{{ $s['long'] }}: {{ $money ? '₱' . number_format($v, 2) : $v }}"
             style="flex:1; min-width:{{ $many ? 9 : 28 }}px; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; height:{{ $height + 38 }}px;">
            @unless($many)<div style="font-size:0.64rem; font-weight:700; color:#4a463d; white-space:nowrap;">{{ $shown }}</div>@endunless
            <div style="width:100%; height:{{ $h }}px; background:{{ !empty($s['future']) ? '#E4EFD6' : $color }}; border-radius:4px 4px 0 0;"></div>
            <div style="font-size:0.62rem; color:#6b675e; margin-top:3px;">{{ $s['label'] }}</div>
        </div>
    @endforeach
</div>