@extends('layout.default')

@section('title', 'Blog | ' . config('site.name'))

@section('content')
    <section class="tile tile-dark stack">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div>
                <p class="eyebrow mb-2">Blog</p>
                <h1 class="page-title mb-0">Writing</h1>
            </div>
            <p class="meta mb-0">
                @if ($filters['search'] !== '')
                    {{ $blogs->total() }} {{ Str::plural('result', $blogs->total()) }} for “{{ $filters['search'] }}”
                @else
                    {{ $blogs->total() }} {{ Str::plural('article', $blogs->total()) }}
                @endif
                &middot; {{ Str::lcfirst(\App\Http\Controllers\Controller::SORT_OPTIONS[$filters['sort']]) }}
            </p>
        </div>

        <x-filter-form :action="route('blog.index')" :filters="$filters" id="articles" placeholder="Title, content, or category" />
    </section>

    <h2 class="visually-hidden">All articles</h2>

    @if ($blogs->isEmpty())
        <x-empty-results :items="$blogs" :search="$filters['search']" noun="articles" hint="Try a shorter keyword, or search by a category such as Tutorial." :clear-url="route('blog.index')" />
    @else
        <div class="row g-tiles">
            @foreach ($blogs as $blog)
                {{-- The first article on each page spans the full width; the rest share two columns. --}}
                <div @class(['col-12', 'col-md-6' => ! $loop->first])>
                    <x-blog-card :blog="$blog" :featured="$loop->first" />
                </div>
            @endforeach
        </div>

        {{ $blogs->links() }}
    @endif
@endsection
