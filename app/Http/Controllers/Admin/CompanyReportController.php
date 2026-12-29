<?php

namespace App\Http\Controllers\Admin;

use App\Exports\CompanyReportExport;
use App\Http\Controllers\Controller;
use Gate;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Controllers\Traits\Reports;
use Illuminate\Http\Request;
use App\Models\CurrentAccount;
use App\Models\DriversBalance;
use App\Models\Driver;
use App\Models\Reimbursement;
use App\Models\Company;
use App\Models\TvdeWeek;
use App\Models\WeeklyVehicleMileage;
use App\Models\TvdeActivity;
use App\Models\CombustionTransaction;
use App\Models\ElectricTransaction;
use App\Models\CarTrack;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\WeeklyImportReconciliationService;
use App\Services\DriverReceiptComplianceReportService;
use App\Exports\DriverReceiptComplianceExport;
use App\Services\PaidDriverWeek;
use Illuminate\Support\Facades\DB;

class CompanyReportController extends Controller
{

    use Reports;
    public function index()
    {
        abort_if(Gate::denies('company_report_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $filter = $this->filter();
        $company_id = $filter['company_id'];
        $tvde_week_id = $filter['tvde_week_id'];
        $tvde_years = $filter['tvde_years'];
        $tvde_year_id = $filter['tvde_year_id'];
        $tvde_months = $filter['tvde_months'];
        $tvde_month_id = $filter['tvde_month_id'];
        $tvde_weeks = $filter['tvde_weeks'];

        $results = $this->getWeekReport($company_id, $tvde_week_id);
        $mileageCount = WeeklyVehicleMileage::where('tvde_week_id', $tvde_week_id)->count();
        $importState = [
            'uber' => TvdeActivity::where('tvde_week_id', $tvde_week_id)
                ->where('company_id', $company_id)
                ->where('tvde_operator_id', 1)
                ->exists(),
            'bolt' => TvdeActivity::where('tvde_week_id', $tvde_week_id)
                ->where('company_id', $company_id)
                ->where('tvde_operator_id', 2)
                ->exists(),
            'fuel' => CombustionTransaction::where('tvde_week_id', $tvde_week_id)->exists(),
            'electric' => ElectricTransaction::where('tvde_week_id', $tvde_week_id)->exists(),
            'via_verde' => CarTrack::where('tvde_week_id', $tvde_week_id)->exists(),
            'mileage' => $mileageCount > 0,
        ];
        $importReconciliation = app(WeeklyImportReconciliationService::class)->forWeek((int) $tvde_week_id, (int) $company_id);

        $sortBy = request()->query('sort_by', 'name');
        $sortDirection = request()->query('sort_direction', 'asc');
        $drivers = $this->sortCompanyReportDrivers($this->weeklyStatementDrivers($results['drivers']), $sortBy, $sortDirection);

        return view('admin.companyReports.index')->with([
            'company_id' => $company_id,
            'tvde_years' => $tvde_years,
            'tvde_year_id' => $tvde_year_id,
            'tvde_months' => $tvde_months,
            'tvde_month_id' => $tvde_month_id,
            'tvde_weeks' => $tvde_weeks,
            'tvde_week_id' => $tvde_week_id,
            'drivers' => $drivers,
            'totals' => $results['totals'],
            'mileageCount' => $mileageCount,
            'importState' => $importState,
            'importReconciliation' => $importReconciliation,
            'sortBy' => $sortBy,
            'sortDirection' => $sortDirection,
        ]);
    }

    protected function sortCompanyReportDrivers($drivers, string $sortBy, string $sortDirection = 'asc')
    {
        $collection = collect($drivers);
        $descending = $sortDirection === 'desc';

        $sorted = match ($sortBy) {
            'total' => $descending
                ? $collection->sortByDesc(fn ($driver) => (float) ($driver->total ?? 0))
                : $collection->sortBy(fn ($driver) => (float) ($driver->total ?? 0)),
            'weekly_km' => $descending
                ? $collection->sortByDesc(fn ($driver) => (float) ($driver->weekly_km ?? 0))
                : $collection->sortBy(fn ($driver) => (float) ($driver->weekly_km ?? 0)),
            'earnings_per_km' => $descending
                ? $collection->sortByDesc(fn ($driver) => (float) ($driver->earnings_per_km ?? 0))
                : $collection->sortBy(fn ($driver) => (float) ($driver->earnings_per_km ?? 0)),
            'percent_value' => $descending
                ? $collection->sortByDesc(fn ($driver) => (float) data_get($driver, 'earnings.percent_value', 0))
                : $collection->sortBy(fn ($driver) => (float) data_get($driver, 'earnings.percent_value', 0)),
            'car_hire' => $descending
                ? $collection->sortByDesc(fn ($driver) => (float) data_get($driver, 'earnings.car_hire', 0))
                : $collection->sortBy(fn ($driver) => (float) data_get($driver, 'earnings.car_hire', 0)),
            default => $descending
                ? $collection->sortByDesc(fn ($driver) => mb_strtolower((string) ($driver->name ?? '')))
                : $collection->sortBy(fn ($driver) => mb_strtolower((string) ($driver->name ?? ''))),
        };

        return $sorted->values();
    }

    protected function weeklyStatementDrivers($drivers)
    {
        return collect($drivers)->filter(
            static fn (Driver $driver) => !$driver->trashed() && (int) $driver->state_id === 1
        );
    }

    public function pdf(Request $request, $download = null)
    {
        abort_if(Gate::denies('company_report_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $data = $this->buildReportExportData($request);
        $pdf = Pdf::loadView('admin.companyReports.pdf', $data)->setOption([
            'isRemoteEnabled' => true,
        ]);

        $filename = $this->reportFilename($data['company'], $data['tvde_week'], 'pdf');

        if ($download) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function excel(Request $request)
    {
        abort_if(Gate::denies('company_report_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $data = $this->buildReportExportData($request);

        return Excel::download(
            new CompanyReportExport($data),
            $this->reportFilename($data['company'], $data['tvde_week'], 'xls')
        );
    }

    protected function buildReportExportData(Request $request): array
    {
        $filter = $this->filter();
        $company_id = $filter['company_id'];
        $tvde_week_id = $filter['tvde_week_id'];
        $tvde_week = TvdeWeek::find($tvde_week_id);

        $results = $this->getWeekReport($company_id, $tvde_week_id);

        $company = Company::find($company_id);
        $main_company = Company::where('main', true)->first();

        $sortBy = $request->query('sort_by', 'name');
        $sortDirection = $request->query('sort_direction', 'asc');
        $drivers = $this->sortCompanyReportDrivers($this->weeklyStatementDrivers($results['drivers']), $sortBy, $sortDirection);

        return [
            'company' => $company,
            'main_company' => $main_company,
            'tvde_week' => $tvde_week,
            'drivers' => $drivers,
            'totals' => $results['totals'],
        ];
    }

    protected function reportFilename(?Company $company, ?TvdeWeek $tvde_week, string $extension): string
    {
        $weekNumber = $tvde_week
            ? ($tvde_week->display_number ?? $tvde_week->number ?? Carbon::parse($tvde_week->start_date)->isoWeek())
            : 'semana';

        return strtolower(str_replace(' ', '_', preg_replace('/[^A-Za-z0-9\-]/', '', ($company->name ?? 'empresa') . '-' . ($tvde_week->start_date ?? 'semana') . '-week-' . $weekNumber))) . '.' . $extension;
    }

    public function uploadMileage(Request $request)
    {
        abort_if(Gate::denies('company_report_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $validated = $request->validate([
            'tvde_week_id' => ['required', 'integer', 'exists:tvde_weeks,id'],
            'mileage_file' => ['required', 'file', 'mimes:csv,txt,xlsx'],
        ]);

        $uploadedFile = $request->file('mileage_file');
        $extension = strtolower($uploadedFile->getClientOriginalExtension() ?: $uploadedFile->extension() ?: '');
        $rows = $this->readMileageFileRows($uploadedFile->getRealPath(), $extension);
        $parsed = $this->parseMileageRows($rows, (int) $validated['tvde_week_id']);

        if (empty($parsed['rows'])) {
            return redirect()->back()
                ->withErrors(['mileage_file' => 'O ficheiro de quil?metros n?o tem linhas v?lidas para importar.'])
                ->withInput();
        }

        foreach ($parsed['rows'] as $row) {
            WeeklyVehicleMileage::updateOrCreate(
                [
                    'tvde_week_id' => $row['tvde_week_id'],
                    'license_plate' => $row['license_plate'],
                ],
                $row
            );
        }

        return redirect()->back()
            ->with('message', sprintf('Importados %d registos de quilómetros com sucesso.', count($parsed['rows'])));
    }

    public function deleteMileage(Request $request)
    {
        abort_if(Gate::denies('company_report_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $validated = $request->validate([
            'tvde_week_id' => ['required', 'integer', 'exists:tvde_weeks,id'],
        ]);

        WeeklyVehicleMileage::where('tvde_week_id', $validated['tvde_week_id'])->delete();

        return redirect()->back()
            ->with('message', 'Quil?metros da semana eliminados com sucesso.');
    }

    public function validateData(Request $request)
    {
        $request->validate([
            'data' => ['required', 'array', 'min:1'],
            'expected_count' => ['required', 'integer', 'min:1'],
            'data.*.driver' => ['required', 'array'],
            'data.*.driver.id' => ['required', 'integer', 'exists:drivers,id'],
            'data.*.tvde_week_id' => ['required', 'integer', 'exists:tvde_weeks,id'],
        ]);
        abort_unless(count($request->input('data')) === (int) $request->input('expected_count'), 422, 'O pedido não contém todos os condutores selecionados. Nenhum registo foi validado.');

        DB::transaction(function () use ($request) {
            PaidDriverWeek::lockDrivers(array_column(array_column($request->input('data'), 'driver'), 'id'));
            foreach ($request->input('data') as $data) {
                $driverData = $data['driver'] ?? [];
                $weekId = (int) ($data['tvde_week_id'] ?? $driverData['tvde_week_id'] ?? session()->get('tvde_week_id') ?? 0);
                $driverId = (int) ($driverData['id'] ?? $data['driver_id'] ?? 0);

                if (!$weekId || !$driverId) {
                    continue;
                }

                PaidDriverWeek::assertOpen($driverId, $weekId);

                // 🔹 Função inline para normalizar valores vindos do front
                $normalize = function ($value): float {
                    if (is_numeric($value)) {
                        return (float) $value; // já é número limpo
                    }
                    $v = str_replace(' ', '', (string) $value);   // remove espaços normais
                    $v = str_replace("\xc2\xa0", '', $v);         // remove NBSP (utf-8)
                    $v = str_replace('.', '', $v);                // tira separador de milhar
                    $v = str_replace(',', '.', $v);               // vírgula → ponto decimal
                    return (float) $v;
                };

                // 🔹 Normaliza o total do motorista
                $total = $normalize($this->driverTotalFromPayload($driverData));

                // 🔹 Registo da conta corrente
                $current_account = CurrentAccount::firstOrNew([
                    'tvde_week_id' => $weekId,
                    'driver_id'    => $driverId,
                ]);
                $current_account->data = json_encode($this->buildCurrentAccountPayload($driverData));
                $current_account->save();

                // 🔹 Último saldo
                $tvde_week = TvdeWeek::find($weekId);
                $last_balance = $this->previousDriverBalanceBeforeWeek($driverId, $tvde_week);

                $last_balance = $last_balance ? (float) $last_balance->new_balance : 0.0;
                $new_balance = $last_balance + $total;

                // 🔹 Novo saldo
                $driver_balance = DriversBalance::withTrashed()->firstOrNew([
                    'driver_id'    => $driverId,
                    'tvde_week_id' => $weekId,
                ]);
                if ($driver_balance->trashed()) {
                    $driver_balance->restore();
                }
                $driver_balance->value = $total;
                $driver_balance->last_balance = $last_balance;
                $driver_balance->new_balance = $new_balance;
                $driver_balance->save();

                /*
            $email = $data['driver']['email'];

            Notification::route('mail', $email)
                ->notify(new ActivityLaunchesSend());
            */
            }
        });

        return response()->json(['validated_count' => count($request->input('data'))]);
    }

    public function refreshStatement(Request $request)
    {
        Gate::authorize('company_report_access');
        abort_unless($request->user()->hasRole('Admin'), 403);
        $data = $request->validate([
            'driver_id'=>'required|integer|min:1', 'week_id'=>'required|integer|min:1',
            'before'=>'required|numeric', 'after'=>'required|numeric',
        ]);
        $company = (int) session('company_id');
        $weekId = (int) $data['week_id'];
        $driverId = (int) $data['driver_id'];
        abort_unless($company && $weekId === (int) session('tvde_week_id'), 409);
        DB::transaction(function () use ($company, $weekId, $driverId, $data) {
            PaidDriverWeek::assertOpen($driverId, $weekId);
            Driver::where('company_id', $company)->findOrFail($driverId);
            $week = TvdeWeek::findOrFail($weekId);
            $scope = ['driver_id'=>$driverId, 'tvde_week_id'=>$weekId];
            $account = CurrentAccount::where($scope)->lockForUpdate()->sole();
            $balance = DriversBalance::where($scope)->lockForUpdate()->sole();
            $old = json_decode($account->data, true, 512, JSON_THROW_ON_ERROR);
            $guard = function ($condition) {
                if (!$condition) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'balance'=>'Revalidação bloqueada. Confira recibos, saldos posteriores, alterações manuais e valores atuais.',
                    ]);
                }
            };
            $guard(!$balance->manual_status && !\App\Models\Receipt::where($scope)->exists());
            $guard(!DriversBalance::where('driver_id', $driverId)->whereHas('tvde_week',
                fn ($q) => $q->where('start_date', '>', $week->getRawOriginal('start_date')))->exists());
            $previous = $this->previousDriverBalanceBeforeWeek($driverId, $week)?->new_balance ?? 0;
            $driver = $this->getWeekReport($company, $weekId)['drivers']->firstWhere('id', $driverId);
            $guard($driver && is_numeric($old['total'] ?? $old['driver_total'] ?? null));
            $new = $this->buildCurrentAccountPayload(['earnings'=>$driver->earnings, 'total'=>$driver->total]);
            $target = round($new['total'], 2);
            $guard(round($balance->last_balance, 2) === round($previous, 2)
                && round($balance->value, 2) === round($old['total'] ?? $old['driver_total'], 2)
                && round($balance->new_balance, 2) === round($balance->last_balance + $balance->value, 2)
                && round($balance->value, 2) === round($data['before'], 2)
                && $target === round($data['after'], 2) && $target !== round($balance->value, 2));
            $new['revalidations'] = $old['revalidations'] ?? [];
            $new['revalidations'][] = ['user_id'=>auth()->id(), 'at'=>now()->toIso8601String(),
                'from'=>$balance->value, 'to'=>$target, 'previous_bolt'=>data_get($old, 'bolt.bolt_net')];
            $account->data = json_encode($new, JSON_THROW_ON_ERROR);
            $account->saveOrFail();
            $balance->value = $target;
            $balance->new_balance = round($balance->last_balance + $target, 2);
            $balance->saveOrFail();
        });

        return back()->with('message', 'Extrato e saldo atualizados.');
    }

    public function revalidateData(Request $request)
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'tvde_week_id' => ['required', 'integer', 'exists:tvde_weeks,id'],
            'data.driver' => ['required', 'array'],
        ]);
        $driverId = (int) $validated['driver_id'];
        $weekId = (int) $validated['tvde_week_id'];
        $driverData = $validated['data']['driver'];

        DB::transaction(function () use ($driverId, $weekId, $driverData) {
            PaidDriverWeek::assertOpen($driverId, $weekId);

            $scope = ['driver_id' => $driverId, 'tvde_week_id' => $weekId];
            $account = CurrentAccount::where($scope)->lockForUpdate()->firstOrFail();
            $account->data = json_encode($this->buildCurrentAccountPayload($driverData));
            $account->save();

            $week = TvdeWeek::findOrFail($weekId);
            $previous = (float) ($this->previousDriverBalanceBeforeWeek($driverId, $week)?->new_balance ?? 0);
            $total = $this->driverTotalFromPayload($driverData);
            $balance = DriversBalance::withTrashed()->where($scope)->lockForUpdate()->first()
                ?? new DriversBalance($scope);
            if ($balance->trashed()) {
                $balance->restore();
            }
            $balance->fill(['last_balance' => $previous, 'new_balance' => $previous + $total, 'value' => $total])->save();
        });
    }

    protected function buildCurrentAccountPayload(array $driverData): array
    {
        $earnings = $driverData['earnings'] ?? [];
        $earnings = $earnings instanceof \Illuminate\Support\Collection ? $earnings->toArray() : (array) $earnings;

        $earnings['weekly_km'] = isset($driverData['weekly_km']) ? (float) $driverData['weekly_km'] : (float) ($earnings['weekly_km'] ?? 0);
        $earnings['earnings_per_km'] = isset($driverData['earnings_per_km']) ? (float) $driverData['earnings_per_km'] : (float) ($earnings['earnings_per_km'] ?? 0);
        $earnings['total'] = $this->driverTotalFromPayload($driverData);
        $earnings['driver_total'] = $earnings['total'];

        return $earnings;
    }

    protected function driverTotalFromPayload(array $driverData): float
    {
        return (float) (
            $driverData['total']
            ?? $driverData['final_total']
            ?? data_get($driverData, 'earnings.total')
            ?? data_get($driverData, 'earnings.driver_total')
            ?? 0
        );
    }

    public function deleteData($tvde_week_id, $driver_id)
    {

        DB::transaction(function () use ($tvde_week_id, $driver_id) {
            PaidDriverWeek::assertOpen((int) $driver_id, (int) $tvde_week_id);
            $scope = ['tvde_week_id' => $tvde_week_id, 'driver_id' => $driver_id];
            CurrentAccount::where($scope)->lockForUpdate()->first()?->delete();
            DriversBalance::where($scope)->lockForUpdate()->first()?->delete();
        });

        return redirect()->route('admin.company-reports.index')->with('message', 'Data deleted successfully.');
    }

    public function driverReportAllWeeks($driver_id = NULL, $state_id = 1)
    {
        $companyId = session()->get('company_id') ?: \App\Models\Company::where('main', true)->value('id');
        $drivers = Driver::where('company_id', $companyId)
            ->where('state_id', $state_id)
            ->orderBy('name')
            ->get();

        $driver_id = $driver_id ?? $drivers->first()?->id;

        $weeks = \App\Models\TvdeWeek::orderBy('start_date', 'desc')->get();

        $results = [];

        foreach ($weeks as $week) {
            if (!$driver_id) {
                break;
            }

            $account = \App\Models\CurrentAccount::where([
                'tvde_week_id' => $week->id,
                'driver_id' => $driver_id
            ])->first();

            $balance = \App\Models\DriversBalance::where([
                'tvde_week_id' => $week->id,
                'driver_id' => $driver_id
            ])->first();

            $receipt = \App\Models\Receipt::where([
                'driver_id'    => $driver_id,
                'tvde_week_id' => $week->id,
            ])->latest()->first();

            // ➜ Devoluções validadas (motorista → empresa) nesta semana
            $reimbursed = Reimbursement::where([
                'driver_id'    => $driver_id,
                'tvde_week_id' => $week->id,
                'verified'     => 1,                 // só as validadas
            ])->sum('value');

            $data = $account ? json_decode($account->data) : null;

            $amount_transferred = ($receipt->amount_transferred ?? 0) - $reimbursed;

            $results[] = [
                'week' => $week,
                'uber_gross' => $data->uber->uber_gross ?? 0,
                'bolt_gross' => $data->bolt->bolt_gross ?? 0,
                'uber_net' => $data->uber->uber_net ?? 0,
                'bolt_net' => $data->bolt->bolt_net ?? 0,
                'total_gross' => $data->total_gross ?? 0,
                'total_net' => $data->total_net ?? 0,
                'adjustments' => $data->adjustments ?? 0,
                'total' => $data->total ?? 0,
                'vat_value' => $data->vat_value ?? 0,
                'car_track' => $data->car_track ?? 0,
                'car_hire' => $data->car_hire ?? 0,
                'fuel_transactions' => $data->fuel_transactions ?? 0,
                'pays_fuel' => (bool) Driver::find($driver_id)?->pays_fuel,
                'driver_balance' => $balance->new_balance ?? 0,
                'amount_transferred'   => $amount_transferred,
            ];
        }

        return view('admin.companyReports.driverReportAllWeeks')->with([
            'drivers' => $drivers,
            'driver_id' => $driver_id,
            'results' => $results,
            'state_id' => $state_id
        ]);
    }

    public function driverReceiptCompliance(Request $request, DriverReceiptComplianceReportService $service)
    {
        abort_if(Gate::denies('company_report_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $companyId = (int) (session()->get('company_id') ?: Company::where('main', true)->value('id'));
        $weekId = $request->filled('tvde_week_id') ? (int) $request->input('tvde_week_id') : null;
        $month = $request->filled('month') ? (string) $request->input('month') : null;
        if ($month && ! preg_match('/^\d{4}-\d{2}$/', $month)) {
            abort(422, 'Selecione um mês válido.');
        }

        return view('admin.companyReports.driverReceiptCompliance', [
            'report' => $service->build($companyId, $weekId, $month),
            'weeks' => TvdeWeek::orderByDesc('start_date')->get(),
        ]);
    }

    public function driverReceiptCompliancePdf(Request $request, DriverReceiptComplianceReportService $service)
    {
        $data = $this->driverReceiptComplianceData($request, $service);

        return Pdf::loadView('admin.companyReports.driverReceiptCompliancePdf', $data)
            ->setPaper('a4', 'landscape')
            ->stream('recibos-motoristas.pdf');
    }

    public function driverReceiptComplianceExcel(Request $request, DriverReceiptComplianceReportService $service)
    {
        return Excel::download(new DriverReceiptComplianceExport(
            $this->driverReceiptComplianceData($request, $service)
        ), 'recibos-motoristas.xlsx');
    }

    private function driverReceiptComplianceData(Request $request, DriverReceiptComplianceReportService $service): array
    {
        abort_if(Gate::denies('company_report_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $companyId = (int) (session()->get('company_id') ?: Company::where('main', true)->value('id'));
        $month = $request->filled('month') ? (string) $request->input('month') : null;
        abort_if($month && ! preg_match('/^\d{4}-\d{2}$/', $month), 422, 'Selecione um mês válido.');

        return ['report' => $service->build(
            $companyId,
            $request->filled('tvde_week_id') ? (int) $request->input('tvde_week_id') : null,
            $month
        )];
    }

    protected function readMileageFileRows(string $path, ?string $extension = null): array
    {
        $extension = strtolower($extension ?: pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['csv', 'txt'], true)) {
            return $this->readCsvRows($path);
        }

        if ($extension === 'xlsx') {
            return $this->readXlsxRows($path);
        }

        throw new \RuntimeException('Formato de ficheiro de quilómetros nao suportado.');
    }

    protected function parseMileageRows(array $rows, int $weekId): array
    {
        $headerRowIndex = null;

        foreach ($rows as $index => $row) {
            $firstCell = $this->normalizeMileageLabel($row[0] ?? '');
            $lastCell = $this->normalizeMileageLabel($row[7] ?? '');

            if (Str::startsWith($firstCell, 'matr') && Str::startsWith($lastCell, 'dist')) {
                $headerRowIndex = $index;
                break;
            }
        }

        if ($headerRowIndex === null) {
            return ['rows' => [], 'period' => []];
        }

        $period = $this->extractMileagePeriod($rows);
        $parsedRows = [];

        for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $plate = trim((string) ($row[0] ?? ''));

            if ($plate === '') {
                continue;
            }

            if (str_starts_with($this->normalizeMileageLabel($plate), 'total')) {
                break;
            }

            $distanceKm = $this->normalizeImportedNumber($row[7] ?? null);
            if ($distanceKm === null) {
                continue;
            }

            $parsedRows[] = [
                'tvde_week_id' => $weekId,
                'license_plate' => $plate,
                'description' => trim((string) ($row[1] ?? '')) ?: null,
                'odometer_start' => $this->normalizeImportedNumber($row[3] ?? null),
                'odometer_end' => $this->normalizeImportedNumber($row[6] ?? null),
                'distance_km' => $distanceKm,
                'source_period_start' => $period['start'] ?? null,
                'source_period_end' => $period['end'] ?? null,
            ];
        }

        return [
            'rows' => $parsedRows,
            'period' => $period,
        ];
    }

    protected function extractMileagePeriod(array $rows): array
    {
        foreach ($rows as $row) {
            $value = trim((string) ($row[0] ?? ''));
            $normalizedValue = $this->normalizeMileageLabel($value);

            if (!str_contains($normalizedValue, 'data in') || !str_contains($normalizedValue, 'data fim')) {
                continue;
            }

            if (!preg_match('/Data\s+in.*?:\s*([0-9:\-\s\+]+)\s*-\s*Data\s+fim:\s*([0-9:\-\s\+]+)/iu', $value, $matches)) {
                continue;
            }

            return [
                'start' => $this->normalizeMileagePeriodDate($matches[1] ?? null),
                'end' => $this->normalizeMileagePeriodDate($matches[2] ?? null),
            ];
        }

        return [];
    }

    protected function normalizeMileagePeriodDate(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        foreach ([
            'Y-m-d H:i:sO',
            'Y-m-d H:i:s',
        ] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function readCsvRows(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new \RuntimeException('Nao foi possivel abrir o ficheiro CSV.');
        }

        $delimiter = $this->detectCsvDelimiter($handle);
        rewind($handle);

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    protected function readXlsxRows(string $path): array
    {
        if (class_exists(\ZipArchive::class)) {
            return $this->readXlsxRowsFromZip($path);
        }

        if (DIRECTORY_SEPARATOR !== '\\') {
            throw new \RuntimeException('O servidor nao suporta leitura de ficheiros Excel (.xlsx). Ative a extensao ZIP do PHP ou importe em CSV.');
        }

        $csvPath = tempnam(sys_get_temp_dir(), 'weekly_mileage_');
        if ($csvPath === false) {
            throw new \RuntimeException('Nao foi possivel preparar o ficheiro temporario para importacao.');
        }

        $csvWithExtension = $csvPath . '.csv';
        if (file_exists($csvWithExtension)) {
            unlink($csvWithExtension);
        }

        rename($csvPath, $csvWithExtension);

        try {
            $this->convertExcelToCsv($path, $csvWithExtension);

            return $this->readCsvRows($csvWithExtension);
        } finally {
            if (file_exists($csvWithExtension)) {
                unlink($csvWithExtension);
            }
        }
    }

    protected function readXlsxRowsFromZip(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Nao foi possivel abrir o ficheiro Excel.');
        }

        try {
            $sharedStrings = $this->extractXlsxSharedStrings($zip);
            $styleMap = $this->extractXlsxStyleMap($zip);
            $worksheetPath = $this->resolveFirstWorksheetPath($zip);
            $worksheetXml = $zip->getFromName($worksheetPath);

            if ($worksheetXml === false) {
                throw new \RuntimeException('Nao foi possivel ler a primeira folha do ficheiro Excel.');
            }

            $worksheet = simplexml_load_string($worksheetXml);
            if ($worksheet === false || !isset($worksheet->sheetData)) {
                throw new \RuntimeException('O ficheiro Excel tem uma estrutura invalida.');
            }

            $rows = [];

            foreach ($worksheet->sheetData->row as $rowNode) {
                $row = [];

                foreach ($rowNode->c as $cell) {
                    $reference = (string) ($cell['r'] ?? '');
                    $columnIndex = $this->xlsxColumnReferenceToIndex($reference);

                    if ($columnIndex < 0) {
                        continue;
                    }

                    while (count($row) < $columnIndex) {
                        $row[] = '';
                    }

                    $row[$columnIndex] = $this->extractXlsxCellValue($cell, $sharedStrings, $styleMap);
                }

                $rows[] = $row;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    protected function convertExcelToCsv(string $sourcePath, string $targetPath): void
    {
        $sourcePath = str_replace("'", "''", $sourcePath);
        $targetPath = str_replace("'", "''", $targetPath);

        $command = sprintf(
            "powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -Command \"\$excel = New-Object -ComObject Excel.Application; \$excel.Visible = \$false; \$excel.DisplayAlerts = \$false; \$workbook = \$excel.Workbooks.Open('%s'); \$worksheet = \$workbook.Worksheets.Item(1); \$worksheet.SaveAs('%s', 6); \$workbook.Close(\$false); \$excel.Quit(); [System.Runtime.Interopservices.Marshal]::ReleaseComObject(\$worksheet) | Out-Null; [System.Runtime.Interopservices.Marshal]::ReleaseComObject(\$workbook) | Out-Null; [System.Runtime.Interopservices.Marshal]::ReleaseComObject(\$excel) | Out-Null;\"",
            $sourcePath,
            $targetPath
        );

        exec($command, $output, $exitCode);

        if ($exitCode !== 0 || !file_exists($targetPath)) {
            throw new \RuntimeException('Nao foi possivel converter o ficheiro XLSX de quilómetros para CSV.');
        }
    }

    protected function normalizeMileageLabel($value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $value = mb_strtolower($value, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value);
        $value = preg_replace('/[^a-z0-9]+/i', ' ', $value);

        return trim($value);
    }
    protected function extractXlsxSharedStrings(\ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $document = simplexml_load_string($xml);
        if ($document === false) {
            return [];
        }

        $strings = [];
        foreach ($document->si as $item) {
            if (isset($item->t)) {
                $strings[] = (string) $item->t;
                continue;
            }

            $value = '';
            foreach ($item->r as $run) {
                $value .= (string) $run->t;
            }
            $strings[] = $value;
        }

        return $strings;
    }

    protected function extractXlsxStyleMap(\ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/styles.xml');
        if ($xml === false) {
            return [];
        }

        $document = simplexml_load_string($xml);
        if ($document === false) {
            return [];
        }

        $customFormats = [];
        if (isset($document->numFmts->numFmt)) {
            foreach ($document->numFmts->numFmt as $numFmt) {
                $customFormats[(int) $numFmt['numFmtId']] = (string) $numFmt['formatCode'];
            }
        }

        $styleMap = [];
        if (!isset($document->cellXfs->xf)) {
            return $styleMap;
        }

        foreach ($document->cellXfs->xf as $index => $xf) {
            $numFmtId = (int) ($xf['numFmtId'] ?? 0);
            $formatCode = $customFormats[$numFmtId] ?? null;

            $styleMap[(int) $index] = $this->isExcelDateFormat($numFmtId, $formatCode);
        }

        return $styleMap;
    }

    protected function resolveFirstWorksheetPath(\ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        if ($workbookXml === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $workbook = simplexml_load_string($workbookXml);
        if ($workbook === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $namespaces = $workbook->getNamespaces(true);
        $relationshipsNamespace = $namespaces['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $sheets = $workbook->sheets->sheet ?? null;

        if ($sheets === null || !isset($sheets[0])) {
            return 'xl/worksheets/sheet1.xml';
        }

        $relationshipId = (string) $sheets[0]->attributes($relationshipsNamespace)->id;
        if ($relationshipId === '') {
            return 'xl/worksheets/sheet1.xml';
        }

        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsXml === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $rels = simplexml_load_string($relsXml);
        if ($rels === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        foreach ($rels->Relationship as $relationship) {
            if ((string) ($relationship['Id'] ?? '') !== $relationshipId) {
                continue;
            }

            $target = (string) ($relationship['Target'] ?? '');
            if ($target === '') {
                break;
            }

            if (str_starts_with($target, '/')) {
                return ltrim($target, '/');
            }

            return 'xl/' . ltrim($target, '/');
        }

        return 'xl/worksheets/sheet1.xml';
    }

    protected function extractXlsxCellValue(\SimpleXMLElement $cell, array $sharedStrings, array $styleMap)
    {
        $type = (string) ($cell['t'] ?? '');
        $styleIndex = isset($cell['s']) ? (int) $cell['s'] : null;

        if ($type === 'inlineStr') {
            if (isset($cell->is->t)) {
                return (string) $cell->is->t;
            }

            $value = '';
            foreach ($cell->is->r as $run) {
                $value .= (string) $run->t;
            }

            return $value;
        }

        if ($type === 's') {
            $sharedStringIndex = isset($cell->v) ? (int) $cell->v : null;
            return $sharedStrings[$sharedStringIndex] ?? '';
        }

        if ($type === 'b') {
            return ((string) ($cell->v ?? '')) === '1' ? '1' : '0';
        }

        if ($type === 'str') {
            return (string) ($cell->v ?? '');
        }

        if (isset($cell->f) && !isset($cell->v)) {
            return '';
        }

        $value = isset($cell->v) ? (string) $cell->v : '';

        if ($value !== '' && $styleIndex !== null && ($styleMap[$styleIndex] ?? false) && is_numeric($value)) {
            return $this->convertExcelSerialDate((float) $value);
        }

        return $value;
    }

    protected function xlsxColumnReferenceToIndex(string $reference): int
    {
        $letters = preg_replace('/[^A-Z]/i', '', strtoupper($reference));
        if ($letters === '') {
            return -1;
        }

        $index = 0;
        $length = strlen($letters);

        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }

    protected function isExcelDateFormat(int $numFmtId, ?string $formatCode): bool
    {
        $builtinDateFormats = [
            14, 15, 16, 17, 18, 19, 20, 21, 22,
            27, 28, 29, 30, 31, 32, 33, 34, 35, 36,
            45, 46, 47, 50, 51, 52, 53, 54, 55, 56, 57, 58,
        ];

        if (in_array($numFmtId, $builtinDateFormats, true)) {
            return true;
        }

        if ($formatCode === null || $formatCode === '') {
            return false;
        }

        $normalized = strtolower(preg_replace('/"[^"]*"|\[[^\]]*]/', '', $formatCode));

        return str_contains($normalized, 'yy')
            || str_contains($normalized, 'dd')
            || str_contains($normalized, 'mm')
            || str_contains($normalized, 'hh')
            || str_contains($normalized, 'ss');
    }

    protected function convertExcelSerialDate(float $value): string
    {
        $base = Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC');
        $wholeDays = (int) floor($value);
        $seconds = (int) round(($value - $wholeDays) * 86400);

        return $base->copy()
            ->addDays($wholeDays)
            ->addSeconds($seconds)
            ->setTimezone(config('app.timezone', 'UTC'))
            ->format('Y-m-d H:i:s');
    }

    protected function detectCsvDelimiter($handle): string
    {
        $firstLine = fgets($handle);

        if ($firstLine === false) {
            return ';';
        }

        $semicolonCount = substr_count($firstLine, ';');
        $commaCount = substr_count($firstLine, ',');

        return $semicolonCount >= $commaCount ? ';' : ',';
    }

    protected function normalizeImportedNumber($value): ?float
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $negative = false;
        if (substr($value, 0, 1) === '(' && substr($value, -1) === ')') {
            $negative = true;
            $value = substr($value, 1, -1);
        }

        $value = preg_replace('/[^0-9,.\-]/', '', $value);

        if ($value === '' || $value === '-') {
            return null;
        }

        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($lastComma !== false) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace(',', '', $value);
        }

        if (!is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return $negative ? 0 - $number : $number;
    }
}
