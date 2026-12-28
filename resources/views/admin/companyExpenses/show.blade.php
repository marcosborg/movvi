@extends('layouts.admin')
@section('content')
<div class="content">

    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    {{ trans('global.show') }} {{ trans('cruds.companyExpense.title') }}
                </div>
                <div class="panel-body">
                    <div class="form-group">
                        <div class="form-group">
                            <a class="btn btn-default" href="{{ route('admin.company-expenses.index') }}">
                                {{ trans('global.back_to_list') }}
                            </a>
                        </div>
                        <table class="table table-bordered table-striped">
                            <tbody>
                                <tr><th>Identificador</th><td>movvi:company-expense:{{ $companyExpense->id }}</td></tr>
                                <tr><th>NIF do fornecedor</th><td>{{ $companyExpense->supplier_tax_id }}</td></tr>
                                <tr><th>N.º da fatura</th><td>{{ $companyExpense->document_number }}</td></tr>
                                <tr><th>Fatura</th><td>@if($companyExpense->invoice_path)<a href="{{ route('admin.company-expenses.invoice', $companyExpense) }}">Descarregar fatura</a>@else Sem anexo @endif</td></tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.companyExpense.fields.id') }}
                                    </th>
                                    <td>
                                        {{ $companyExpense->id }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.companyExpense.fields.name') }}
                                    </th>
                                    <td>
                                        {{ $companyExpense->name }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.companyExpense.fields.company') }}
                                    </th>
                                    <td>
                                        {{ $companyExpense->company->name ?? '' }}
                                    </td>
                                </tr>
                                <tr><th>Categoria</th><td>{{ $companyExpense->category }}</td></tr>
                                <tr><th>Fornecedor / entidade</th><td>{{ $companyExpense->supplier }}</td></tr>
                                <tr><th>Referência</th><td>{{ $companyExpense->reference }}</td></tr>
                                <tr><th>Tipo</th><td>{{ $companyExpense->recurrence === 'once' ? 'Pontual / conta a pagar' : 'Recorrente semanal' }}</td></tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.companyExpense.fields.weekly_value') }}
                                    </th>
                                    <td>
                                        {{ $companyExpense->weekly_value }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.companyExpense.fields.start_date') }}
                                    </th>
                                    <td>
                                        {{ $companyExpense->start_date }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.companyExpense.fields.end_date') }}
                                    </th>
                                    <td>
                                        {{ $companyExpense->end_date }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.companyExpense.fields.qty') }}
                                    </th>
                                    <td>
                                        {{ $companyExpense->qty }}
                                    </td>
                                </tr>
                                <tr><th>Data de vencimento</th><td>{{ $companyExpense->due_date }}</td></tr>
                                <tr><th>Estado do pagamento</th><td>{{ ['pending' => 'Pendente', 'paid' => 'Pago', 'cancelled' => 'Cancelado'][$companyExpense->payment_status] ?? $companyExpense->payment_status }}</td></tr>
                                <tr><th>Data de pagamento</th><td>{{ $companyExpense->paid_at }}</td></tr>
                                <tr><th>Notas</th><td>{{ $companyExpense->notes }}</td></tr>
                            </tbody>
                        </table>
                        <div class="form-group">
                            <a class="btn btn-default" href="{{ route('admin.company-expenses.index') }}">
                                {{ trans('global.back_to_list') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>



        </div>
    </div>
</div>
@endsection
