@extends('layouts.admin')
@section('content')
<div class="content">
    @can('driver_create')
        <div style="margin-bottom: 10px;" class="row">
            <div class="col-lg-12">
                <a class="btn btn-success" href="{{ route('admin.drivers.create') }}">
                    {{ trans('global.add') }} {{ trans('cruds.driver.title_singular') }}
                </a>
                <button class="btn btn-warning" data-toggle="modal" data-target="#csvImportModal">
                    {{ trans('global.app_csvImport') }}
                </button>
                @include('csvImport.modal', ['model' => 'Driver', 'route' => 'admin.drivers.parseCsvImport'])
            </div>
        </div>
    @endcan
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    {{ trans('cruds.driver.title_singular') }} {{ trans('global.list') }}
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-sm-4 form-group">
                            <label for="driver-state">Estado</label>
                            <select class="form-control" id="driver-state">
                                <option value="">Todos</option>
                                <option value="1">Ativos</option>
                                <option value="2">Inativos</option>
                            </select>
                        </div>
                        <div class="col-sm-4 form-group">
                            <label for="driver-assignment">Viatura</label>
                            <select class="form-control" id="driver-assignment">
                                <option value="">Todos</option>
                                <option value="with">Com viatura atribuída</option>
                                <option value="without">Sem viatura atribuída</option>
                            </select>
                        </div>
                    </div>
                    <p class="text-muted">Também pode pesquisar por NIF, carta de condução, certificado TVDE ou data de nascimento (DD/MM/AAAA).</p>
                    <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Driver">
                        <thead>
                            <tr>
                                <th width="10">

                                </th>
                                <th class="driver-list-internal">
                                    {{ trans('cruds.driver.fields.id') }}
                                </th>
                                <th class="driver-list-internal">
                                    {{ trans('cruds.driver.fields.user') }}
                                </th>
                                <th>
                                    {{ trans('cruds.user.fields.email') }}
                                </th>
                                <th>
                                    {{ trans('cruds.driver.fields.code') }}
                                </th>
                                <th>
                                    Motorista
                                </th>
                                <th>
                                    {{ trans('cruds.driver.fields.start_date') }}
                                </th>
                                <th>
                                    {{ trans('cruds.driver.fields.contract_vat') }}
                                </th>
                                <th>
                                    {{ trans('cruds.driver.fields.state') }}
                                </th>
                                <th>
                                    {{ trans('cruds.driver.fields.uber_uuid') }}
                                </th>
                                <th>
                                    {{ trans('cruds.driver.fields.bolt_name') }}
                                </th>
                                <th>
                                    {{ trans('cruds.driver.fields.bolt_individual_id') }}
                                </th>
                                <th>
                                    {{ trans('cruds.driver.fields.company') }}
                                </th>
                                <th>
                                    Viaturas atribuídas agora
                                </th>
                                <th>
                                    &nbsp;
                                </th>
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
  let excelButton = dtButtons.find(button => button.extend === 'excel');
  excelButton.exportOptions.columns = (index, _data, header) =>
    !header.classList.contains('driver-list-internal') && table.column(index).visible();
@can('driver_delete')
  let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
  let deleteButton = {
    text: deleteButtonTrans,
    url: "{{ route('admin.drivers.massDestroy') }}",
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
          data: { ids: ids, _method: 'DELETE' }})
          .done(function () { location.reload() })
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
    aaSorting: [],
    ajax: {
      url: "{{ route('admin.drivers.index') }}",
      data: function (params) {
        params.driver_state = $('#driver-state').val();
        params.assignment = $('#driver-assignment').val();
      }
    },
    columns: [
      { data: 'placeholder', name: 'identity_search', searchable: true, orderable: false },
{ data: 'id', name: 'id' },
{ data: 'user_name', name: 'user.name' },
{ data: 'user.email', name: 'user.email' },
{ data: 'code', name: 'code' },
{ data: 'name', name: 'name' },
{ data: 'start_date', name: 'start_date' },
{ data: 'contract_vat_name', name: 'contract_vat.name' },
{ data: 'state_name', name: 'state.name' },
{ data: 'uber_uuid', name: 'uber_uuid' },
{ data: 'bolt_name', name: 'bolt_name' },
{ data: 'bolt_individual_id', name: 'bolt_individual_id' },
{ data: 'company_name', name: 'company.name' },
{ data: 'active_vehicle_plates', name: 'active_vehicle_plates', orderable: false, searchable: true },
{ data: 'actions', name: '{{ trans('global.actions') }}' }
    ],
    orderCellsTop: true,
    order: [[ 1, 'desc' ]],
    pageLength: 100,
    lengthMenu: [[100, 250, 500, -1], [100, 250, 500, 'Todos']],
  };
  let table = $('.datatable-Driver').DataTable(dtOverrideGlobals);
  $('#driver-state, #driver-assignment').on('change', function () { table.ajax.reload(); });
  $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e){
      $($.fn.dataTable.tables(true)).DataTable()
          .columns.adjust();
  });
  
});

</script>
@endsection
