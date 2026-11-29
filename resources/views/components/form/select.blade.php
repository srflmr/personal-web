@props(['name', 'label', 'options', 'value' => null, 'placeholder' => null, 'help' => null])

<div>
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <select
        {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}
        id="{{ $name }}"
        name="{{ $name }}"
        @if ($errors->has($name) || $help) aria-describedby="{{ trim(($errors->has($name) ? $name.'-error ' : '').($help ? $name.'-help' : '')) }}" @endif
        @error($name) aria-invalid="true" @enderror
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        {{-- Old input that is not a single value (for example name[]=x) is ignored. --}}
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) (is_scalar(old($name)) ? old($name) : $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <div class="invalid-feedback" id="{{ $name }}-error">{{ $message }}</div>
    @enderror
    @if ($help)
        <div class="form-text" id="{{ $name }}-help">{{ $help }}</div>
    @endif
</div>
