<div class="form-group {{ $errors->has('receipt_vat_rate') ? 'has-error' : '' }}">
    <label for="receipt_vat_rate">Taxa de IVA a pagar no recibo (%)</label>
    <input class="form-control" type="number" name="receipt_vat_rate" id="receipt_vat_rate"
        min="0.01" max="100" step="0.01" value="{{ old('receipt_vat_rate', $driver->receipt_vat_rate ?? '') }}">
    @error('receipt_vat_rate')
        <span class="help-block" role="alert">{{ $message }}</span>
    @enderror
    <span class="help-block">Preencha apenas para motoristas a quem a empresa paga IVA sobre o recibo.</span>
</div>
