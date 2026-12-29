<div class="form-group" @if(!empty($identity)) data-identity-expiry="{{ $field }}" @endif>
    <label for="{{ $field }}">{{ $label }}</label>
    <input class="form-control" type="text" name="{{ $field }}" id="{{ $field }}"
        value="{{ old($field, $document->{$field} ?? '') }}" @required($required ?? false)>
    @error($field)<span class="text-danger">{{ $message }}</span>@enderror
</div>
