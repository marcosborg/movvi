@can('admin_contract_create')
    <div class="form-group">
        <label for="signed_at">Data de assinatura (apenas ao gerar o contrato)</label>
        <input class="form-control date" type="text" name="signed_at" id="signed_at" value="{{ old('signed_at') }}">
    </div>
    <p>Para gerar o contrato, indique o ano da viatura, o aluguer ou comissão e as validades dos documentos. Os contratos já emitidos mantêm-se.</p>
@endcan
