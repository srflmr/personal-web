@props(['name', 'label', 'value' => null, 'help' => null, 'rows' => 3])

<div>
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    {{-- The value starts right after the tag: browsers drop one line break there. Old input that is not text is ignored. --}}
    <textarea
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($errors->has($name) || $help) aria-describedby="{{ trim(($errors->has($name) ? $name.'-error ' : '').($help ? $name.'-help' : '')) }}" @endif
        @error($name) aria-invalid="true" @enderror
    >{{ is_string(old($name)) ? old($name) : $value }}</textarea>
    @error($name)
        <div class="invalid-feedback" id="{{ $name }}-error">{{ $message }}</div>
    @enderror
    @if ($help)
        <div class="form-text" id="{{ $name }}-help">{{ $help }}</div>
    @endif
</div>
