@can('admin_contract_create')
    @php($terms = $driver->contract_defaults ?? [])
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
@endcan
