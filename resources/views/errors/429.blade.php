@extends('layout.default')

@section('title', 'Too many requests | ' . config('site.name'))

@section('content')
    <section class="tile tile-dark d-flex flex-column gap-3">
        <p class="eyebrow mb-0">Error 429</p>
        <h1 class="page-title mb-0">Too many requests</h1>
        <p class="lead-text mb-0">You sent too many requests in a short time. Wait a minute, then try again.</p>
        <div class="d-flex flex-wrap gap-2 pt-2">
            <a class="btn btn-accent" href="{{ route('home') }}">Back to home</a>
        </div>
    </section>
@endsection
