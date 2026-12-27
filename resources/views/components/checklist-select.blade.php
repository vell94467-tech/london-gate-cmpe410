@props(['label', 'name', 'options', 'selected' => null])
<label for="{{ $name }}">{{ $label }}</label>
<select name="{{ $name }}" id="{{ $name }}" required @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    <option value="">Choose {{ strtolower($label) }}</option>
    @foreach ($options as $option)
        <option value="{{ $option }}" @selected(old($name, $selected) === $option)>{{ $option }}</option>
    @endforeach
</select>
@error($name) <p class="error" id="{{ $name }}-error">{{ $message }}</p> @enderror
