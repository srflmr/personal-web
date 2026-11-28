{{-- Messages stored in the session by ->with('status', ...) or ->with('error', ...). --}}
@if (session('status'))
    <div class="flash flash-success" role="status">
        <i class="bi bi-check-circle" aria-hidden="true"></i>
        <div>{{ session('status') }}</div>
    </div>
@endif

@if (session('error'))
    <div class="flash flash-error" role="alert">
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif
