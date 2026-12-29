@extends('layouts.admin')
@section('content')
<div class="content">
    <div class="panel panel-default">
        <div class="panel-heading">Despesas e bonificações do motorista</div>
        <div class="panel-body">
            @if(!$company)
                <p>Selecione a empresa no topo para continuar.</p>
            @else
                <form method="post" action="{{ route('admin.driver-charges.store') }}">
                    @csrf
                    @foreach($errors->all() as $error)<p class="text-danger">{{ $error }}</p>@endforeach
                    <div class="form-group">
                        <label for="charge-driver">Motorista</label>
                        <select id="charge-driver" name="driver_id" class="form-control select2" required>
                            <option value="">Escolher</option>
                            @foreach($drivers as $id=>$name)
                                <option value="{{ $id }}" @selected(old('driver_id') == $id)>{{ $name }} (#{{ $id }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="charge-week">Semana</label>
                        <select id="charge-week" name="week_id" class="form-control select2" required>
                            <option value="">Escolher</option>
                            @foreach($weeks as $week)
                                <option value="{{ $week->id }}" @selected(old('week_id',session('tvde_week_id')) == $week->id)>{{ $week->start_date }} a {{ $week->end_date }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="charge-kind">Grupo</label>
                        <select id="charge-kind" name="category" class="form-control" required>
                            <option value="">Escolher</option>
                            @foreach(App\Models\Adjustment::DRIVER_GROUPS as $code=>$name)
                                <option value="{{ $code }}" @selected(old('category') === $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="wash-count" class="form-group" hidden>
                        <label for="washes">Lavagens em grupos completos de cinco ainda por bonificar</label>
                        <input id="washes" type="number" step="5" min="5" max="500" name="washes" value="{{ old('washes',5) }}" class="form-control">
                        <p>Crédito de 5 € por cada cinco lavagens. Registe todos os grupos da semana numa só operação.</p>
                    </div>
                    <p>Confira se já existe um ajuste manual para o mesmo movimento. Esta operação afeta o extrato do motorista e mantém a rentabilidade da viatura.</p>
                    <button class="btn btn-primary" type="submit" id="charge-submit" disabled>Escolher grupo</button>
                </form>
                <script>
                (() => {
                    const kind = document.getElementById('charge-kind'), washes = document.getElementById('washes'), submit = document.getElementById('charge-submit');
                    function updateCharge() {
                        const wash = kind.value === 'lavagens_bonificadas';
                        document.getElementById('wash-count').hidden = !wash;
                        washes.disabled = !wash;
                        washes.required = wash;
                        submit.disabled = !kind.value || (wash && !washes.validity.valid);
                        submit.textContent = submit.disabled ? 'Escolher grupo e quantidade' : wash ? 'Creditar ' + (Number(washes.value) / 5 * 5) + ' €' : 'Debitar 200 €';
                    }
                    kind.addEventListener('change', updateCharge);
                    washes.addEventListener('input', updateCharge);
                    updateCharge();
                })();
                </script>
            @endif
        </div>
    </div>
</div>
@endsection
