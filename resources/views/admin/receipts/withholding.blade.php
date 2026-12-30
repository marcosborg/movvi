@extends('layouts.admin')
@section('content')
<div class="content">
    <h2>Retenção na fonte</h2>
    @if(!$company)
        <p class="alert alert-info">Selecione uma empresa para consultar os recibos.</p>
    @else
        <p>A leitura dos PDF é feita neste navegador. Confirme o valor no original antes de descontar. Esta consulta não altera pagamentos nem saldos.</p>
        <form class="form-inline" method="get">
            <label for="week">Semana do recibo</label>
            <select class="form-control" name="week" id="week">
                @foreach($weeks as $item)
                    <option value="{{ $item->id }}" @selected($item->id == $week)>{{ $item->start_date }} a {{ $item->end_date }}</option>
                @endforeach
                <option value="0" @selected(!$week)>Sem semana atribuída</option>
            </select>
            <button class="btn btn-default">Consultar</button>
        </form>
        <hr>
        @if($receipts->isEmpty())
            <p>Sem recibos neste período.</p>
        @else
            <div class="form-inline">
                <button class="btn btn-primary" id="analyse" disabled>Analisar PDF</button>
                <label for="result">Mostrar</label>
                <select id="result" class="form-control">
                    <option value="">Todos os recibos</option>
                    <option value="yes">Com retenção</option>
                    <option value="no">Sem retenção</option>
                    <option value="review">A conferir</option>
                </select>
            </div>
            <p id="summary" class="well well-sm" role="status">A preparar a leitura de {{ $receipts->count() }} recibos…</p>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>Motorista</th><th>Recibo</th><th>Estado</th><th>Retenção de IRS</th><th>Documento</th></tr></thead>
                    <tbody id="documents">
                    @foreach($receipts as $receipt)
                        @php($file = $receipt->file)
                        <tr data-state="review" data-pdf="{{ $file && $file->mime_type === 'application/pdf' ? '1' : '0' }}">
                            <td>{{ $receipt->driver->name }}</td>
                            <td>#{{ $receipt->id }}</td>
                            <td>{{ $receipt->paid ? 'Pago' : ($receipt->verified ? 'Validado' : 'Por validar') }}</td>
                            <td data-value>{{ !$file ? 'Sem anexo' : ($file->mime_type === 'application/pdf' ? 'Por analisar' : 'Conferir imagem') }}</td>
                            <td>@if($file)
                                <button type="button" class="btn btn-default btn-xs" data-preview>Ver</button>
                                <a href="{{ route('admin.receipts.download', $receipt) }}">Descarregar original</a>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <dialog id="original" style="width:min(96vw,960px);max-height:92vh;padding:12px;border:1px solid #bbb">
                <div style="position:sticky;top:0;background:white;padding:5px">
                    <button class="btn btn-default" id="close-preview">Fechar</button>
                    <strong id="preview-title"></strong>
                </div>
                <div id="preview-content"></div>
            </dialog>
            <script type="module" src="{{ asset('withholding/report.js?v=2') }}"></script>
        @endif
    @endif
</div>
@endsection
