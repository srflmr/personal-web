@props(['items', 'search', 'noun', 'hint', 'clearUrl'])

<div class="tile">
    <div class="empty-state">
        @if ($items->total() > 0)
            {{-- A page number after the last page. --}}
            <h2 class="h4 mb-0">This page is empty</h2>
            <a class="btn btn-outline-dark" href="{{ $items->url(1) }}">Go to the first page</a>
        @elseif ($search !== '')
            <i class="bi bi-search" aria-hidden="true"></i>
            <h2 class="h4 mb-0">No {{ $noun }} match “{{ $search }}”</h2>
            <p class="mb-0 text-body-secondary">{{ $hint }}</p>
            <a class="btn btn-outline-dark" href="{{ $clearUrl }}">Clear search</a>
        @else
            <h2 class="h4 mb-0">No {{ $noun }} yet</h2>
        @endif
    </div>
</div>
