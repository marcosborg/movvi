@php
    $chosen = old('identity_type', $driver->contract_defaults['identification_type'] ?? '');
    $expiryMap = ['CC'=>'citizen_card_expires_at', 'BI'=>'citizen_card_expires_at', 'TR'=>'residence_permit_expires_at', 'PASS'=>'passport_expires_at'];
@endphp
<div class="form-group">
    <label class="required" for="identity_type">Tipo de documento de identificação</label>
    <select name="identity_type" id="identity_type" class="form-control" required>
        <option value="">Escolher</option>
        @foreach(['TR'=>'Título de residência', 'BI'=>'Bilhete de identidade', 'CC'=>'Cartão de cidadão', 'PASS'=>'Passaporte'] as $key=>$label)
            <option value="{{ $key }}" @selected($chosen === $key)>{{ $label }}</option>
        @endforeach
    </select>
    @error('identity_type')<p class="text-danger">{{ $message }}</p>@enderror
</div>
