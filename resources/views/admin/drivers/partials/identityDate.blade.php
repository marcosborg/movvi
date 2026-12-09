<div @class(['form-group', 'has-error' => $errors->has($field)])>
    <label class="required" for="{{ $field }}">{{ $label }}</label>
    <input class="form-control" type="date" name="{{ $field }}" id="{{ $field }}"
        value="{{ old($field, $driver?->{$field}) }}" required>
    @error($field)
        <span class="help-block" role="alert">{{ $message }}</span>
    @enderror
</div>
