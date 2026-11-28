@extends('layout.default')

@section('title', 'Portfolio | ' . config('site.name'))

@section('content')
    <section class="tile tile-dark stack">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div>
                <p class="eyebrow mb-2">Portfolio</p>
                <h1 class="page-title mb-0">Projects</h1>
            </div>
            <p class="meta mb-0">
                @if ($filters['search'] !== '')
                    {{ $projects->total() }} {{ Str::plural('result', $projects->total()) }} for “{{ $filters['search'] }}”
                @else
                    {{ $projects->total() }} {{ Str::plural('project', $projects->total()) }}
                @endif
                &middot; {{ Str::lcfirst(\App\Http\Controllers\Controller::SORT_OPTIONS[$filters['sort']]) }}
            </p>
        </div>

        <x-filter-form :action="route('portfolio.index')" :filters="$filters" id="projects" placeholder="Title, description, or technology" />
    </section>

    <h2 class="visually-hidden">All projects</h2>

    @if ($projects->isEmpty())
        <x-empty-results :items="$projects" :search="$filters['search']" noun="projects" hint="Try a shorter keyword, or search by a technology such as Python or Docker." :clear-url="route('portfolio.index')" />
    @else
        <div class="row row-cols-1 row-cols-md-2 g-tiles">
            @foreach ($projects as $project)
                <div class="col">
                    <x-portfolio-card :project="$project" :featured="$projects->onFirstPage() && $loop->first" />
                </div>
            @endforeach
        </div>

        {{ $projects->links() }}
    @endif
@endsection
