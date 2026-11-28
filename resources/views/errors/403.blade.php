@extends('layout.default')

@section('title', 'Access denied | ' . config('site.name'))

@section('content')
    <section class="tile tile-dark d-flex flex-column gap-3">
        <p class="eyebrow mb-0">Error 403</p>
        <h1 class="page-title mb-0">Access denied</h1>
        <p class="lead-text mb-0">You do not have permission to open this page.</p>
        <div class="d-flex flex-wrap gap-2 pt-2">
            <a class="btn btn-accent" href="{{ route('home') }}">Back to home</a>
        </div>
    </section>
@endsection
