<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\CsvImportTrait;
use App\Http\Controllers\Traits\MediaUploadingTrait;
use App\Http\Requests\MassDestroyVehicleExpenseRequest;
use App\Http\Requests\StoreVehicleExpenseRequest;
use App\Http\Requests\UpdateVehicleExpenseRequest;
use App\Models\VehicleExpense;
use App\Models\VehicleItem;
use Gate;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class VehicleExpensesController extends Controller
{
    use MediaUploadingTrait, CsvImportTrait, \App\Http\Controllers\Traits\ScopesExpenseCompany;

    public function index(Request $request)
    {
        abort_if(Gate::denies('vehicle_expense_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = VehicleExpense::with(['vehicle_item' => fn ($q) => $q->withTrashed(), 'media'])->select(sprintf('%s.*', (new VehicleExpense)->table));
            if ($companyId = $this->expenseCompany()) {
                $query->forCompany($companyId);
            }
            if ($request->boolean('missing')) {
                $query->whereDoesntHave('media', fn ($q) => $q->where('collection_name', 'files'));
            }
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate      = 'vehicle_expense_show';
                $editGate      = 'vehicle_expense_edit';
                $deleteGate    = 'vehicle_expense_delete';
                $crudRoutePart = 'vehicle-expenses';

                return view('partials.datatablesActions', compact(
                    'viewGate',
                    'editGate',
                    'deleteGate',
                    'crudRoutePart',
                    'row'
                ));
            });

            $table->editColumn('id', function ($row) {
                return $row->id ? $row->id : '';
            });
            $table->addColumn('vehicle_item_license_plate', function ($row) {
                return $row->vehicle_item ? ($row->vehicle_item->license_plate ?: 'VIN '.$row->vehicle_item->vin) : 'Geral da frota';
            });

            $table->editColumn('expense_type', function ($row) {
                return $row->expense_type_label;
            });
            $table->editColumn('supplier', function ($row) {
                return $row->supplier ?: '';
            });

            $table->editColumn('files', function ($row) {
                if (! $row->files) {
                    return '';
                }
                $links = [];
                foreach ($row->files as $media) {
                    $links[] = '<a href="'.route('admin.vehicle-expenses.downloadFile', [$row, $media]).'">'.trans('global.downloadFile').'</a>';
                }

                return implode(', ', $links);
            });
            $table->editColumn('value', function ($row) {
                return $row->value ? $row->value : '';
            });
            $table->editColumn('vat', function ($row) {
                return $row->vat ? $row->vat : '';
            });

            $table->rawColumns(['actions', 'placeholder', 'vehicle_item', 'files']);

            return $table->make(true);
        }

        $vehicle_items = $this->vehicleItemsWithExpenses()->get();

        return view('admin.vehicleExpenses.index', compact('vehicle_items'));
    }

    public function create()
    {
        abort_if(Gate::denies('vehicle_expense_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $vehicle_items = $this->activeVehicleItems()
            ->get()->mapWithKeys(fn ($item) => [$item->id => $item->license_plate ?: 'VIN '.$item->vin])
            ->prepend(trans('global.pleaseSelect'), '');

        return view('admin.vehicleExpenses.create', compact('vehicle_items'));
    }

    public function store(StoreVehicleExpenseRequest $request)
    {
        $vehicleExpense = VehicleExpense::create($this->expenseData($request));

        foreach ($request->input('files', []) as $file) {
            $vehicleExpense->addMedia(storage_path('tmp/uploads/' . basename($file)))->toMediaCollection('files');
        }

        if ($media = $request->input('ck-media', false)) {
            Media::where('model_type', VehicleExpense::class)->where('collection_name', 'ck-media')
                ->where('model_id', 0)->whereIn('id', $media)->update(['model_id' => $vehicleExpense->id]);
        }

        return redirect()->route('admin.vehicle-expenses.index');
    }

    public function edit(VehicleExpense $vehicleExpense)
    {
        $this->checkExpense($vehicleExpense);
        abort_if(Gate::denies('vehicle_expense_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $vehicle_items = $this->activeVehicleItems($vehicleExpense->vehicle_item_id)
            ->get()->mapWithKeys(fn ($item) => [$item->id => $item->license_plate ?: 'VIN '.$item->vin])
            ->prepend(trans('global.pleaseSelect'), '');

        $vehicleExpense->load('vehicle_item');

        return view('admin.vehicleExpenses.edit', compact('vehicleExpense', 'vehicle_items'));
    }

    public function update(UpdateVehicleExpenseRequest $request, VehicleExpense $vehicleExpense)
    {
        $this->checkExpense($vehicleExpense);
        $data = $this->expenseData($request, $vehicleExpense->vehicle_item_id);
        $before = $vehicleExpense->fleet_company_id ?: VehicleItem::withTrashed()
            ->whereKey($vehicleExpense->vehicle_item_id)->value('company_id');
        $after = $data['fleet_company_id'] ?: VehicleItem::whereKey($data['vehicle_item_id'])->value('company_id');
        abort_if($before && (int) $before !== (int) $after, 409, 'Não pode transferir uma despesa entre empresas.');
        $vehicleExpense->update($data);

        if (count($vehicleExpense->files) > 0) {
            foreach ($vehicleExpense->files as $media) {
                if (! in_array($media->file_name, $request->input('files', []))) {
                    $media->delete();
                }
            }
        }
        $media = $vehicleExpense->files->pluck('file_name')->toArray();
        foreach ($request->input('files', []) as $file) {
            if (count($media) === 0 || ! in_array($file, $media)) {
                $vehicleExpense->addMedia(storage_path('tmp/uploads/' . basename($file)))->toMediaCollection('files');
            }
        }

        return redirect()->route('admin.vehicle-expenses.index');
    }

    public function show(VehicleExpense $vehicleExpense)
    {
        $this->checkExpense($vehicleExpense);
        abort_if(Gate::denies('vehicle_expense_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $vehicleExpense->load('vehicle_item');

        return view('admin.vehicleExpenses.show', compact('vehicleExpense'));
    }

    public function destroy(VehicleExpense $vehicleExpense)
    {
        $this->checkExpense($vehicleExpense);
        abort_if(Gate::denies('vehicle_expense_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $vehicleExpense->delete();

        return back();
    }

    public function massDestroy(MassDestroyVehicleExpenseRequest $request)
    {
        $vehicleExpenses = VehicleExpense::find(request('ids'));

        foreach ($vehicleExpenses as $vehicleExpense) {
            $this->checkExpense($vehicleExpense);
            $vehicleExpense->delete();
        }

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function downloadFile(VehicleExpense $vehicleExpense, Media $media)
    {
        abort_if(Gate::denies('vehicle_expense_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        abort_unless($media->model_type === VehicleExpense::class && (int) $media->model_id === (int) $vehicleExpense->id, Response::HTTP_NOT_FOUND);

        $this->checkExpense($vehicleExpense);

        return Storage::disk($media->disk)->download($media->getPathRelativeToRoot(), $media->file_name);
    }

    public function storeCKEditorImages(Request $request)
    {
        abort_if(Gate::denies('vehicle_expense_create') && Gate::denies('vehicle_expense_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $model         = new VehicleExpense();
        $model->id     = $request->input('crud_id', 0);
        $model->exists = true;
        $media         = $model->addMediaFromRequest('upload')->toMediaCollection('ck-media');

        return response()->json(['id' => $media->id, 'url' => $media->getUrl()], Response::HTTP_CREATED);
    }

    private function checkExpense(VehicleExpense $expense): void
    {
        if ($expense->exists && ($company = $this->expenseCompany())) {
            abort_unless(VehicleExpense::forCompany($company)->whereKey($expense->id)->exists(), 403);
        }
    }

    private function activeVehicleItems(?int $includeVehicleId = null)
    {
        $companyId = $this->expenseCompany();

        return VehicleItem::query()
            ->when($companyId && (int) $companyId !== 0, fn ($query) => $query->where('company_id', (int) $companyId))
            ->where(function ($query) use ($includeVehicleId) {
                $query->whereNull('suspended')->orWhere('suspended', false)
                    ->orWhere(fn ($v) => $v->where('license_plate', '')->whereNotNull('vin'));
                if ($includeVehicleId) {
                    $query->orWhere('vehicle_items.id', $includeVehicleId);
                }
            })
            ->orderBy('license_plate');
    }

    private function vehicleItemsWithExpenses()
    {
        $companyId = $this->expenseCompany();

        return VehicleItem::withTrashed()
            ->whereIn('id', VehicleExpense::query()->select('vehicle_item_id'))
            ->when($companyId !== 0, fn ($query) => $query->where('company_id', $companyId))
            ->orderBy('license_plate');
    }

    private function expenseData(Request $request, ?int $existingVehicleId = null): array
    {
        $data = $request->only(['vehicle_item_id', 'expense_type', 'supplier', 'supplier_tax_id', 'document_number', 'date', 'description', 'value', 'vat']);
        $data['fleet_company_id'] = null;
        if ($request->boolean('general_fleet')) {
            if (!$company = $this->expenseCompany()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['general_fleet'=>'Selecione a empresa no topo da página.']);
            }
            $data['fleet_company_id'] = $company;
            $data['vehicle_item_id'] = null;
        }
        $request->validate([
            'vehicle_item_id' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($existingVehicleId) {
                if (! $this->activeVehicleItems($existingVehicleId)->whereKey($value)->exists()) {
                    $fail('Selecione uma viatura disponível nesta empresa.');
                }
            }],
        ]);
        if ($request->has('vehicle_item_id')) {
            $data['vehicle_item_id'] = $request->filled('vehicle_item_id')
                ? (int) $request->input('vehicle_item_id')
                : null;
        }

        return $data;
    }
}
