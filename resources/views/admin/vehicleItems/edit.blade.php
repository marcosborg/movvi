@extends('layouts.admin')
@section('content')
<div class="content">

    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    {{ trans('global.edit') }} {{ trans('cruds.vehicleItem.title_singular') }}
                </div>
                <div class="panel-body">
                    <form method="POST" action="{{ route("admin.vehicle-items.update", [$vehicleItem->id]) }}" enctype="multipart/form-data">
                        @method('PUT')
                        @csrf
                        <div class="form-group {{ $errors->has('company') ? 'has-error' : '' }}">
                            <label for="company_id">{{ trans('cruds.vehicleItem.fields.company') }}</label>
                            <select class="form-control select2" name="company_id" id="company_id">
                                @foreach($companies as $id => $entry)
                                    <option value="{{ $id }}" {{ (old('company_id') ? old('company_id') : $vehicleItem->company->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('company'))
                                <span class="help-block" role="alert">{{ $errors->first('company') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.company_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('vehicle_brand') ? 'has-error' : '' }}">
                            <label class="required" for="vehicle_brand_id">{{ trans('cruds.vehicleItem.fields.vehicle_brand') }}</label>
                            <select class="form-control select2" name="vehicle_brand_id" id="vehicle_brand_id" required>
                                @foreach($vehicle_brands as $id => $entry)
                                    <option value="{{ $id }}" {{ (old('vehicle_brand_id') ? old('vehicle_brand_id') : $vehicleItem->vehicle_brand->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('vehicle_brand'))
                                <span class="help-block" role="alert">{{ $errors->first('vehicle_brand') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.vehicle_brand_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('vehicle_model') ? 'has-error' : '' }}">
                            <label class="required" for="vehicle_model_id">{{ trans('cruds.vehicleItem.fields.vehicle_model') }}</label>
                            <select class="form-control select2" name="vehicle_model_id" id="vehicle_model_id" required>
                                @foreach($vehicle_models as $id => $entry)
                                    <option value="{{ $id }}" {{ (old('vehicle_model_id') ? old('vehicle_model_id') : $vehicleItem->vehicle_model->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('vehicle_model'))
                                <span class="help-block" role="alert">{{ $errors->first('vehicle_model') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.vehicle_model_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('year') ? 'has-error' : '' }}">
                            <label class="required" for="year">{{ trans('cruds.vehicleItem.fields.year') }}</label>
                            <input class="form-control" type="text" name="year" id="year" value="{{ old('year', $vehicleItem->year) }}" required>
                            @if($errors->has('year'))
                                <span class="help-block" role="alert">{{ $errors->first('year') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.year_helper') }}</span>
                        </div>
                        <div class="form-group">
                            <label for="vin">Chassis (VIN)</label>
                            <input class="form-control" id="vin" name="vin" maxlength="17" value="{{ old('vin', $vehicleItem->vin ?? '') }}">
                            <p class="help-block">Sem matrícula, indique a empresa e o VIN de 17 caracteres. A viatura fica suspensa. Quando receber a matrícula, edite esta ficha e retire a suspensão para a ativar.</p>
                            @error('vin')<p class="text-danger">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-group {{ $errors->has('license_plate') ? 'has-error' : '' }}">
                            <label for="license_plate">{{ trans('cruds.vehicleItem.fields.license_plate') }}</label>
                            <input class="form-control" type="text" name="license_plate" id="license_plate" value="{{ old('license_plate', $vehicleItem->license_plate) }}" maxlength="32">
                            @if($errors->has('license_plate'))
                                <span class="help-block" role="alert">{{ $errors->first('license_plate') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.license_plate_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('fuel_card_id') ? 'has-error' : '' }}">
                            <label for="fuel_card_id">{{ trans('cruds.vehicleItem.fields.fuel_card') }}</label>
                            <select class="form-control select2" name="fuel_card_id" id="fuel_card_id">
                                @foreach($fuel_cards as $id => $entry)
                                    <option value="{{ $id }}" {{ (string) old('fuel_card_id', $vehicleItem->fuel_card->id ?? '') === (string) $id ? 'selected' : '' }}>{{ $entry }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('fuel_card_id'))
                                <span class="help-block" role="alert">{{ $errors->first('fuel_card_id') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.fuel_card_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('acquisition_date') ? 'has-error' : '' }}">
                            <label for="acquisition_date">{{ trans('cruds.vehicleItem.fields.acquisition_date') }}</label>
                            <input class="form-control" type="date" name="acquisition_date" id="acquisition_date" value="{{ old('acquisition_date', $vehicleItem->acquisition_date) }}">
                            @if($errors->has('acquisition_date'))
                                <span class="help-block" role="alert">{{ $errors->first('acquisition_date') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.acquisition_date_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('acquisition_value') ? 'has-error' : '' }}">
                            <label for="acquisition_value">{{ trans('cruds.vehicleItem.fields.acquisition_value') }}</label>
                            <input class="form-control" type="number" name="acquisition_value" id="acquisition_value" value="{{ old('acquisition_value', $vehicleItem->acquisition_value) }}" step="0.01">
                            @if($errors->has('acquisition_value'))
                                <span class="help-block" role="alert">{{ $errors->first('acquisition_value') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.acquisition_value_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('sale_date') ? 'has-error' : '' }}">
                            <label for="sale_date">{{ trans('cruds.vehicleItem.fields.sale_date') }}</label>
                            <input class="form-control" type="date" name="sale_date" id="sale_date" value="{{ old('sale_date', $vehicleItem->sale_date) }}">
                            @if($errors->has('sale_date'))
                                <span class="help-block" role="alert">{{ $errors->first('sale_date') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.sale_date_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('sale_value') ? 'has-error' : '' }}">
                            <label for="sale_value">{{ trans('cruds.vehicleItem.fields.sale_value') }}</label>
                            <input class="form-control" type="number" name="sale_value" id="sale_value" value="{{ old('sale_value', $vehicleItem->sale_value) }}" step="0.01">
                            @if($errors->has('sale_value'))
                                <span class="help-block" role="alert">{{ $errors->first('sale_value') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.sale_value_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('documents') ? 'has-error' : '' }}">
                            <label for="documents">{{ trans('cruds.vehicleItem.fields.documents') }}</label>
                            <div class="needsclick dropzone" id="documents-dropzone">
                            </div>
                            @if($errors->has('documents'))
                                <span class="help-block" role="alert">{{ $errors->first('documents') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.vehicleItem.fields.documents_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('suspended') ? 'has-error' : '' }}">
                            <div>
                                <input type="hidden" name="suspended" value="0">
                                <input type="checkbox" name="suspended" id="suspended" value="1" {{ $vehicleItem->suspended || old('suspended', 0) === 1 ? 'checked' : '' }}>
                                <label for="suspended" style="font-weight: 400">{{ trans('cruds.company.fields.suspended') }}</label>
                            </div>
                            @if($errors->has('suspended'))
                                <span class="help-block" role="alert">{{ $errors->first('suspended') }}</span>
                            @endif
                            <span class="help-block">{{ trans('cruds.company.fields.suspended_helper') }}</span>
                        </div>
                        <div class="form-group {{ $errors->has('is_service_vehicle') ? 'has-error' : '' }}">
                            <div>
                                <input type="hidden" name="is_service_vehicle" value="0">
                                <input type="checkbox" name="is_service_vehicle" id="is_service_vehicle" value="1" {{ old('is_service_vehicle', $vehicleItem->is_service_vehicle) ? 'checked' : '' }}>
                                <label for="is_service_vehicle" style="font-weight: 400">Viatura de serviço</label>
                            </div>
                            <span class="help-block">Não recebe faturação operacional na rentabilidade.</span>
                        </div>
                        <div class="form-group">
                            <button class="btn btn-danger" type="submit">
                                {{ trans('global.save') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>



        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    var uploadedDocumentsMap = {}
Dropzone.options.documentsDropzone = {
    url: '{{ route('admin.vehicle-items.storeMedia') }}',
    maxFilesize: 5, // MB
    addRemoveLinks: true,
    headers: {
      'X-CSRF-TOKEN': "{{ csrf_token() }}"
    },
    params: {
      size: 5
    },
    success: function (file, response) {
      $('form').append('<input type="hidden" name="documents[]" value="' + response.name + '">')
      uploadedDocumentsMap[file.name] = response.name
    },
    removedfile: function (file) {
      file.previewElement.remove()
      var name = ''
      if (typeof file.file_name !== 'undefined') {
        name = file.file_name
      } else {
        name = uploadedDocumentsMap[file.name]
      }
      $('form').find('input[name="documents[]"][value="' + name + '"]').remove()
    },
    init: function () {
@if(isset($vehicleItem) && $vehicleItem->documents)
          var files =
            {!! json_encode($vehicleItem->documents) !!}
              for (var i in files) {
              var file = files[i]
              this.options.addedfile.call(this, file)
              file.previewElement.classList.add('dz-complete')
              $('form').append('<input type="hidden" name="documents[]" value="' + file.file_name + '">')
            }
@endif
    },
     error: function (file, response) {
         if ($.type(response) === 'string') {
             var message = response //dropzone sends it's own error messages in string
         } else {
             var message = response.errors.file
         }
         file.previewElement.classList.add('dz-error')
         _ref = file.previewElement.querySelectorAll('[data-dz-errormessage]')
         _results = []
         for (_i = 0, _len = _ref.length; _i < _len; _i++) {
             node = _ref[_i]
             _results.push(node.textContent = message)
         }

         return _results
     }
}
</script>
@endsection
