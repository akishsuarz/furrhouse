{{-- Previous / Next buttons for any paginator. Same size and look on every page.
     Usage: @include('partials.pager', ['paginator' => $owners])
     Optional: 'prev' => 'Newer', 'next' => 'Older' --}}
@if($paginator->hasPages())
<div class="pager">
    <span class="pager-info">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
    <div class="pager-btns">
        @if($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" class="pager-btn">← {{ $prev ?? 'Previous' }}</a>
        @else
            <span class="pager-btn disabled">← {{ $prev ?? 'Previous' }}</span>
        @endif
        @if($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" class="pager-btn">{{ $next ?? 'Next' }} →</a>
        @else
            <span class="pager-btn disabled">{{ $next ?? 'Next' }} →</span>
        @endif
    </div>
</div>
@endif
