@extends('layouts.admin')
@section('content')
<div class="content">
    @can('adjustment_create')
        <p><a class="btn btn-primary" href="{{ route('admin.driver-charges.create') }}">Despesas e bonificações do motorista</a></p>
    @endcan
    @can('vehicle_expense_create')
        <div style="margin-bottom: 10px;" class="row">
            <div class="col-lg-12">
                <a class="btn btn-success" href="{{ route('admin.vehicle-expenses.create') }}">
                    {{ trans('global.add') }} {{ trans('cruds.vehicleExpense.title_singular') }}
                </a>
                <button class="btn btn-warning" data-toggle="modal" data-target="#csvImportModal">
                    {{ trans('global.app_csvImport') }}
                </button>
                @include('csvImport.modal', ['model' => 'VehicleExpense', 'route' => 'admin.vehicle-expenses.parseCsvImport'])
                <button type="button" class="btn btn-default" id="clear-expense-filters">Limpar filtros</button>
            </div>
        </div>
    @endcan
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    {{ trans('cruds.vehicleExpense.title_singular') }} {{ trans('global.list') }}
                </div>
                <div class="panel-body">
                    <p><a class="btn btn-default" href="{{ route('admin.vehicle-expenses.index', request()->boolean('missing') ? [] : ['missing'=>1]) }}">{{ request()->boolean('missing') ? 'Mostrar todas as despesas' : 'Ver despesas sem fatura anexada' }}</a></p>
                    <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-VehicleExpense">
                        <thead>
                            <tr>
                                <th width="10">

                                </th>
                                <th>
                                    {{ trans('cruds.vehicleExpense.fields.id') }}
                                </th>
                                <th>
                                    {{ trans('cruds.vehicleExpense.fields.vehicle_item') }}
                                </th>
                                <th>
                                    {{ trans('cruds.vehicleExpense.fields.expense_type') }}
                                </th>
                                <th>
                                    {{ trans('cruds.vehicleExpense.fields.supplier') }}
                                </th>
                                <th>
                                    {{ trans('cruds.vehicleExpense.fields.date') }}
                                </th>
                                <th>
                                    {{ trans('cruds.vehicleExpense.fields.files') }}
                                </th>
                                <th>
                                    {{ trans('cruds.vehicleExpense.fields.value') }}
                                </th>
                                <th>
                                    {{ trans('cruds.vehicleExpense.fields.vat') }}
                                </th>
                                <th>
                                    &nbsp;
                                </th>
                            </tr>
                            <tr>
                                <td>
                                </td>
                                <td>
                                    <input class="search" type="text" placeholder="{{ trans('global.search') }}">
                                </td>
                                <td>
                                    <select class="search">
                                        <option value>{{ trans('global.all') }}</option>
                                        @foreach($vehicle_items as $key => $item)
                                            <option value="{{ $item->license_plate }}">{{ $item->license_plate }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select class="search" strict="true">
                                        <option value>{{ trans('global.all') }}</option>
                                        @foreach(App\Models\VehicleExpense::expenseTypes() as $key => $item)
                                            <option value="{{ $item }}">{{ $item }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input class="search" type="text" placeholder="{{ trans('global.search') }}">
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                    <input class="search" type="text" placeholder="{{ trans('global.search') }}">
                                </td>
                                <td>
                                    <input class="search" type="text" placeholder="{{ trans('global.search') }}">
                                </td>
                                <td>
                                </td>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>



        </div>
    </div>
</div>
@endsection
@section('scripts')
@parent
<script>
    $(function () {
        let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
        @can('vehicle_expense_delete')
        let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
        let deleteButton = {
            text: deleteButtonTrans,
            url: "{{ route('admin.vehicle-expenses.massDestroy') }}",
            className: 'btn-danger',
            action: function (e, dt, node, config) {
                var ids = $.map(dt.rows({ selected: true }).data(), function (entry) {
                    return entry.id
                });

                if (ids.length === 0) {
                    alert('{{ trans('global.datatables.zero_selected') }}')
                    return
                }

                if (confirm('{{ trans('global.areYouSure') }}')) {
                    $.ajax({
                        headers: {'x-csrf-token': _token},
                        method: 'POST',
                        url: config.url,
                        data: { ids: ids, _method: 'DELETE' }
                    }).done(function () { location.reload() })
                }
            }
        }
        dtButtons.push(deleteButton)
        @endcan

        let dtOverrideGlobals = {
            buttons: dtButtons,
            processing: true,
            serverSide: true,
            retrieve: true,
            stateSave: false,
            aaSorting: [],
            ajax: "{{ route('admin.vehicle-expenses.index', ['missing'=>(int)request()->boolean('missing')]) }}",
            columns: [
                { data: 'placeholder', name: 'placeholder' },
                { data: 'id', name: 'id' },
                { data: 'vehicle_item_license_plate', name: 'vehicle_item.license_plate' },
                { data: 'expense_type', name: 'expense_type' },
                { data: 'supplier', name: 'supplier' },
                { data: 'date', name: 'date' },
                { data: 'files', name: 'files', sortable: false, searchable: false },
                { data: 'value', name: 'value' },
                { data: 'vat', name: 'vat' },
                { data: 'actions', name: '{{ trans('global.actions') }}' }
            ],
            orderCellsTop: true,
            order: [[1, 'desc']],
            pageLength: 100,
        };
        let table = $('.datatable-VehicleExpense').DataTable(dtOverrideGlobals);
        localStorage.removeItem('datatable-vehicle-expenses');

        $('#clear-expense-filters').on('click', function () {
            $('.datatable-VehicleExpense thead .search').val('');
            table.search('').columns().search('').draw();
        });

        $('a[data-toggle="tab"]').on('shown.bs.tab click', function (e) {
            $($.fn.dataTable.tables(true)).DataTable()
                .columns.adjust();
        });

        let visibleColumnsIndexes = null;
        $('.datatable thead').on('input', '.search', function () {
            let strict = $(this).attr('strict') || false
            let value = strict && this.value ? "^" + this.value + "$" : this.value

            let index = $(this).parent().index()
            if (visibleColumnsIndexes !== null) {
                index = visibleColumnsIndexes[index]
            }

            table
                .column(index)
                .search(value, strict)
                .draw()
        });
        table.on('column-visibility.dt', function (e, settings, column, state) {
            visibleColumnsIndexes = []
            table.columns(":visible").every(function (colIdx) {
                visibleColumnsIndexes.push(colIdx);
            });
        });
    });
</script>
@endsection
