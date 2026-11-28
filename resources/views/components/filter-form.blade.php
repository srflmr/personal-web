@props(['action', 'filters', 'id', 'placeholder'])

{{-- GET, so a filtered list has its own URL. Sorting needs the Apply button
     because the CSP blocks inline JavaScript such as onchange. --}}
<form class="filter-bar" role="search" method="GET" action="{{ $action }}">
    <div>
        <label class="form-label" for="{{ $id }}-search">Search</label>
        <input class="form-control" id="{{ $id }}-search" name="search" type="search" maxlength="100" value="{{ $filters['search'] }}" placeholder="{{ $placeholder }}">
    </div>
    <div>
        <label class="form-label" for="{{ $id }}-sort">Sort by</label>
        <select class="form-select" id="{{ $id }}-sort" name="sort">
            @foreach (\App\Http\Controllers\Controller::SORT_OPTIONS as $value => $label)
                <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-accent" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i>Apply</button>
</form>
