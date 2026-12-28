@extends('layouts.admin')
@section('content')
<div class="content">

    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    {{ trans('global.show') }} {{ trans('cruds.vehicleExpense.title') }}
                </div>
                <div class="panel-body">
                    <div class="form-group">
                        <div class="form-group">
                            <a class="btn btn-default" href="{{ route('admin.vehicle-expenses.index') }}">
                                {{ trans('global.back_to_list') }}
                            </a>
                        </div>
                        <table class="table table-bordered table-striped">
                            <tbody>
                                <tr><th>Identificador</th><td>movvi:vehicle-expense:{{ $vehicleExpense->id }}</td></tr>
                                <tr><th>NIF do fornecedor</th><td>{{ $vehicleExpense->supplier_tax_id }}</td></tr>
                                <tr><th>N.º da fatura</th><td>{{ $vehicleExpense->document_number }}</td></tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.id') }}
                                    </th>
                                    <td>
                                        {{ $vehicleExpense->id }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.vehicle_item') }}
                                    </th>
                                    <td>
                                        {{ $vehicleExpense->vehicle_item ? ($vehicleExpense->vehicle_item->license_plate ?: 'VIN '.$vehicleExpense->vehicle_item->vin) : 'Geral da frota' }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.expense_type') }}
                                    </th>
                                    <td>
                                        {{ $vehicleExpense->expense_type_label }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.supplier') }}
                                    </th>
                                    <td>
                                        {{ $vehicleExpense->supplier }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.date') }}
                                    </th>
                                    <td>
                                        {{ $vehicleExpense->date }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.description') }}
                                    </th>
                                    <td>
                                        {!! $vehicleExpense->description !!}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.files') }}
                                    </th>
                                    <td>
                                        @foreach($vehicleExpense->files as $key => $media)
                                            <a href="{{ route('admin.vehicle-expenses.downloadFile', [$vehicleExpense, $media]) }}" target="_blank">
                                                {{ trans('global.view_file') }}
                                            </a>
                                        @endforeach
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.value') }}
                                    </th>
                                    <td>
                                        {{ $vehicleExpense->value }}
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        {{ trans('cruds.vehicleExpense.fields.vat') }}
                                    </th>
                                    <td>
                                        {{ $vehicleExpense->vat }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="form-group">
                            <a class="btn btn-default" href="{{ route('admin.vehicle-expenses.index') }}">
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
