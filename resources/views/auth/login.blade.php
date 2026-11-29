@extends('layout.admin')

@section('title', 'Sign in')

@section('content')
    <div class="admin-login">
        <div class="panel">
            <div class="panel-body">
                <a class="admin-brand" href="{{ route('home') }}">
                    <img src="{{ asset('favicon.svg') }}" alt="" width="32" height="32">
                    <span>{{ config('site.name') }}<small>Admin</small></span>
                </a>

                <h1 class="h5 fw-bold mb-0 text-center">Sign in to manage content</h1>

                @error('credentials')
                    <div class="flash flash-error" role="alert">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <div>{{ $message }}</div>
                    </div>
                @enderror

                <form class="d-flex flex-column gap-3" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <x-form.input name="email" label="Email" type="email" maxlength="254" autocomplete="username" required autofocus />
                    <x-form.input name="password" label="Password" type="password" maxlength="128" autocomplete="current-password" required />
                    <button class="btn btn-dark w-100" type="submit">Sign in</button>
                </form>

                <p class="small text-body-secondary mb-0 text-center">After 5 failed attempts in a minute, sign-in pauses for one minute. You are signed out after 2 hours without activity.</p>
            </div>
        </div>
    </div>
@endsection
