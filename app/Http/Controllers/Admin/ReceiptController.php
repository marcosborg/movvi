<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\MediaUploadingTrait;
use App\Http\Requests\MassDestroyReceiptRequest;
use App\Http\Requests\StoreReceiptRequest;
use App\Http\Requests\UpdateReceiptRequest;
use App\Models\Driver;
use App\Models\Receipt;
use Gate;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use App\Models\DriversBalance;
use App\Models\Company;
use App\Models\TvdeWeek;
use App\Services\AdminDriverImpersonationService;
use App\Services\ReceiptValidationService;
use App\Services\PaidDriverWeek;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ReceiptController extends Controller
{
    use MediaUploadingTrait {
        storeMedia as protected storeReceiptMedia;
    }

    public function storeMedia(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimetypes:application/pdf,image/jpeg,image/png,image/heic,image/heif'],
        ]);

        return $this->storeReceiptMedia($request);
    }

    public function index(Request $request)
    {

        abort_if(Gate::denies('receipt_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {

            $query = Receipt::where('paid', url()->current() == url('/admin/receipts/paid') ? 1 : 0)
                ->with(['driver.company', 'tvde_week'])
                ->leftJoin('tvde_weeks', 'receipts.tvde_week_id', '=', 'tvde_weeks.id')
                ->select([
                    'receipts.*',
                    'tvde_weeks.start_date as tvde_week_start_date',
                ]);

            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'receipt_show';
                $editGate = 'receipt_edit';
                $deleteGate = 'receipt_delete';
                $crudRoutePart = 'receipts';

                return view(
                    'partials.datatablesActions',
                    compact(
                        'viewGate',
                        'editGate',
                        'deleteGate',
                        'crudRoutePart',
                        'row'
                    )
                );
            });

            $table->editColumn('id', function ($row) {
                return $row->id ? $row->id : '';
            });

            $table->addColumn('driver_name', function ($row) {
                return $row->driver ? $row->driver->name : '';
            });

            $table->editColumn('value', function ($row) {
                return $row->value ? $row->value : '';
            });
            $table->editColumn('balance', function ($row) {
                return $this->receiptBalanceValue($row) ?? '';
            });

            $table->editColumn('iva', function ($row) {
                $driver = Driver::find($row->driver->id)->load('contract_vat');
                $factor = $driver->contract_vat->iva / 100;
                $balance = (float) ($this->receiptBalanceValue($row) ?? 0);
                $value = number_format(($balance * $factor), 2, '.');
                return $driver ? $value : '';
            });

            $table->editColumn('rf', function ($row) {
                $driver = Driver::find($row->driver->id)->load('contract_vat');
                $factor = $driver->contract_vat->rf / 100;
                $balance = (float) ($this->receiptBalanceValue($row) ?? 0);
                $value = number_format(- ($balance * $factor), 2, '.');
                return $driver ? $value : '';
            });

            $table->editColumn('final', function ($row) {
                $driver = Driver::find($row->driver->id)->load('contract_vat');
                $balance = (float) ($this->receiptBalanceValue($row) ?? 0);
                $final = number_format($balance, 2, '.', '');
                return $driver ? $final : '';
            });

            $table->editColumn('file', function ($row) {
                return $row->file ? '<a href="' . route('admin.receipts.download', $row) . '">' . trans('global.downloadFile') . '</a>' : '';
            });
            $table->editColumn('receipt_value', function ($row) {
                $value = $row->verified_value !== null && $row->verified_value !== ''
                    ? (float) $row->verified_value
                    : $this->receiptBalanceValue($row);

                $value = $value !== null ? number_format((float) $value, 2, '.', '') : '';

                return '<input id="receipt_value-' . $row->id . '" type="number" step="0.01" value="' . e($value) . '" ' . ($row->verified ? 'disabled' : '') . '>';
            });
            $table->editColumn('verified', function ($row) {
                return '<input id="verified-' . $row->id . '" onclick="checkVerified(' . $row->id . ')" type="checkbox" ' . ($row->verified ? 'disabled' : '') . ' ' . ($row->verified ? 'checked' : null) . '>';
            });
            $table->editColumn('paid', function ($row) {
                return '<input id="check-' . $row->id . '" onclick="checkPay(' . $row->id . ')" type="checkbox" ' . ($row->paid ? 'disabled' : '') . ' ' . ($row->paid ? 'checked' : null) . '>';
            });

            $table->editColumn('amount_transferred', function ($row) {
                return '<input id="amount_transferred-' . $row->id . '" type="number" value="' . $row->amount_transferred . '" ' . ($row->verified ? 'disabled' : '') . '>';
            });

            $table->addColumn('invoice_vat', function ($row) {
                $base = $this->receiptBalanceValue($row);
                $rate = $row->verified ? null : $row->driver?->receipt_vat_rate;
                $vat = $row->invoice_vat ?? ($rate !== null && $base !== null
                    ? $row->driver->suggestedReceiptVat((float) $base)
                    : null);

                return '<input aria-label="IVA do recibo" id="invoice_vat-' . $row->id . '" type="number" min="0" step="0.01"'
                    . ' value="' . e($vat) . '" data-vat-rate="' . e($rate) . '" ' . ($row->verified ? 'disabled' : '') . '>';
            });

            $table->addColumn('tvde_week_start_date', function ($row) {
                return $row->tvde_week ? $row->tvde_week->start_date : '';
            });

            $table->rawColumns(['actions', 'placeholder', 'driver', 'file', 'receipt_value', 'amount_transferred', 'invoice_vat', 'paid', 'verified', 'tvde_week']);

            return $table->make(true);
        }

        $drivers = Driver::orderBy('name')->get();
        $companies = Company::all();
        $tvde_weeks = TvdeWeek::get();

        return view('admin.receipts.index', compact('drivers', 'companies', 'tvde_weeks'));
    }

    public function create()
    {
        abort_if(Gate::denies('receipt_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $drivers = Driver::orderBy('name')->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $tvde_weeks = TvdeWeek::pluck('start_date', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.receipts.create', compact('drivers', 'tvde_weeks'));
    }

    public function store(StoreReceiptRequest $request)
    {

        $data = $request->validated();

        // A colocação de um recibo nunca movimenta saldo. A validação explícita,
        // transacional e auditada é a única operação autorizada a fazê-lo.
        $data['verified'] = false;
        $data['paid'] = false;
        $data['verified_value'] = null;
        $data['amount_transferred'] = null;
        $data['verified_at'] = null;
        $data['verified_by'] = null;
        $data['balance_applied_at'] = null;
        $data['processed_as'] = 'driver_submission';

        $driverBalance = $this->driverBalanceFor((int) $data['driver_id'], (int) $data['tvde_week_id']);
        if ($driverBalance && (float) $driverBalance->new_balance > 0) {
            $receiptValue = round((float) ($data['value'] ?? $driverBalance->new_balance), 2);

            $data['balance'] = round((float) ($data['balance'] ?? $driverBalance->new_balance), 2);
            $data['value'] = $receiptValue;
        }

        if ($this->isAdminManualSubmission($request)) {
            $data['submitted_by_admin'] = true;
            $data['processed_as'] = 'driver_submission';
        }

        $receipt = Receipt::create($data);

        if ($request->input('file', false)) {
            $receipt->addMedia(storage_path('tmp/uploads/' . basename($request->input('file'))))->toMediaCollection('file');
        }

        if ($media = $request->input('ck-media', false)) {
            Media::whereIn('id', $media)->update(['model_id' => $receipt->id]);
        }

        return redirect()->back()->with('message', 'Recibo colocado com sucesso e a aguardar validação.');
    }

    public function edit(Receipt $receipt)
    {
        abort_if(Gate::denies('receipt_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $drivers = Driver::orderBy('name')->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $receipt->load('driver', 'tvde_week');
        $tvde_weeks = TvdeWeek::pluck('start_date', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.receipts.edit', compact('drivers', 'receipt', 'tvde_weeks'));
    }

    public function update(UpdateReceiptRequest $request, Receipt $receipt)
    {
        $data = $request->validated();
        DB::transaction(function () use (&$receipt, $data) {
            PaidDriverWeek::lockDrivers([$receipt->driver_id, $data['driver_id']]);
            $receipt = Receipt::lockForUpdate()->findOrFail($receipt->id);
            PaidDriverWeek::assertRecordOpen($receipt);
            PaidDriverWeek::assertOpen((int) $data['driver_id'], (int) $data['tvde_week_id']);
            $receipt->update(Arr::only($data, ['driver_id', 'tvde_week_id', 'value']));
        });

        if ($request->input('file', false)) {
            if (!$receipt->file || $request->input('file') !== $receipt->file->file_name) {
                if ($receipt->file) {
                    $receipt->file->delete();
                }
                $receipt->addMedia(storage_path('tmp/uploads/' . basename($request->input('file'))))->toMediaCollection('file');
            }
        } elseif ($receipt->file) {
            $receipt->file->delete();
        }

        return redirect()->route('admin.receipts.index');
    }

    public function show(Receipt $receipt)
    {
        abort_if(Gate::denies('receipt_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $receipt->load('driver');

        return view('admin.receipts.show', compact('receipt'));
    }

    public function destroy(Receipt $receipt)
    {
        abort_if(Gate::denies('receipt_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        DB::transaction(function () use ($receipt) {
            PaidDriverWeek::lockDrivers([$receipt->driver_id]);
            Receipt::lockForUpdate()->findOrFail($receipt->id)->delete();
        });

        return back();
    }

    public function massDestroy(MassDestroyReceiptRequest $request)
    {
        $receipts = Receipt::find(request('ids'));

        DB::transaction(function () use ($receipts) {
            PaidDriverWeek::lockDrivers($receipts->pluck('driver_id')->all());
            foreach (Receipt::whereKey($receipts->modelKeys())->lockForUpdate()->get() as $receipt) {
                $receipt->delete();
            }
        });

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function storeCKEditorImages(Request $request)
    {
        abort_if(Gate::denies('receipt_create') && Gate::denies('receipt_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $model = new Receipt();
        $model->id = $request->input('crud_id', 0);
        $model->exists = true;
        $media = $model->addMediaFromRequest('upload')->toMediaCollection('ck-media');

        return response()->json(['id' => $media->id, 'url' => $media->getUrl()], Response::HTTP_CREATED);
    }

    public function checkPay(Request $request, Receipt $receipt)
    {
        $this->authorizeManagement($request, $receipt);
        DB::transaction(function () use ($receipt) {
            PaidDriverWeek::lockDrivers([$receipt->driver_id]);
            $current = Receipt::lockForUpdate()->findOrFail($receipt->id);
            abort_unless($current->verified, 422, 'Falta validar o recibo.');
            $current->paid = true;
            $current->save();
        });

        return response()->json(['message' => 'Recibo marcado como pago.']);
    }

    public function checkVerified(Request $request, Receipt $receipt, ReceiptValidationService $service)
    {
        $this->authorizeManagement($request, $receipt);
        $validated = $request->validate([
            'receipt_value' => ['required', 'numeric', 'min:0'],
            'amount_transferred' => ['required', 'numeric', 'min:0'],
            'invoice_vat' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ]);

        $service->validate(
            $receipt,
            (float) $validated['receipt_value'],
            (float) $validated['amount_transferred'],
            $request->user(),
            isset($validated['invoice_vat']) ? (float) $validated['invoice_vat'] : null
        );

        return response()->json(['message' => 'Recibo validado com sucesso.']);
    }

    public function download(Request $request, Receipt $receipt)
    {
        $this->authorizeView($request, $receipt);
        abort_unless($receipt->file && is_file($receipt->file->getPath()), 404);

        return response()->download($receipt->file->getPath(), $receipt->file->file_name, [
            'Content-Type' => $receipt->file->mime_type ?: 'application/octet-stream',
        ]);
    }

    protected function authorizeManagement(Request $request, Receipt $receipt): void
    {
        $user = $request->user();
        $sameCompany = (int) optional($receipt->driver)->company_id === (int) optional($user->company)->id;
        $companyManager = $user->hasRole('Empresas Associadas') || $user->hasRole('Gestor');

        abort_unless(Gate::allows('receipt_edit') || ($sameCompany && $companyManager), 403);
    }

    protected function authorizeView(Request $request, Receipt $receipt): void
    {
        $user = $request->user();
        $ownReceipt = (int) optional($receipt->driver)->user_id === (int) $user->id;
        $sameCompany = (int) optional($receipt->driver)->company_id === (int) optional($user->company)->id;

        abort_unless(Gate::allows('receipt_show') || $ownReceipt || ($sameCompany && ($user->hasRole('Empresas Associadas') || $user->hasRole('Gestor'))), 403);
    }

    protected function applyReceiptToBalance(Receipt $receipt, float $receiptValue): void
    {
        $drivers_balance = $this->driverBalanceFor((int) $receipt->driver_id, $receipt->tvde_week_id ? (int) $receipt->tvde_week_id : null);
        if (!$drivers_balance) {
            return;
        }

        $drivers_balance->new_balance = round((float) ($drivers_balance->new_balance ?? 0) - $receiptValue, 2);
        $drivers_balance->save();

        if ($receipt->tvde_week_id) {
            $this->propagateReceiptBalanceDelta((int) $receipt->driver_id, (int) $receipt->tvde_week_id, $receiptValue);
        }
    }

    protected function driverBalanceFor(int $driverId, ?int $tvdeWeekId): ?DriversBalance
    {
        $query = DriversBalance::where('driver_id', $driverId);

        if ($tvdeWeekId) {
            $query->where('tvde_week_id', $tvdeWeekId);
        }

        return $query->orderBy('id', 'desc')->first();
    }

    protected function propagateReceiptBalanceDelta(int $driverId, int $tvdeWeekId, float $receiptValue): void
    {
        $week = TvdeWeek::find($tvdeWeekId);
        if (!$week) {
            return;
        }

        DriversBalance::query()
            ->select('drivers_balances.*')
            ->join('tvde_weeks', 'drivers_balances.tvde_week_id', '=', 'tvde_weeks.id')
            ->where('drivers_balances.driver_id', $driverId)
            ->where('tvde_weeks.start_date', '>', $week->start_date)
            ->orderBy('tvde_weeks.start_date')
            ->orderBy('drivers_balances.id')
            ->get()
            ->each(function (DriversBalance $balance) use ($receiptValue) {
                $balance->last_balance = round((float) ($balance->last_balance ?? 0) - $receiptValue, 2);
                $balance->new_balance = round((float) ($balance->new_balance ?? 0) - $receiptValue, 2);
                $balance->save();
            });
    }

    protected function isAdminManualSubmission(Request $request): bool
    {
        $user = $request->user();
        if ($user && ($user->is_admin || $user->hasRole('Admin') || $user->hasRole('Administrador'))) {
            return true;
        }

        $impersonationService = app(AdminDriverImpersonationService::class);

        return $request->boolean('force_driver_receipt_submission')
            && $impersonationService->isImpersonating()
            && $impersonationService->resolveOriginalAdmin($user) !== null;
    }

    protected function receiptBalanceValue(Receipt $receipt): ?float
    {
        if ($receipt->balance !== null && $receipt->balance !== '') {
            return (float) $receipt->balance;
        }

        if (!$receipt->driver_id || !$receipt->tvde_week_id) {
            return null;
        }

        $driversBalance = DriversBalance::where([
            'driver_id' => $receipt->driver_id,
            'tvde_week_id' => $receipt->tvde_week_id,
        ])->first();

        if (!$driversBalance || $driversBalance->new_balance === null) {
            return null;
        }

        return (float) $driversBalance->new_balance;
    }
}
