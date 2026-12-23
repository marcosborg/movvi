<fieldset class="panel panel-default">
    <legend class="panel-heading" style="font-size: 16px; margin-bottom: 0">Documentos e contrato</legend>
    <div class="panel-body">
        <div class="row">
            @foreach (['tvde_driver_certificate_expires_at' => 'Validade do certificado TVDE', 'residence_permit_expires_at' => 'Validade da autorização de residência', 'passport_expires_at' => 'Validade do passaporte'] as $expiry => $title)
                <div class="col-md-4">
                    @include('admin.documents.partials.expiryDate', ['field' => $expiry, 'label' => $title, 'required' => false])
                </div>
            @endforeach
        </div>
        @can('admin_contract_create')
            @php($terms = $driver->contract_defaults ?? [])
            <p>Estes valores servem para preparar o contrato. Não alteram os pagamentos nem os contratos já emitidos.</p>
            <div class="row">
                @foreach (['weekly_cedencia' => 'Aluguer semanal (€)', 'commission_percent' => 'Comissão (%)', 'vehicle_year' => 'Ano da viatura'] as $key => $title)
                    <div class="col-md-4 form-group">
                        <label for="contract_{{ $key }}">{{ $title }}</label>
                        <input class="form-control" type="number" id="contract_{{ $key }}" name="contract_defaults[{{ $key }}]"
                               value="{{ old('contract_defaults.'.$key, $terms[$key] ?? '') }}"
                               @if($key === 'vehicle_year') min="1900" max="{{ now()->year + 1 }}"
                               @else min="0" step="0.01" @if($key === 'commission_percent') max="100" @endif @endif>
                    </div>
                @endforeach
            </div>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="contract_identification_type">Tipo de documento de identificação</label>
                    <select class="form-control" name="contract_defaults[identification_type]" id="contract_identification_type">
                        <option value="">Selecione</option>
                        @foreach (['CC' => 'Cartão de Cidadão (CC)', 'BI' => 'Bilhete de Identidade (BI)'] as $code => $title)
                            <option value="{{ $code }}" @selected(old('contract_defaults.identification_type', $terms['identification_type'] ?? '') === $code)>{{ $title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label for="signed_at">Data de assinatura (apenas ao gerar o contrato)</label>
                    <input class="form-control date" type="text" name="signed_at" id="signed_at" value="{{ old('signed_at') }}">
                </div>
            </div>
            <p class="help-block">Para gerar, indique o aluguer ou a comissão, o ano, o tipo de documento e as validades da identificação, da carta e do certificado TVDE. Se deixar ambos os valores em branco, serão usadas as condições já associadas ao motorista.</p>
        @endcan
    </div>
</fieldset>
