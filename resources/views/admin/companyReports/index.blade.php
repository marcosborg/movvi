@extends('layouts.admin')
@section('styles')
<style>
    table {
        width: 100%;
        font-size: 14px;
    }

    tr {
        line-height: 25px;
    }

    tr:nth-child(even) {
        background-color: #eeeeee;
    }

    tr:nth-child(odd) {
        background-color: #ffffff;
    }

    .btn-sm {
        padding: 0px 5px;
        font-size: 12px;
        line-height: 1.5;
        border-radius: 3px;
        margin-left: 10px;
    }

    .unverified {
        color: #cccccc;
    }

    .verified {
        color: #00a65a;
    }

    .report-toolbar {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
        margin-top: 15px;
    }

    .report-toolbar .form-control {
        max-width: 260px;
    }
</style>
@endsection
@section('scripts')
@parent
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    validateData = () => {
        const checkboxes = document.querySelectorAll('.report-driver-row input[type="checkbox"]:checked:not(:disabled)');
        const data = [];
        checkboxes.forEach((checkbox) => {
            let driver = JSON.parse(checkbox.value);
            data.push({
                driver: driver,
                tvde_week_id: {{ session()->get('tvde_week_id') }}
            });
        });
        if (!data.length) return;
        const button = document.getElementById('validateData');
        if (button.dataset.submitting === 'true') return;
        button.dataset.submitting = 'true';
        button.disabled = true;
        $.ajax({
            method: 'POST',
            contentType: 'application/json; charset=UTF-8',
            dataType: 'json',
            processData: false,
            url: '/admin/company-reports/validate-data',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: JSON.stringify({data: data, expected_count: data.length}),
            success: (resp) => {
                if (resp.validated_count !== data.length) {
                    Swal.fire('Validação incompleta', 'Atualize a página e confirme os condutores por validar.', 'error');
                    return;
                }
                Swal.fire('Atualizado com sucesso').then(() => {
                    location.reload();
                });
            },
            error: (error) => {
                Swal.fire('Não foi possível validar', error.responseJSON?.message || 'O pedido não foi concluído. Atualize a página para confirmar o estado antes de repetir.', 'error');
            },
            complete: () => {
                delete button.dataset.submitting;
                checkCheckedCheckboxes();
            }
        });
    }

    function selectAll() {
        const checkboxes = document.querySelectorAll('input[type="checkbox"]:not(:checked):not(:disabled)');
        checkboxes.forEach((checkbox) => {
            checkbox.checked = true;
        });

        document.getElementById('selectAll').style.display = 'none';
        document.getElementById('unselectAll').style.display = 'block';
        checkCheckedCheckboxes();
    }

    function unselectAll() {
        const checkboxes = document.querySelectorAll('.report-driver-row input[type="checkbox"]:checked:not(:disabled)');
        checkboxes.forEach((checkbox) => {
            checkbox.checked = false;
        });

        document.getElementById('selectAll').style.display = 'block';
        document.getElementById('unselectAll').style.display = 'none';
        checkCheckedCheckboxes();
    }

    function checkCheckedCheckboxes() {
        const checkedCheckboxes = document.querySelectorAll('input[type="checkbox"]:checked:not(:disabled)');
        const validateButton = document.getElementById('validateData');

        validateButton.disabled = checkedCheckboxes.length === 0;
    }

    const checkboxes = document.querySelectorAll('input[type="checkbox"]');
    checkboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', checkCheckedCheckboxes);
    });
