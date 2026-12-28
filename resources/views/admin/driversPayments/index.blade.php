@extends('layouts.admin')
@section('content')
<div class="content" id="driver-payments">
    <h3>Pagamentos a motoristas</h3>
    @if(!$company)
        <div class="alert alert-info">Selecione uma empresa no topo da página para consultar os pagamentos.</div>
    @else
        <p>{{ $company->name }} · Apenas recibos validados. A descarga não executa transferências nem altera o estado dos recibos.</p>
        <div class="panel panel-default">
            <div class="panel-heading">
                <form method="get" class="form-inline" action="{{ route('admin.drivers-payments.index') }}">
                    <a class="btn {{ !$paid ? 'btn-primary' : 'btn-default' }}" href="{{ route('admin.drivers-payments.index') }}">Por pagar</a>
                    <a class="btn {{ $paid ? 'btn-primary' : 'btn-default' }}" href="{{ route('admin.drivers-payments.index', ['status'=>'paid']) }}">Pagos</a>
                    <input type="hidden" name="status" value="{{ $paid ? 'paid' : 'pending' }}">
                    <label for="week">Semana</label>
                    <select class="form-control" id="week" name="week">
                        <option value="0">Todas</option>
                        @foreach($weeks as $period)
                            <option value="{{ $period->id }}" @selected($week == $period->id)>{{ $period->start_date }} a {{ $period->end_date }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-default">Filtrar</button>
                </form>
            </div>
            <div class="panel-body">
                <form method="post" id="batch-form" action="{{ route('admin.drivers-payments.excel') }}">
                    @csrf
                    <input name="status" type="hidden" value="{{ $paid ? 'paid' : 'pending' }}">
                    <div class="table-responsive" style="max-height:420px">
                        <table class="table table-striped table-hover">
                            <thead><tr>
                                <th><label><input id="select-page" type="checkbox"> Todos</label></th>
                                <th>Recibo</th><th>Motorista</th><th>Semana</th><th>IBAN</th><th class="text-right">Valor</th><th>Lote XML</th>
                            </tr></thead>
                            <tbody>
                            @forelse($receipts as $receipt)
                                @php
                                    $cents = \App\Services\DriverPaymentExport::cents($receipt->amount_transferred);
                                    $iban = preg_replace('/\s+/', '', (string) $receipt->driver->iban);
                                    $ref = $reserved[$receipt->id] ?? null;
                                @endphp
                                <tr>
                                    <td><input type="checkbox" name="selectedReceipts[]" aria-label="Recibo {{ $receipt->id }}" value="{{ $receipt->id }}"
                                        data-cents="{{ $cents }}" data-batch="{{ $ref }}" @disabled(!$cents)></td>
                                    <td>#{{ $receipt->id }}</td>
                                    <td>{{ $receipt->driver->name }}</td>
                                    <td>{{ $receipt->tvde_week?->start_date }} – {{ $receipt->tvde_week?->end_date }}</td>
                                    <td>{{ $iban ? '•••• '.substr($iban, -4) : 'Em falta' }}</td>
                                    <td class="text-right">{{ $cents ? number_format($cents / 100, 2, ',', ' ').' €' : 'Sem valor positivo' }}</td>
                                    <td>{{ $ref ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7">Sem recibos validados para esta seleção.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <p style="margin-top:12px"><strong id="batch-summary" aria-live="polite">0 pagamentos · 0,00 €</strong> · Máximo de 500 recibos por ficheiro</p>
                    <button type="submit" class="btn btn-success" id="batch-excel" formnovalidate disabled>Exportar Excel de conferência</button>
                    @unless($paid)
                        <hr>
                        <h4>Preparar XML SEPA</h4>
                        <p>Uma transferência por recibo. Confirme a conta de origem e os dados dos motoristas. Verifique com o banco o formato pain.001.001.09 antes de importar.</p>
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="debtor_iban">IBAN de origem de {{ $company->name }}</label>
                                <input id="debtor_iban" name="debtor_iban" type="text" autocomplete="off" class="form-control" maxlength="60" required>
                            </div>
                            <div class="form-group col-sm-4">
                                <label for="execution_date">Data de execução pretendida</label>
                                <input id="execution_date" name="execution_date" type="date" min="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" class="form-control" required>
                            </div>
                        </div>
                        <p><label><input type="checkbox" id="batch-confirm" name="confirmed" value="1" required> Conferi as contas, a seleção e o total e confirmei que estes recibos ainda não foram pagos.</label></p>
                        <button class="btn btn-primary" type="submit" formaction="{{ route('admin.drivers-payments.xml') }}" id="batch-xml" disabled>Gerar XML SEPA</button>
                        <input type="hidden" name="repeat" id="batch-repeat" value="">
                        <p id="batch-warning" role="status"></p>
                    @endunless
                </form>
            </div>
        </div>
        <div class="panel panel-default">
            <div class="panel-heading"><strong>Histórico de lotes XML</strong></div>
            <div class="panel-body">
                <p>Para recuperar um XML ainda não pago, selecione todos os recibos desse lote com a data e o IBAN de origem originais. Não submeta o mesmo lote duas vezes ao banco.</p>
                <p>O Excel apresenta os valores originais e o estado atual dos recibos no Movvi. Atualize a página depois de gerar o XML.</p>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Lote</th><th>Execução prevista</th><th>Pagamentos</th><th>Total</th><th>Conferência</th></tr></thead>
                        <tbody>
                        @forelse($history as $batch)
                            <tr>
                                <td>{{ $batch['id'] }}</td>
                                <td>{{ $batch['date'] }}</td>
                                <td>{{ count($batch['rows']) }}</td>
                                <td>{{ number_format($batch['total']/100, 2, ',', ' ') }} €</td>
                                <td><form method="post" action="{{ route('admin.drivers-payments.excel') }}">
                                    @csrf
                                    <button class="btn btn-default btn-sm" name="batch" value="{{ $batch['id'] }}">Excel do lote</button>
                                </form></td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Ainda não foram gerados lotes nesta empresa.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
@section('scripts')
@parent
<script>
(function () {
    const form = document.getElementById('batch-form');
    if (!form) return;
    const boxes = Array.from(form.querySelectorAll('[data-cents]:enabled'));
    const all = document.getElementById('select-page');
    const xml = document.getElementById('batch-xml');
    const confirm = document.getElementById('batch-confirm');
    function update() {
        const selected = boxes.filter(box => box.checked);
        const cents = selected.reduce((sum, box) => sum + Number(box.dataset.cents), 0);
        const invalid = !selected.length || selected.length > 500;
        all.checked = selected.length > 0 && selected.length === boxes.length;
        all.indeterminate = !!selected.length && !all.checked;
        document.getElementById('batch-summary').textContent = selected.length + ' pagamentos · ' +
            (cents / 100).toLocaleString('pt-PT', {style:'currency', currency:'EUR'});
        document.getElementById('batch-excel').disabled = invalid;
        if (xml) {
            const previous = selected.find(box => box.dataset.batch)?.dataset.batch;
            const mixed = previous && !selected.every(box => box.dataset.batch === previous);
            xml.disabled = invalid || mixed || !confirm.checked;
            document.getElementById('batch-repeat').value = previous || '';
            xml.textContent = previous ? 'Repetir descarga do lote original' : 'Gerar XML SEPA';
            document.getElementById('batch-warning').textContent = mixed
                ? 'Não misture recibos de lotes anteriores com outros pagamentos.'
                : previous ? 'Lote já gerado. Selecione o lote completo. Não o volte a enviar ao banco.' : '';
        }
    }
    all.addEventListener('change', () => boxes.forEach(box => box.checked = all.checked));
    form.addEventListener('change', event => {
        if (confirm && event.target !== confirm) confirm.checked = false;
        update();
    });
    update();
})();
</script>
@endsection
