@props(['action', 'filters', 'tabs', 'status', 'id', 'placeholder', 'sorts' => \App\Http\Controllers\Controller::SORT_OPTIONS])

{{-- $tabs: value => ['label' => ..., 'count' => ..., 'url' => ...] --}}
<nav class="nav nav-underline" aria-label="Status">
    @foreach ($tabs as $value => $tab)
        <a @class(['nav-link', 'active' => $status === $value]) href="{{ $tab['url'] }}" @if ($status === $value) aria-current="page" @endif>
            {{ $tab['label'] }}<span class="count">{{ $tab['count'] }}</span>
        </a>
    @endforeach
</nav>

{{-- GET, so a filtered list has its own URL. Sorting needs the Apply button because the CSP blocks inline JavaScript. --}}
<form class="admin-toolbar" role="search" method="GET" action="{{ $action }}">
    @if ($status !== array_key_first($tabs))
        <input type="hidden" name="status" value="{{ $status }}">
    @endif

    <div class="search">
        <label class="visually-hidden" for="{{ $id }}-search">Search</label>
        <i class="bi bi-search" aria-hidden="true"></i>
        <input class="form-control" id="{{ $id }}-search" name="search" type="search" maxlength="100" value="{{ $filters['search'] }}" placeholder="{{ $placeholder }}">
    </div>

    <label class="visually-hidden" for="{{ $id }}-sort">Sort</label>
    <select class="form-select" id="{{ $id }}-sort" name="sort">
        @foreach ($sorts as $value => $label)
            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
        @endforeach
    </select>

    <button class="btn btn-outline-dark" type="submit">Apply</button>
</form>