</script>
@endsection
@section('content')
<div class="content">
    @if ($company_id == 0)
        <div class="alert alert-info" role="alert">
            Selecione uma empresa para ver os extratos.
        </div>
    @else
        <div class="btn-group btn-group-justified" role="group">
            @foreach ($tvde_years as $tvde_year)
                <a href="/admin/financial-statements/year/{{ $tvde_year->id }}" class="btn btn-default {{ $tvde_year->id == $tvde_year_id ? 'disabled selected' : '' }}">{{ $tvde_year->name }}</a>
            @endforeach
        </div>
        <div class="btn-group btn-group-justified" role="group" style="margin-top: 5px;">
            @foreach ($tvde_months as $tvde_month)
                <a href="/admin/financial-statements/month/{{ $tvde_month->id }}" class="btn btn-default {{ $tvde_month->id == $tvde_month_id ? 'disabled selected' : '' }}">{{ $tvde_month->name }}</a>
            @endforeach
        </div>
        <div class="btn-group btn-group-justified" role="group" style="margin-top: 5px;">
            @foreach ($tvde_weeks as $tvde_week)
                <a href="/admin/financial-statements/week/{{ $tvde_week->id }}" class="btn btn-default {{ $tvde_week->id == $tvde_week_id ? 'disabled selected' : '' }}">Semana {{ $tvde_week->display_number ?? $tvde_week->number }}/{{ $tvde_week->display_year ?? '-' }} · {{ \Carbon\Carbon::parse($tvde_week->start_date)->format('d/m') }} a {{ \Carbon\Carbon::parse($tvde_week->end_date)->format('d/m') }}</a>
            @endforeach
        </div>
        @can('tvde_activity_create')
            <a class="btn btn-success btn-sm" href="{{ route('admin.tvde-activities.index') }}#ganhos-pop">Ganhos POP</a>
        @endcan
        @include('admin.partials.weekQuickSelect', ['tvde_weeks' => $tvde_weeks, 'tvde_week_id' => $tvde_week_id])
        <div style="margin-top:10px;"><a class="btn btn-default" href="{{ route('admin.company-reports.driver-receipt-compliance', ['tvde_week_id' => $tvde_week_id]) }}">Recibos dos motoristas ativos</a></div>

        <div class="row" style="margin-top: 20px;">
            <div class="col-md-12"><div class="alert alert-info"><strong>IVA:</strong> imposto calculado segundo o contrato do motorista; é apresentado separadamente para explicar o valor final e não representa um segundo pagamento.</div></div>
            <div class="col-md-3">
                <div class="panel panel-default">
                    <div class="panel-heading">Total motoristas</div>
                    <div class="panel-body">
                        <h3 style="margin: 0;">{{ number_format($totals['total_drivers'] ?? 0, 2) }} <small>€</small></h3>
                        <small>Valor final semanal validado</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-default">
                    <div class="panel-heading">Cedências recebidos</div>
                    <div class="panel-body">
                        <h3 style="margin: 0;">{{ number_format($totals['total_car_hire'] ?? 0, 2) }} <small>€</small></h3>
                        <small>Total de cedência efetivo da semana</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-default">
                    <div class="panel-heading">Percentuais recebidos</div>
                    <div class="panel-body">
                        <h3 style="margin: 0;">{{ number_format($totals['total_percent_value'] ?? 0, 2) }} <small>€</small></h3>
                        <small>Total de percentagem cobrada</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="panel panel-default">
                    <div class="panel-heading">Receita operacional</div>
                    <div class="panel-body">
                        <h3 style="margin: 0;">{{ number_format(($totals['total_car_hire'] ?? 0) + ($totals['total_percent_value'] ?? 0) + ($totals['total_adjustments'] ?? 0), 2) }} <small>€</small></h3>
                        <small>Cedência + percentagem + ajustes operacionais</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="panel panel-default" style="margin-top: 20px;">
            <div class="panel-heading">
                Importações da semana
            </div>
            <div class="panel-body" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                @if ($importState['uber'])
                    <form action="/admin/tvde-activities/delete-filter" method="post" style="margin:0;">
                        @csrf
                        <input type="hidden" name="week_filter" value="{{ $tvde_week_id }}">
                        <input type="hidden" name="company_filter" value="{{ $company_id }}">
                        <input type="hidden" name="platform" value="uber">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tem a certeza que pretende eliminar a importação Uber desta semana?')">Eliminar Uber</button>
                    </form>
                @else
                    <form action="{{ route('admin.tvde-activities.uploadPlatformCsv') }}" method="POST" enctype="multipart/form-data" class="inline-upload-form" style="margin:0;">
                        @csrf
                        <input type="hidden" name="tvde_week_id" value="{{ $tvde_week_id }}">
                        <input type="hidden" name="company_id" value="{{ $company_id }}">
                        <input type="hidden" name="platform" value="uber">
                        <input type="file" name="csv_file" id="uberCsvFile" accept=".csv,.txt" style="display:none;" required>
                        <button type="button" class="btn btn-info btn-sm js-inline-upload-trigger" data-file-input="uberCsvFile">Uber</button>
                    </form>
                @endif

                @if ($importState['bolt'])
                    <form action="/admin/tvde-activities/delete-filter" method="post" style="margin:0;">
                        @csrf
                        <input type="hidden" name="week_filter" value="{{ $tvde_week_id }}">
                        <input type="hidden" name="company_filter" value="{{ $company_id }}">
                        <input type="hidden" name="platform" value="bolt">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tem a certeza que pretende eliminar a importação Bolt desta semana?')">Eliminar Bolt</button>
                    </form>
                @else
                    <form action="{{ route('admin.tvde-activities.uploadPlatformCsv') }}" method="POST" enctype="multipart/form-data" class="inline-upload-form" style="margin:0;">
                        @csrf
                        <input type="hidden" name="tvde_week_id" value="{{ $tvde_week_id }}">
                        <input type="hidden" name="company_id" value="{{ $company_id }}">
                        <input type="hidden" name="platform" value="bolt">
                        <input type="file" name="csv_file" id="boltCsvFile" accept=".csv,.txt" style="display:none;" required>
                        <button type="button" class="btn btn-primary btn-sm js-inline-upload-trigger" data-file-input="boltCsvFile">Bolt</button>
                    </form>
                @endif

                @if ($importState['fuel'])
                    <form action="{{ route('admin.combustion-transactions.deleteFilter') }}" method="post" style="margin:0;">
                        @csrf
                        <input type="hidden" name="week_filter" value="{{ $tvde_week_id }}">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tem a certeza que pretende eliminar os abastecimentos desta semana?')">Eliminar Abastecimentos</button>
                    </form>
                @else
                    <form action="{{ route('admin.combustion-transactions.uploadSupplierFile') }}" method="POST" enctype="multipart/form-data" class="inline-upload-form" style="margin:0;">
                        @csrf
                        <input type="hidden" name="tvde_week_id" value="{{ $tvde_week_id }}">
                        <input type="hidden" name="supplier" value="" class="js-inline-upload-supplier">
                        <input type="file" name="supplier_file" id="fuelFile" accept=".csv,.txt,.xlsx" style="display:none;" required>
                        <button type="button" class="btn btn-primary btn-sm js-inline-upload-trigger" data-file-input="fuelFile">Abastecimentos</button>
                        <button type="button" class="btn btn-info btn-sm js-inline-upload-trigger" data-file-input="fuelFile" data-supplier="prio_combustao">Prio Combustão</button>
                    </form>
                @endif

                @if ($importState['electric'])
                    <form action="{{ route('admin.electric-transactions.deleteFilter') }}" method="post" style="margin:0;">
                        @csrf
                        <input type="hidden" name="week_filter" value="{{ $tvde_week_id }}">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tem a certeza que pretende eliminar o Prio elétrico desta semana?')">Eliminar Prio Elétrico</button>
                    </form>
                @endif

                @if ($importState['via_verde'])
                    <form action="{{ route('admin.car-tracks.deleteFilter') }}" method="post" style="margin:0;">
                        @csrf
                        <input type="hidden" name="week_filter" value="{{ $tvde_week_id }}">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tem a certeza que pretende eliminar a Via Verde desta semana?')">Eliminar Via Verde</button>
                    </form>
                @else
                    <form action="{{ route('admin.car-tracks.uploadViaVerde') }}" method="POST" enctype="multipart/form-data" class="inline-upload-form" style="margin:0;">
                        @csrf
                        <input type="hidden" name="tvde_week_id" value="{{ $tvde_week_id }}">
                        <input type="file" name="via_verde_file" id="viaVerdeFile" accept=".csv,.txt,.xlsx" style="display:none;" required>
                        <button type="button" class="btn btn-warning btn-sm js-inline-upload-trigger" data-file-input="viaVerdeFile">Via Verde</button>
                    </form>
                @endif

                @if ($importState['mileage'])
                    <form action="{{ route('admin.company-reports.delete-mileage') }}" method="POST" style="margin:0;">
                        @csrf
                        <input type="hidden" name="tvde_week_id" value="{{ $tvde_week_id }}">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tem a certeza que pretende eliminar os quilómetros importados desta semana?')">Eliminar Quilómetros</button>
                    </form>
                @else
                    <form action="{{ route('admin.company-reports.upload-mileage') }}" method="POST" enctype="multipart/form-data" class="inline-upload-form" style="margin:0;">
                        @csrf
                        <input type="hidden" name="tvde_week_id" value="{{ $tvde_week_id }}">
                        <input type="file" name="mileage_file" id="mileageFile" accept=".csv,.txt,.xlsx" style="display:none;" required>
                        <button type="button" class="btn btn-default btn-sm js-inline-upload-trigger" data-file-input="mileageFile">Quilómetros</button>
                    </form>
                @endif
            </div>
            @php
                $platformSummaries = collect($importReconciliation['platforms'] ?? []);
                $fuelSummary = $importReconciliation['fuel'] ?? null;
                $pendingImportItems = $platformSummaries->flatMap(function ($summary) {
                    return collect($summary['pending_items'] ?? [])->map(function ($item) use ($summary) {
                        return array_merge($item, ['origin' => $summary['label']]);
                    });
                });
                if ($fuelSummary && $fuelSummary['read']) {
                    $pendingImportItems = $pendingImportItems->concat(collect($fuelSummary['pending_items'] ?? [])->map(function ($item) use ($fuelSummary) {
                        return array_merge($item, ['origin' => $fuelSummary['label']]);
                    }));
                }
            @endphp
            @if($platformSummaries->isNotEmpty() || ($fuelSummary && $fuelSummary['read']))
                <div class="panel-footer" style="background:#fafafa;">
                    <div style="display:flex; gap:16px; flex-wrap:wrap; align-items:center;">
                        <strong>Verificação das importações:</strong>
                        @foreach($platformSummaries as $summary)
                            <span>
                                <strong>{{ $summary['label'] }}</strong>:
                                {{ $summary['read'] }} lidos ·
                                {{ $summary['assigned'] }} Motoristas reconhecidos
                                ({{ number_format($summary['assigned_value'], 2, ',', '.') }} €)
                                @if($summary['pending'])
                                    · <span class="text-warning"><strong>{{ $summary['pending'] }} por associar</strong></span>
                                @endif
                            </span>
                        @endforeach
                        @if($fuelSummary && $fuelSummary['read'])
                            <span>
                                <strong>{{ $fuelSummary['label'] }}</strong>:
                                {{ $fuelSummary['read'] }} lidos ·
                                {{ $fuelSummary['assigned'] }} atribuídos
                                ({{ number_format($fuelSummary['assigned_value'], 2, ',', '.') }} €)
                                @if($fuelSummary['pending'])
                                    · <span class="text-warning"><strong>{{ $fuelSummary['pending'] }} por associar</strong></span>
                                @endif
                            </span>
                        @endif
                        @if($pendingImportItems->isNotEmpty())
                            <button type="button" class="btn btn-default btn-xs" data-toggle="collapse" data-target="#importReconciliationDetails" aria-expanded="false" aria-controls="importReconciliationDetails">
                                Ver {{ $pendingImportItems->count() }} pendentes
                            </button>
                        @endif
                    </div>
                    @if($pendingImportItems->isNotEmpty())
                        <div id="importReconciliationDetails" class="collapse" style="margin-top:12px;">
                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed" style="margin-bottom:0; background:#fff;">
                                    <thead><tr><th>Origem</th><th>Referência</th><th>Motivo</th></tr></thead>
                                    <tbody>
                                        @foreach($pendingImportItems as $pending)
                                            <tr class="warning">
                                                <td>{{ $pending['origin'] }}</td>
                                                <td>{{ $pending['reference'] ?: '-' }}</td>
                                                <td>{{ $pending['reason'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="panel panel-default" style="margin-top: 20px;">
            <div class="panel-heading">
                Faturação
                <span class="label label-default" style="margin-left: 8px;">KM importados: {{ $mileageCount }}</span>
                <a class="btn btn-success btn-sm pull-right" style="margin-left:10px" href="{{ route('admin.company-reports.excel', ['sort_by' => $sortBy ?? 'name', 'sort_direction' => $sortDirection ?? 'asc']) }}">Gerar XLS</a>
                <a class="btn btn-info btn-sm pull-right" style="margin-left:10px" href="{{ route('admin.company-reports.pdf', ['download' => 1, 'sort_by' => $sortBy ?? 'name', 'sort_direction' => $sortDirection ?? 'asc']) }}" target="_blank">Gerar PDF</a>
                <button class="btn btn-success btn-sm pull-right" onclick="validateData()" id="validateData" disabled>Validar selecionados</button>
                <button class="btn btn-primary btn-sm pull-right" onclick="selectAll()" id="selectAll">Selecionar todos</button>
                <button class="btn btn-primary btn-sm pull-right" onclick="unselectAll()" id="unselectAll" style="display: none;">Remover seleção</button>
            </div>
            <div class="panel-body" style="border-bottom: 1px solid #f4f4f4;">
                <div class="report-toolbar">
                    <input type="text" id="reportSearch" class="form-control" placeholder="Filtrar por condutor ou viatura">
                    <select id="reportSortBy" class="form-control">
                        <option value="name" {{ ($sortBy ?? 'name') === 'name' ? 'selected' : '' }}>Ordenar por nome</option>
                        <option value="total" {{ ($sortBy ?? 'name') === 'total' ? 'selected' : '' }}>Melhor faturação</option>
                        <option value="weekly_km" {{ ($sortBy ?? 'name') === 'weekly_km' ? 'selected' : '' }}>Mais km</option>
                        <option value="earnings_per_km" {{ ($sortBy ?? 'name') === 'earnings_per_km' ? 'selected' : '' }}>Melhor euro/km</option>
                        <option value="percent_value" {{ ($sortBy ?? 'name') === 'percent_value' ? 'selected' : '' }}>Maior percentagem</option>
                        <option value="car_hire" {{ ($sortBy ?? 'name') === 'car_hire' ? 'selected' : '' }}>Maior cedência</option>
                    </select>
                    <select id="reportSortDirection" class="form-control">
                        <option value="asc" {{ ($sortDirection ?? 'asc') === 'asc' ? 'selected' : '' }}>Ascendente</option>
                        <option value="desc" {{ ($sortDirection ?? 'asc') === 'desc' ? 'selected' : '' }}>Descendente</option>
                    </select>
                    <select id="reportValidationFilter" class="form-control">
                        <option value="all">Todos os estados de validacao</option>
                        <option value="validated">Validados</option>
                        <option value="pending">Pendentes</option>
                    </select>
                </div>
            </div>
            <div class="table-sticky-container">
                <table class="table table-bordered table-striped table-sm">
                    <thead>
                        <tr>
                            <th>Condutor</th>
                            <th>Viatura(s)</th>
                            <th style="text-align: right; background: #eeeeee; display: none;">Bruto Uber</th>
                            <th style="text-align: right; background: #eeeeee; display: none;">Bruto Bolt</th>
                            <th style="text-align: right; background: #eeeeee; display: none;">Bruto operadores</th>
                            <th style="text-align: right;">Líquido Uber</th>
                            <th style="text-align: right;">Líquido Bolt</th>
                            @if(($totals['net_pop'] ?? 0) > 0)<th>Líquido POP</th>@endif
                            <th style="text-align: right;">KM</th>
                            <th style="text-align: right;">KM excedidos</th>
                            <th style="text-align: right;">€/km</th>
                            <th style="text-align: right; display: none;">Líquido operadores</th>
                            <th style="text-align: right;">Gorjetas</th>
                            <th style="text-align: right;">Abastecimento</th>
                            <th style="text-align: right;">Ajustes</th>
                            <th style="text-align: right;">Via verde</th>
                            <th style="text-align: right;">Taxa 6%</th>
                            <th style="text-align: right;">Percentual</th>
                            <th style="text-align: right;">Cedência</th>
                            <th style="text-align: right;">Caucao</th>
                            <th style="text-align: right">Valor da semana</th>
                            <th style="text-align: right">IVA do recibo</th>
                            <th style="text-align: right" title="Valor da semana mais o IVA registado no recibo validado. O valor efetivamente pago é registado nos recibos.">A transferir com IVA</th>
                            <th style="text-align: right">Último saldo</th>
                            <th style="text-align: right">Novo saldo</th>
                            <th style="text-align: center">Estado saldo</th>
                            <th style="text-align: right">Validar</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($drivers as $driver)
                            @if ($driver->earnings)
                                <tr
                                    class="report-driver-row"
                                    data-driver="{{ mb_strtolower($driver->name ?? '') }}"
                                    data-vat="{{ mb_strtolower($driver->driver_vat ?? '') }}"
                                    data-plate="{{ mb_strtolower($driver->license_plate ?? '') }}"
                                    data-validation="{{ $driver->current_account ? 'validated' : 'pending' }}"
                                >
                                    <td>{{ $driver->name }}<br><small class="label {{ $driver->pays_fuel ? 'label-default' : 'label-info' }}">Combustível: {{ $driver->pays_fuel ? 'cobrado' : 'isento' }}</small></td>
                                    <td>{{ $driver->license_plate ?? '-' }}</td>
                                    <td style="text-align: right; background: #eeeeee; display: none;">{{ number_format($driver->earnings['uber']['uber_gross'] ?? 0, 2) }} <small>€</small></td>
                                    <td style="text-align: right; background: #eeeeee; display: none;">{{ number_format($driver->earnings['bolt']['bolt_gross'] ?? 0, 2) }} <small>€</small></td>
                                    <td style="text-align: right; background: #eeeeee; display: none;">{{ number_format($driver->earnings['total_gross'] ?? 0, 2) }} <small>€</small></td>
                                    <td style="text-align: right">{{ number_format($driver->earnings['uber']['uber_net'] ?? 0, 2) }}<small> €</small></td>
                                    <td style="text-align: right">{{ number_format($driver->earnings['bolt']['bolt_net'] ?? 0, 2) }} <small>€</small></td>
                            @if(($totals['net_pop'] ?? 0) > 0)<td>{{ number_format($driver->earnings['pop']['pop_net'], 2) }} €</td>@endif
                                    <td style="text-align: right">{{ number_format($driver->weekly_km ?? 0, 1) }} <small>km</small></td>
                                    <td style="text-align: right">
                                        {{ number_format($driver->earnings['excess_km'] ?? 0, 1) }} <small>km</small>
                                        @if(($driver->earnings['excess_km_charge'] ?? 0) > 0)
                                            <br><strong class="text-danger">-{{ number_format($driver->earnings['excess_km_charge'], 2) }} €</strong>
                                        @endif
                                    </td>
                                    <td style="text-align: right">{{ number_format($driver->earnings_per_km ?? 0, 3) }} <small>€</small></td>
                                    <td style="text-align: right; display: none;">{{ number_format($driver->earnings['total_net'] ?? 0, 2) }} <small>€</small></td>
                                    <td style="text-align: right;">{{ number_format($driver->earnings['tips_total'], 2) }} <small>€</small></td>
                                    <td style="text-align: right;">-{{ number_format($driver->fuel, 2) }} <small>€</small>
                                        @if($driver->company_paid_charging > 0)
                                            <br><small>Empresa: {{ number_format($driver->company_paid_charging, 2) }} €</small>
                                        @endif
                                    </td>
                                    <td style="text-align: right">{{ number_format($driver->adjustments, 2) }} <small>€</small><button class="btn btn-sm" data-toggle="popover" title="Movimentos" data-html="true" data-content="
                                        @foreach($driver->earnings['adjustments_array'] as $adjustment)
                                            <strong>{{ $adjustment['name'] }} ({{ $adjustment['category_label'] ?? ($adjustment['category'] ?? 'geral') }}): </strong>{{ $adjustment['type'] == 'deduct' ? '-' : '' }}{{ $adjustment['amount'] }}€<br>
                                        @endforeach
                                        "><i class="fa-fw fas fa-eye"></i></button></td>
                                    <td style="text-align: right">{{ number_format($driver->earnings['car_track'], 2) }} <small>€</small></td>
                                    <td style="text-align: right; color: red;">{{ ($driver->earnings['iva_value'] ?? 0) > 0 ? '-' : '' }}{{ number_format($driver->earnings['iva_value'] ?? 0, 2) }} <small>€</small></td>
                                    <td style="text-align: right; color: red;">{{ ($driver->earnings['percent_value'] ?? 0) > 0 ? '-' : '' }}{{ number_format($driver->earnings['percent_value'], 2) }} <small>€</small></td>
                                    <td style="text-align: right">-{{ number_format($driver->earnings['car_hire'], 2) }} <small>€</small>
                                        @if(($driver->earnings['abatimento_aluguer'] ?? 0) > 0)
                                            <br><small class="text-success">abatimento: {{ number_format($driver->earnings['abatimento_aluguer'], 2) }} €</small>
                                        @endif
                                    </td>
                                    <td style="text-align: right" title="{{ $driver->caution_tooltip ?? '' }}">
                                        {{ $driver->caution_display ?? '0,00€' }}
                                    </td>
                                    <td style="text-align: right">{{ number_format($driver->total, 2) }} <small>€</small></td>
                                    <td style="text-align: right">{{ $driver->invoice_vat !== null ? number_format($driver->invoice_vat, 2, ',', '.') . ' €' : '—' }}</td>
                                    <td style="text-align: right">{{ $driver->total_with_invoice_vat !== null ? number_format($driver->total_with_invoice_vat, 2, ',', '.') . ' €' : '—' }}</td>
                                    <td style="text-align: right">{{ number_format($driver->last_balance, 2) }} <small>€</small></td>
                                    <td style="text-align: right">{{ number_format($driver->new_balance, 2) }} <small>€</small></td>
                                    <td style="text-align: center">
                                        @if($driver->paid_week_locked)
                                            <span class="label label-success">Pago · bloqueado</span>
                                        @elseif($driver->balance_manual_status_label)
                                            <span class="label label-primary">{{ $driver->balance_manual_status_label }}</span>
                                        @else
                                            <span class="label label-default">Por definir</span>
                                        @endif
                                        @if($driver->statement_changed)
                                            <div class="text-danger">Validado {{ number_format($driver->stored_week_value, 2) }} € · Bolt {{ number_format($driver->saved_bolt_net ?? 0, 2) }} €</div>
                                            @if(auth()->user()->hasRole('Admin'))
                                                <form method="post" action="{{ route('admin.company-reports.refresh') }}">
                                                    @csrf
                                                    <input type="hidden" name="driver_id" value="{{ $driver->id }}">
                                                    <input type="hidden" name="week_id" value="{{ $tvde_week_id }}">
                                                    <input type="hidden" name="before" value="{{ $driver->stored_week_value }}">
                                                    <input type="hidden" name="after" value="{{ round($driver->total, 2) }}">
                                                    <button type="submit" class="btn btn-warning btn-xs">Revalidar por {{ number_format($driver->total, 2) }} €</button>
                                                </form>
                                            @endif
                                        @endif
                                        @if($driver->balance_record_id && !$driver->paid_week_locked)
                                            <br><a class="btn btn-xs btn-info" href="{{ route('admin.drivers-balances.edit', $driver->balance_record_id) }}" target="_blank" style="margin-top: 4px;">Editar</a>
                                        @endif
                                    </td>
                                    <td style="text-align: right">
                                        <div class="checkbox">
                                            <label>
                                                <input type="checkbox" value="{{ json_encode($driver) }}" @checked($driver->current_account) @disabled($driver->current_account || $driver->paid_week_locked)><span class="glyphicon glyphicon-ok green-checkmark {{ $driver->current_account ? 'verified' : 'unverified' }}"></span>
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        @unless($driver->paid_week_locked)
                                            <button type="button" onclick="deleteData({{ $tvde_week_id }}, {{ $driver->id }})" class="btn btn-sm"><span class="glyphicon glyphicon-trash"></span></button>
                                        @endunless
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th title="Os totais da empresa incluem os movimentos históricos de motoristas inativos.">Totais da empresa</th>
                            <th></th>
                            <th style="text-align: right; background: #eeeeee; display: none;">{{ number_format($totals['gross_uber'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right; background: #eeeeee; display: none;">{{ number_format($totals['gross_bolt'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right; background: #eeeeee; display: none;">{{ number_format($totals['total_operators'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right;">{{ number_format($totals['net_uber'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right;">{{ number_format($totals['net_bolt'], 2) }} <small>&euro;</small></th>
                            @if(($totals['net_pop'] ?? 0) > 0)<th>{{ number_format($totals['net_pop'], 2) }} €</th>@endif
                            <th style="text-align: right;">{{ number_format($totals['total_weekly_km'] ?? 0, 1) }} <small>km</small></th>
                            <th style="text-align: right;">{{ number_format($totals['total_excess_km'] ?? 0, 1) }} <small>km</small><br>-{{ number_format($totals['total_excess_km_charge'] ?? 0, 2) }} <small>€</small></th>
                            <th style="text-align: right;">{{ number_format($totals['total_earnings_per_km'] ?? 0, 3) }} <small>&euro;/km</small></th>
                            <th style="text-align: right; display: none;">{{ number_format($totals['total_net_operators'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right;">{{ number_format($totals['tips_total'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right;">-{{ number_format($totals['total_fuel_transactions'], 2) }} <small>&euro;</small>
                                @if(($totals['total_company_paid_charging'] ?? 0) > 0)
                                    <br><small>Empresa: {{ number_format($totals['total_company_paid_charging'], 2) }} €</small>
                                    <br><small>Total importado: {{ number_format($totals['total_fuel_transactions'] + $totals['total_company_paid_charging'], 2) }} €</small>
                                @endif
                            </th>
                            <th style="text-align: right;">{{ number_format($totals['total_adjustments'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right;">{{ number_format($totals['total_car_track'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right; color: red;">{{ ($totals['total_iva_value'] ?? 0) > 0 ? '-' : '' }}{{ number_format($totals['total_iva_value'] ?? 0, 2) }} <small>&euro;</small></th>
                            <th style="text-align: right; color: red;">{{ ($totals['total_percent_value'] ?? 0) > 0 ? '-' : '' }}{{ number_format($totals['total_percent_value'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right;">-{{ number_format($totals['total_car_hire'], 2) }} <small>&euro;</small></th>
                            <th style="text-align: right;" title="{{ $totals['caution_tooltip'] ?? '' }}">
                                {{ $totals['caution_display'] ?? '0,00&euro;' }}
                            </th>
                            <th style="text-align: right;">{{ number_format($totals['total_drivers'], 2) }} <small>&euro;</small></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="panel panel-default" style="margin-top: 20px;">
            <div class="panel-heading">
                Resumo de categorias
            </div>
            <div class="panel-body">
                <table class="table table-bordered table-striped table-sm" style="margin-bottom: 0;">
                    <tbody>
                        <tr>
                            <th>Ajustes gerais / manuais</th>
                            <td style="text-align: right;">{{ number_format($totals['total_general_adjustments'] ?? 0, 2) }} <small>€</small></td>
                        </tr>
                        <tr>
                            <th>Abatimento de cedência</th>
                            <td style="text-align: right;">{{ number_format($totals['total_rent_discounts'] ?? 0, 2) }} <small>€</small></td>
                        </tr>
                        <tr>
                            <th>Diferença de faturação mínima</th>
                            <td style="text-align: right;">{{ number_format($totals['total_minimum_billing_difference'] ?? 0, 2) }} <small>€</small></td>
                        </tr>
                        <tr>
                            <th>Caução recebida</th>
                            <td style="text-align: right;">{{ number_format($totals['total_caution_received'] ?? 0, 2) }} <small>€</small></td>
                        </tr>
                        <tr>
                            <th>Caução devolvida</th>
                            <td style="text-align: right;">{{ number_format($totals['total_caution_returned'] ?? 0, 2) }} <small>€</small></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
@section('scripts')
<script>
    $(function() {
        $('[data-toggle="popover"]').popover();

        document.querySelectorAll('.js-inline-upload-trigger').forEach((button) => {
            button.addEventListener('click', function () {
                const fileInput = document.getElementById(this.dataset.fileInput);
                const form = this.closest('form');
                const supplierInput = form?.querySelector('.js-inline-upload-supplier');

                if (supplierInput) {
                    supplierInput.value = this.dataset.supplier || '';
                }

                if (fileInput) {
                    fileInput.click();
                }
            });
        });

        document.querySelectorAll('.inline-upload-form input[type="file"]').forEach((fileInput) => {
            fileInput.addEventListener('change', function () {
                if (!this.files.length) {
                    return;
                }

                this.form.submit();
            });
        });

        const searchInput = document.getElementById('reportSearch');
        const sortByFilter = document.getElementById('reportSortBy');
        const sortDirectionFilter = document.getElementById('reportSortDirection');
        const validationFilter = document.getElementById('reportValidationFilter');
        const rows = Array.from(document.querySelectorAll('.report-driver-row'));

        const updateSortParams = (preferBestFirst = false) => {
            const url = new URL(window.location.href);
            if (preferBestFirst && sortDirectionFilter) {
                sortDirectionFilter.value = sortByFilter.value === 'name' ? 'asc' : 'desc';
            }
            url.searchParams.set('sort_by', sortByFilter.value || 'name');
            url.searchParams.set('sort_direction', sortDirectionFilter?.value || 'asc');
            window.location.href = url.toString();
        };

        sortByFilter?.addEventListener('change', () => updateSortParams(true));
        sortDirectionFilter?.addEventListener('change', () => updateSortParams(false));

        const applyReportFilters = () => {
            const search = (searchInput?.value || '').trim().toLowerCase();
            const validation = validationFilter?.value || 'all';

            rows.forEach((row) => {
                const driver = row.dataset.driver || '';
                const vat = row.dataset.vat || '';
                const plate = row.dataset.plate || '';
                const rowValidation = row.dataset.validation || 'pending';

                const matchesSearch = search === '' || driver.includes(search) || vat.includes(search) || plate.includes(search);
                const matchesValidation = validation === 'all' || rowValidation === validation;

                row.style.display = matchesSearch && matchesValidation ? '' : 'none';
            });
        };

        searchInput?.addEventListener('input', applyReportFilters);
        validationFilter?.addEventListener('change', applyReportFilters);
    });

    function deleteData(tvde_week_id, driver_id) {
        Swal.fire({
            title: 'Tem a certeza?',
            text: 'Isto irá remover os dados do extrato deste condutor para esta semana.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sim, remover!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.get(`/admin/company-reports/delete-data/${tvde_week_id}/${driver_id}`, function(response) {
                    Swal.fire(
                        'Removido!',
                        'Os dados foram removidos com sucesso.',
                        'success'
                    ).then(() => {
                        location.reload();
                    });
                }).fail(function(error) {
                    Swal.fire(
                        'Erro!',
                        error.responseJSON?.message || 'Ocorreu um erro ao remover os dados.',
                        'error'
                    );
                });
            }
        });
    }
</script>
@endsection
