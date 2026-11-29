{{-- Shown above a form after validation fails. Each item links to its field; "technologies.0" links to "technologies". --}}
@if ($errors->any())
    <div class="flash flash-error error-summary" role="alert">
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <div>
            {{ count($errors->keys()) === 1 ? '1 field needs attention:' : count($errors->keys()).' fields need attention:' }}
            <ul>
                @foreach ($errors->keys() as $key)
                    <li><a href="#{{ Str::before($key, '.') }}">{{ $errors->first($key) }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
