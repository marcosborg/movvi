<div class="row">
    <div class="col-md-4 form-group">
        <label for="supplier_tax_id">NIF do fornecedor</label>
        <input class="form-control" id="supplier_tax_id" name="supplier_tax_id" maxlength="32" value="{{ old('supplier_tax_id', $expense->supplier_tax_id ?? '') }}">
        @error('supplier_tax_id')<p class="text-danger">{{ $message }}</p>@enderror
    </div>
    <div class="col-md-4 form-group">
        <label for="document_number">N.º da fatura</label>
        <input class="form-control" id="document_number" name="document_number" maxlength="120" value="{{ old('document_number', $expense->document_number ?? '') }}">
        @error('document_number')<p class="text-danger">{{ $message }}</p>@enderror
    </div>
    @if($companyInvoice)
        <div class="col-md-4 form-group">
            <label for="invoice">Fatura (PDF, JPG ou PNG até 10 MB)</label>
            <input id="invoice" name="invoice" type="file" accept=".pdf,.jpg,.jpeg,.png">
            @if($expense?->invoice_path)
                <a href="{{ route('admin.company-expenses.invoice', $expense) }}">Fatura atual</a> · Um novo ficheiro substitui o anterior.
            @endif
            @error('invoice')<p class="text-danger">{{ $message }}</p>@enderror
        </div>
    @endif
</div>
