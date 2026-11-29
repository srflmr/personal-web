@extends('layout.default')

@section('title', 'Page expired | ' . config('site.name'))

@section('content')
    <section class="tile tile-dark d-flex flex-column gap-3">
        <p class="eyebrow mb-0">Error 419</p>
        <h1 class="page-title mb-0">Page expired</h1>
        <p class="lead-text mb-0">The page was open for too long, so the form could not be sent. Go back, refresh the page, and try again.</p>
        <div class="d-flex flex-wrap gap-2 pt-2">
            <a class="btn btn-accent" href="{{ route('home') }}">Back to home</a>
        </div>
    </section>
@endsection
