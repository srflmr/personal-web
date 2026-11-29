@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'optional' => false])

<div>
    <label class="form-label" for="{{ $name }}">{{ $label }}@if ($optional) <span class="text-body-secondary fw-normal">(optional)</span>@endif</label>
    <input
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        {{-- A password is never sent back to the page, and a file input has no value. Old input that is not text (for example name[]=x) is ignored. --}}
        @if (! in_array($type, ['password', 'file'])) value="{{ is_string(old($name)) ? old($name) : $value }}" @endif
        @if ($errors->has($name) || $help) aria-describedby="{{ trim(($errors->has($name) ? $name.'-error ' : '').($help ? $name.'-help' : '')) }}" @endif
        @error($name) aria-invalid="true" @enderror
    >
    @error($name)
        <div class="invalid-feedback" id="{{ $name }}-error">{{ $message }}</div>
    @enderror
    @if ($help)
        <div class="form-text" id="{{ $name }}-help">{{ $help }}</div>
    @endif
</div>
