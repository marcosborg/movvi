@extends('layouts.admin')
@section('content')
<div class="content">
    @if(auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Empresas Associadas'))
        <p><a class="btn btn-primary" href="{{ route('admin.receipts.withholding') }}">Retenção na fonte</a></p>
    @endif
    @can('receipt_create')
    <div style="margin-bottom: 10px;" class="row">
        <div class="col-lg-12">
            <a class="btn btn-success" href="{{ route('admin.receipts.create') }}">
                Lancar recibo manualmente
            </a>
            @if (url()->current() == url('/admin/receipts/paid'))
            <a href="/admin/receipts" class="btn btn-primary pull-right">Ver não pagos</a>
            @else
            <a href="/admin/receipts/paid" class="btn btn-primary pull-right">Ver histórico dos recibos pagos</a>
            @endif
        </div>
    </div>
    @endcan
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    {{ trans('cruds.receipt.title_singular') }} {{ trans('global.list') }}
                </div>
                <div class="panel-body">
                    <table
                        class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Receipt">
                        <thead>
                            <tr>
                                <th width="10">

                                </th>
                                <th>
                                    {{ trans('cruds.receipt.fields.id') }}
                                </th>
                                <th>
                                    {{ trans('cruds.receipt.fields.driver') }}
                                </th>
                                <th>
                                    {{ trans('cruds.receipt.fields.value') }}
                                </th>
                                <th>
                                    IVA
                                </th>
                                <th>
                                    RF estimada (contrato)
                                </th>
                                <th>
                                    Saldo atual
                                </th>
                                <th>
                                    {{ trans('cruds.receipt.fields.file') }}
                                </th>
                                <th>
                                    Valor base do recibo (sem IVA)
                                </th>
                                <th>
                                    {{ trans('cruds.receipt.fields.verified') }}
                                </th>
                                <th>
                                    {{ trans('cruds.receipt.fields.amount_transferred') }}
                                </th>
                                <th title="Preenchido pela taxa de pagamento do motorista, quando configurada. Confirme com o recibo e corrija se necessário.">IVA do recibo</th>
                                <th>
                                    {{ trans('cruds.receipt.fields.paid') }}
                                </th>
                                <th>
                                    {{ trans('cruds.receipt.fields.tvde_week') }}
                                </th>
                                <th>
                                    {{ trans('cruds.receipt.fields.created_at') }}
                                </th>
                                <th>
                                    &nbsp;
                                </th>
                            </tr>
                            <tr>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                    <select class="search receipt-driver-filter" style="width: 100%;">
                                        <option value>{{ trans('global.all') }}</option>
                                        @foreach($drivers as $key => $item)
                                        <option value="{{ $item->name }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                </td>
                                <td>
                                    <select class="search">
                                        <option value>{{ trans('global.all') }}</option>
                                        @foreach($tvde_weeks as $key => $item)
                                            <option value="{{ $item->start_date }}">{{ $item->start_date }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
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
@can('receipt_delete')
  let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
  let deleteButton = {
    text: deleteButtonTrans,
    url: "{{ route('admin.receipts.massDestroy') }}",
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
    ajax: "/admin/receipts{{ url()->current() == url('/admin/receipts/paid') ? '/paid' : '' }}",
    columns: [
      { data: 'placeholder', name: 'placeholder' },
{ data: 'id', name: 'id' },
{ data: 'driver_name', name: 'driver.name' },
{ data: 'value', name: 'value' },
{ data: 'iva', name: 'iva' },
{ data: 'rf', name: 'rf' },
{ data: 'final', name: 'final' },
{ data: 'file', name: 'file', sortable: false, searchable: false },
{ data: 'receipt_value', name: 'receipt_value', sortable: false, searchable: false },
{ data: 'verified', name: 'verified' },
{ data: 'amount_transferred', name: 'amount_transferred'},
{ data: 'invoice_vat', name: 'invoice_vat', sortable: false, searchable: false },
{ data: 'paid', name: 'paid'},
{ data: 'tvde_week_start_date', name: 'tvde_weeks.start_date' },
{ data: 'created_at', name: 'created_at' },
{ data: 'actions', name: '{{ trans('global.actions') }}' }
    ],
    orderCellsTop: true,
    order: [[ 1, 'desc' ]],
    pageLength: 100,
  };
  let table = $('.datatable-Receipt').DataTable(dtOverrideGlobals);
  $('.receipt-driver-filter').select2({
      width: '100%',
      allowClear: true,
      placeholder: '{{ trans('global.all') }}'
  });
  $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e){
      $($.fn.dataTable.tables(true)).DataTable()
          .columns.adjust();
  });
  
let visibleColumnsIndexes = null;
$('.datatable thead').on('input', 'input.search', applyColumnSearch);
$('.datatable thead').on('change', 'select.search', applyColumnSearch);
function applyColumnSearch() {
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
  }
table.on('column-visibility.dt', function(e, settings, column, state) {
      visibleColumnsIndexes = []
      table.columns(":visible").every(function(colIdx) {
          visibleColumnsIndexes.push(colIdx);
      });
  })
});

</script>
<script>
    checkPay = (receipt_id) => {
        if($('#verified-' + receipt_id).prop('checked') == true){
            $('#check-' + receipt_id).attr('disabled', 'true');
            $.post('/admin/receipts/' + receipt_id + '/pay', {_token: _token}).fail(() => location.reload());
        } else {
            alert('Falta verificar o recibo.');
            $('#check-' + receipt_id).prop('checked', false);
        }
    }

    $('.datatable-Receipt').on('input', 'input[id^="invoice_vat-"]', function () {
        this.dataset.manual = this.value !== '' ? 'true' : '';
    }).on('input', 'input[id^="receipt_value-"]', function () {
        const receiptId = this.id.slice('receipt_value-'.length);
        const vat = document.getElementById('invoice_vat-' + receiptId);
        if (!vat || !vat.dataset.vatRate || vat.dataset.manual === 'true') return;

        const baseCents = Math.round(Math.max(0, Number(this.value)) * 100);
        const rate = Math.round(Number(vat.dataset.vatRate) * 100);
        vat.value = this.value === '' ? '' : (Math.round(baseCents * rate / 10000) / 100).toFixed(2);
    });

    checkVerified = (receipt_id) => {
        var receipt_value = $('#receipt_value-' + receipt_id).val();
        var amount_transferred = $('#amount_transferred-' + receipt_id).val();
        const vat = document.getElementById('invoice_vat-' + receipt_id);
        const invoice_vat = vat.dataset.vatRate && vat.dataset.manual !== 'true' ? '' : vat.value;
        if(receipt_value.length > 0 && amount_transferred.length > 0){
            $('#verified-' + receipt_id).attr('disabled', 'true');
            $.ajax({url: '/admin/receipts/' + receipt_id + '/verify', method: 'POST', data: {_token: _token, _method: 'PATCH', receipt_value: receipt_value, amount_transferred: amount_transferred, invoice_vat: invoice_vat}}).then((resp) => {
                $('#receipt_value-' + receipt_id).attr('disabled', 'true');
                $('#amount_transferred-' + receipt_id).attr('disabled', 'true');
                $('#invoice_vat-' + receipt_id).attr('disabled', 'true');
            }).fail((xhr) => { alert(xhr.responseJSON?.message || 'Não foi possível validar o recibo.'); location.reload(); });
        } else {
            alert('Valor do recibo e quantia a transferir obrigatórios.');
            $('#verified-' + receipt_id).prop('checked', false);
            $('#amount_transferred-' + receipt_id).prop('checked', false);
        }
    }
</script>
@endsection
