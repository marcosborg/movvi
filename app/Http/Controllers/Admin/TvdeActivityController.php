<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\CsvImportTrait;
use App\Http\Requests\MassDestroyTvdeActivityRequest;
use App\Http\Requests\StoreTvdeActivityRequest;
use App\Http\Requests\UpdateTvdeActivityRequest;
use App\Models\Company;
use App\Models\Driver;
use App\Models\TvdeActivity;
use App\Models\TvdeActivityEntry;
use App\Models\TvdeOperator;
use App\Models\TvdeWeek;
use App\Services\TemporalVehicleRevenueAllocator;
use Carbon\Carbon;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use SpreadsheetReader;

class TvdeActivityController extends Controller
{
    use CsvImportTrait;

    public function index(Request $request)
    {
        abort_if(Gate::denies('tvde_activity_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            if (session()->get('company_id')) {
                $query = TvdeActivity::where('company_id', session()->get('company_id'))->with(['tvde_week', 'tvde_operator', 'company'])->select(sprintf('%s.*', (new TvdeActivity)->table));
            } else {
                $query = TvdeActivity::with(['tvde_week', 'tvde_operator', 'company'])->select(sprintf('%s.*', (new TvdeActivity)->table));
            }

            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'tvde_activity_show';
                $editGate = 'tvde_activity_edit';
                $deleteGate = 'tvde_activity_delete';
                $crudRoutePart = 'tvde-activities';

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
            $table->addColumn('tvde_week_start_date', function ($row) {
                return $row->tvde_week ? $row->tvde_week->start_date : '';
            });

            $table->addColumn('tvde_operator_name', function ($row) {
                return $row->tvde_operator ? $row->tvde_operator->name : '';
            });

            $table->addColumn('company_name', function ($row) {
                return $row->company ? $row->company->name : '';
            });

            $table->editColumn('driver_code', function ($row) {
                return $row->driver_code ? $row->driver_code : '';
            });
            $table->editColumn('gross', function ($row) {
                return $row->gross ? $row->gross : '';
            });
            $table->editColumn('net', function ($row) {
                return $row->net ? $row->net : '';
            });
            $table->editColumn('tips', function ($row) {
                return $row->tips ? $row->tips : '';
            });

            $table->rawColumns(['actions', 'placeholder', 'tvde_week', 'tvde_operator', 'company']);

            return $table->make(true);
        }

        $tvde_weeks = TvdeWeek::all();
        $companies = Company::all();
        $activeCompanyId = $this->resolveCompanyId();
        $activeCompany = $activeCompanyId ? Company::find($activeCompanyId) : null;

        $popDrivers = $activeCompany ? Driver::where('company_id', $activeCompanyId)->orderBy('name')->pluck('name', 'id') : collect();
        return view('admin.tvdeActivities.index', compact('tvde_weeks', 'companies', 'activeCompany', 'popDrivers'));
    }

    public function create()
    {
        abort_if(Gate::denies('tvde_activity_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $tvde_weeks = TvdeWeek::orderBy('start_date', 'desc')->get()->pluck('start_date', 'id')->prepend(trans('global.pleaseSelect'), '');

        $tvde_operators = TvdeOperator::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $companies = Company::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.tvdeActivities.create', compact('companies', 'tvde_operators', 'tvde_weeks'));
    }

    public function store(StoreTvdeActivityRequest $request)
    {
        $tvdeActivity = TvdeActivity::create($request->all());

        return redirect()->route('admin.tvde-activities.index');
    }

    public function edit(TvdeActivity $tvdeActivity)
    {
        abort_if(Gate::denies('tvde_activity_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $tvde_weeks = TvdeWeek::orderBy('start_date', 'desc')->get()->pluck('start_date', 'id')->prepend(trans('global.pleaseSelect'), '');

        $tvde_operators = TvdeOperator::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $companies = Company::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $tvdeActivity->load('tvde_week', 'tvde_operator', 'company');

        return view('admin.tvdeActivities.edit', compact('companies', 'tvdeActivity', 'tvde_operators', 'tvde_weeks'));
    }

    public function update(UpdateTvdeActivityRequest $request, TvdeActivity $tvdeActivity)
    {
        $tvdeActivity->update($request->all());

        return redirect()->route('admin.tvde-activities.index');
    }

    public function show(TvdeActivity $tvdeActivity)
    {
        abort_if(Gate::denies('tvde_activity_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $tvdeActivity->load('tvde_week', 'tvde_operator', 'company');

        return view('admin.tvdeActivities.show', compact('tvdeActivity'));
    }

    public function destroy(TvdeActivity $tvdeActivity)
    {
        abort_if(Gate::denies('tvde_activity_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $tvdeActivity->delete();

        return back();
    }

    public function massDestroy(MassDestroyTvdeActivityRequest $request)
    {
        $tvdeActivities = TvdeActivity::find(request('ids'));

        foreach ($tvdeActivities as $tvdeActivity) {
            $tvdeActivity->delete();
        }

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function deleteFilter(Request $request)
    {

        $request->validate([
            'week_filter' => 'required',
            'platform' => ['nullable', 'in:uber,bolt'],
        ]);

        if($request->company_filter){
            $tvde_activities = TvdeActivity::where([
                'tvde_week_id' => $request->week_filter,
                'company_id' => $request->company_filter
            ]);
        } else {
            $tvde_activities = TvdeActivity::where([
                'tvde_week_id' => $request->week_filter
            ]);
        }

        if ($request->filled('platform')) {
            $operator = $this->resolvePlatformOperator($request->platform);
            $tvde_activities->where('tvde_operator_id', $operator->id);
        }

        $tvde_activities->delete();

        return redirect()->back()->with('message', 'Eliminado com sucesso');
    }

    public function storePop(Request $request)
    {
        Gate::authorize('tvde_activity_create');
        $company = $this->resolveCompanyId();
        abort_unless($company && ($request->user()->hasRole('Admin')
            || $request->user()->company?->id == $company
            || $request->user()->driver()->where('company_id', $company)->exists()), 403);
        $data = $request->validate([
            'driver_id'=>'required|integer|min:1', 'tvde_week_id'=>'required|integer|min:1',
            'gross'=>['required','numeric','min:0','regex:/^\d{1,7}(\.\d{1,2})?$/D'],
            'net'=>['required','numeric','gt:0','regex:/^\d{1,7}(\.\d{1,2})?$/D'],
            'tips'=>['required','numeric','min:0','lte:net','regex:/^\d{1,7}(\.\d{1,2})?$/D'],
        ]);
        DB::transaction(function () use ($data, $company) {
            $week = TvdeWeek::findOrFail($data['tvde_week_id']);
            $driver = Driver::where('company_id', $company)->lockForUpdate()->findOrFail($data['driver_id']);
            \App\Services\PaidDriverWeek::assertOpen($driver->id, $week->id);
            $key = ['tvde_operator_id'=>TvdeOperator::where('name', 'POP')->sole()->id,
                'tvde_week_id'=>$week->id, 'company_id'=>$company, 'driver_code'=>'POP-'.$driver->id];
            if (TvdeActivity::where($key)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['pop'=>'Já existe um lançamento POP deste motorista nesta semana. Confira a atividade existente.']);
            }
            TvdeActivity::create($key + ['gross'=>$data['gross'], 'net'=>$data['net'], 'tips'=>$data['tips']]);
        });
        return back()->with('message', 'Ganhos POP registados. Confira a semana no relatório e revalide o extrato se necessário.');
    }

    public function uploadPlatformCsv(Request $request)
    {
        abort_if(Gate::denies('tvde_activity_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $validated = $request->validate([
            'tvde_week_id' => ['required', 'integer', 'exists:tvde_weeks,id'],
            'platform' => ['required', 'in:uber,bolt'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
        ]);

        $companyId = $this->resolveCompanyId($validated['company_id'] ?? null);

        if (!$companyId) {
            return redirect()->back()
                ->withErrors(['csv_file' => 'Nao foi possivel determinar a empresa ativa para esta importacao.'])
                ->withInput();
        }

        $operator = $this->resolvePlatformOperator($validated['platform']);
        $mapping = $this->platformCsvMapping($validated['platform']);
        $reader = $this->platformCsvRows($request->file('csv_file')->getRealPath(), $validated['platform']);
        $rows = [];
        $entries = [];
        $isHeaderRow = true;

        foreach ($reader as $row) {
            if ($isHeaderRow) {
                $mapping = $this->resolvePlatformCsvMappingFromHeader($row, $validated['platform'], $mapping);
                $isHeaderRow = false;
                continue;
            }

            $activity = $this->mapPlatformActivityRow(
                $row,
                $mapping,
                (int) $validated['tvde_week_id'],
                $operator->id,
                (int) $companyId
            );

            if (!$activity) {
                continue;
            }

            $entries[] = $activity;

            $signature = implode('|', [
                $activity['tvde_week_id'],
                $activity['tvde_operator_id'],
                $activity['company_id'],
                $activity['driver_code'],
            ]);

            if (isset($rows[$signature])) {
                $rows[$signature]['gross'] += $activity['gross'];
                $rows[$signature]['net'] += $activity['net'];
                $rows[$signature]['tips'] += $activity['tips'];
                $rows[$signature]['referral_bonus'] += $activity['referral_bonus'];
                continue;
            }

            $rows[$signature] = collect($activity)->except('occurred_at')->all();
        }

        if (empty($rows)) {
            return redirect()->back()
                ->withErrors(['csv_file' => 'O ficheiro nao tem linhas validas para importar.'])
                ->withInput();
        }

        $createdCount = 0;
        $updatedCount = 0;
        DB::transaction(function () use ($rows, $entries, $validated, $operator, $companyId, &$createdCount, &$updatedCount) {
            foreach ($rows as $activity) {
                $lookup = [
                    'tvde_week_id' => $activity['tvde_week_id'],
                    'tvde_operator_id' => $activity['tvde_operator_id'],
                    'company_id' => $activity['company_id'],
                    'driver_code' => $activity['driver_code'],
                ];

                $existing = TvdeActivity::withTrashed()->where($lookup)->first();

                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }

                    $existing->fill([
                        'gross' => $activity['gross'],
                        'net' => $activity['net'],
                        'tips' => $activity['tips'],
                        'referral_bonus' => $activity['referral_bonus'],
                    ])->save();
                    $updatedCount++;

                    continue;
                }

                TvdeActivity::create($activity);
                $createdCount++;
            }

            TvdeActivityEntry::query()
                ->where('tvde_week_id', (int) $validated['tvde_week_id'])
                ->where('tvde_operator_id', $operator->id)
                ->where('company_id', (int) $companyId)
                ->delete();

            $allocator = app(TemporalVehicleRevenueAllocator::class);
            foreach ($entries as $index => $activity) {
                $driver = Driver::query()->get()->first(function (Driver $candidate) use ($activity, $validated) {
                    return $validated['platform'] === 'uber'
                        ? trim((string) $candidate->uber_uuid) === $activity['driver_code']
                        : $candidate->matchesBoltIdentifier($activity['driver_code']);
                });
                $entry = TvdeActivityEntry::create([
                    ...$activity,
                    'driver_id' => $driver?->id,
                    'source_hash' => hash('sha256', implode('|', [
                        $index, $activity['driver_code'], $activity['occurred_at'] ?? '',
                        $activity['gross'], $activity['net'], $activity['tips'], $activity['referral_bonus'],
                    ])),
                ]);
                $allocator->allocate($entry);
            }
        });

        $reconciliation = app(\App\Services\WeeklyImportReconciliationService::class)
            ->forWeek((int) $validated['tvde_week_id'], (int) $companyId);
        $summary = collect($reconciliation['platforms'] ?? [])->first(
            fn (array $item) => strtolower($item['label']) === strtolower($validated['platform'])
        ) ?? ['assigned' => 0, 'pending' => count($entries), 'assigned_value' => 0, 'pending_value' => collect($entries)->sum('net')];

        return redirect()->back()
            ->with('message', sprintf(
                '%s: %d linhas lidas; %d criadas e %d atualizadas; %d atribuídas (%.2f €) e %d pendentes (%.2f €).',
                strtoupper($validated['platform']), count($entries), $createdCount, $updatedCount,
                $summary['assigned'], $summary['assigned_value'], $summary['pending'], $summary['pending_value']
            ));
    }

    protected function resolveCompanyId(?int $requestCompanyId = null): ?int
    {
        if ($requestCompanyId) {
            return $requestCompanyId;
        }

        $companyId = session()->get('company_id');

        if ($companyId && $companyId !== '0') {
            return (int) $companyId;
        }

        $userCompany = optional(auth()->user()->company)->id;

        return $userCompany ? (int) $userCompany : null;
    }

    protected function resolvePlatformOperator(string $platform): TvdeOperator
    {
        $name = $platform === 'uber' ? 'Uber' : 'Bolt';

        return TvdeOperator::firstOrCreate(['name' => $name]);
    }

    protected function platformCsvMapping(string $platform): array
    {
        if ($platform === 'uber') {
            return [
                'driver_code' => 0,
                'driver_code_stable' => 0,
                'gross' => 6,
                'net' => 3,
                'tips' => 18,
                'referral_bonus' => null,
                'occurred_at' => null,
            ];
        }

        return [
            'driver_code' => 27,
            'driver_code_stable' => 28,
            'gross' => 3,
            'net' => 21,
            'tips' => 9,
            'referral_bonus' => null,
            'occurred_at' => null,
        ];
    }

    protected function resolvePlatformCsvMappingFromHeader(array $header, string $platform, array $fallback): array
    {
        $labels = $platform === 'uber'
            ? [
                'driver_code' => ['UUID do motorista'],
                'driver_code_stable' => ['UUID do motorista'],
                'gross' => ['Pago a si : Os seus rendimentos : Tarifa'],
                'net' => ['Pago a si'],
                'tips' => ['Pago a si:Os seus rendimentos:Gratificacao', 'Pago a si:Os seus rendimentos:Gratificação'],
                'referral_bonus' => [
                    'Promocao: recompensa de recomendacao',
                    'Promoção: recompensa de recomendação',
                    'Pago a si:Promocao:Recompensa de recomendacao',
                    'Pago a si:Promoção:Recompensa de recomendação',
                ],
                'occurred_at' => ['Data/hora', 'Data e hora', 'Hora da viagem', 'Data da viagem', 'Inicio da viagem', 'Início da viagem'],
            ]
            : [
                'driver_code' => ['Identificador do motorista'],
                'driver_code_stable' => ['Identificador individual'],
                'gross' => ['Ganhos brutos (total)|EUR', 'Ganhos brutos (total)|€'],
                'net' => ['Ganhos liquidos|EUR', 'Ganhos liquidos|€'],
                'tips' => ['Gorjetas dos passageiros|EUR', 'Gorjetas dos passageiros|€'],
                'referral_bonus' => [],
                'occurred_at' => ['Data/hora', 'Data e hora', 'Hora de inicio', 'Hora de início', 'Data da viagem'],
            ];

        $normalizedHeader = [];

        foreach ($header as $index => $label) {
            $normalizedHeader[$this->normalizeCsvHeaderLabel($label)] = $index;
        }

        foreach ($labels as $field => $possibleLabels) {
            foreach ($possibleLabels as $label) {
                $normalizedLabel = $this->normalizeCsvHeaderLabel($label);

                if (array_key_exists($normalizedLabel, $normalizedHeader)) {
                    $fallback[$field] = $normalizedHeader[$normalizedLabel];
                    break;
                }
            }
        }

        $promotionIndexes = [];
        foreach ($header as $index => $label) {
            $normalizedLabel = $this->normalizeCsvHeaderLabel($label);

            if ($this->isPlatformPromotionHeader($normalizedLabel)) {
                $promotionIndexes[] = $index;
            }
        }

        $existingPromotionIndexes = $fallback['referral_bonus'] ?? null;
        if ($existingPromotionIndexes !== null) {
            $promotionIndexes = array_merge(
                is_array($existingPromotionIndexes) ? $existingPromotionIndexes : [$existingPromotionIndexes],
                $promotionIndexes
            );
        }

        $promotionIndexes = array_values(array_unique($promotionIndexes));
        if (count($promotionIndexes) === 1) {
            $fallback['referral_bonus'] = $promotionIndexes[0];
        } elseif (count($promotionIndexes) > 1) {
            $fallback['referral_bonus'] = $promotionIndexes;
        }

        return $fallback;
    }

    protected function isPlatformPromotionHeader(string $normalizedLabel): bool
    {
        return (bool) preg_match(
            '/(^|[:|\s])(promocao|promocoes|bonus|desafio|campanha|recompensa)([:|\s]|$)/u',
            $normalizedLabel
        );
    }

    protected function normalizeCsvHeaderLabel($label): string
    {
        $label = trim((string) $label);
        $label = str_replace("\xc2\xa0", ' ', $label);
        $label = str_replace('€', 'EUR', $label);
        $label = strtr($label, [
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'Ç' => 'C', 'ç' => 'c',
        ]);
        $label = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label) ?: $label;
        $label = str_replace("'", '', $label);
        $label = mb_strtolower($label, 'UTF-8');
        $label = preg_replace('/\s*:\s*/', ':', $label);
        $label = preg_replace('/\s+/', ' ', $label);

        return trim($label);
    }

    protected function mapPlatformActivityRow(array $row, array $mapping, int $weekId, int $operatorId, int $companyId): ?array
    {
        $stableDriverCodeIndex = $mapping['driver_code_stable'] ?? null;
        $legacyDriverCodeIndex = $mapping['driver_code'] ?? null;

        $stableDriverCode = $stableDriverCodeIndex !== null
            ? trim((string) ($row[$stableDriverCodeIndex] ?? ''))
            : '';
        $legacyDriverCode = $legacyDriverCodeIndex !== null
            ? trim((string) ($row[$legacyDriverCodeIndex] ?? ''))
            : '';
        $driverCode = $stableDriverCode !== '' ? $stableDriverCode : $legacyDriverCode;
        $gross = $this->normalizeImportedNumber($row[$mapping['gross']] ?? null);
        $net = $this->normalizeImportedNumber($row[$mapping['net']] ?? null);
        $tips = $this->normalizeImportedNumber($row[$mapping['tips']] ?? null);
        $referralBonusIndexes = $mapping['referral_bonus'] ?? null;
        $referralBonusIndexes = $referralBonusIndexes === null
            ? []
            : (is_array($referralBonusIndexes) ? $referralBonusIndexes : [$referralBonusIndexes]);
        $referralBonus = 0.0;
        foreach ($referralBonusIndexes as $referralBonusIndex) {
            $value = $this->normalizeImportedNumber($row[$referralBonusIndex] ?? null);
            if ($value !== null) {
                $referralBonus += $value;
            }
        }
        $occurredAt = $this->normalizeActivityDate(
            isset($mapping['occurred_at']) && $mapping['occurred_at'] !== null
                ? ($row[$mapping['occurred_at']] ?? null)
                : null
        );

        if ($driverCode === '') {
            return null;
        }

        if ($gross === null && $net === null && $tips === null) {
            return null;
        }

        return [
            'tvde_week_id' => $weekId,
            'tvde_operator_id' => $operatorId,
            'company_id' => $companyId,
            'driver_code' => $driverCode,
            'gross' => $gross ?? 0,
            'net' => $net ?? 0,
            'tips' => $tips ?? 0,
            'referral_bonus' => $referralBonus ?? 0,
            'occurred_at' => $occurredAt,
        ];
    }

    protected function normalizeActivityDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value)->format('Y-m-d H:i:s');
            } catch (\Throwable $exception) {
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable $exception) {
            return null;
        }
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

        if ($value === '' || $value === '-' || $value === null) {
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

    protected function platformCsvRows(string $path, string $platform): iterable
    {
        if ($platform === 'bolt') {
            return $this->readBoltCsvRows($path);
        }

        return new SpreadsheetReader($path);
    }

    protected function readBoltCsvRows(string $path): array
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            return [];
        }

        return collect($lines)
            ->map(fn (string $line) => $this->parseBoltCsvLine($line))
            ->filter(fn (array $row) => !empty($row))
            ->values()
            ->all();
    }

    protected function parseBoltCsvLine(string $line): array
    {
        $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
        $line = trim($line);

        if ($line === '') {
            return [];
        }

        // Some Bolt exports wrap the complete CSV row in quotes and escape
        // every quote inside it. Decode that outer layer before parsing the
        // actual comma-separated fields.
        $wrappedLine = rtrim($line, ';');

        if (str_starts_with($wrappedLine, '"') && str_ends_with($wrappedLine, '"')) {
            $wrappedLine = substr($wrappedLine, 1, -1);
            $wrappedLine = str_replace('""', '"', $wrappedLine);
            $wrappedRow = str_getcsv($wrappedLine);

            if (count($wrappedRow) > 1) {
                return collect($wrappedRow)
                    ->map(fn ($value) => trim((string) $value))
                    ->values()
                    ->all();
            }
        }

        $csvRow = str_getcsv($line);

        if (count($csvRow) > 1) {
            return collect($csvRow)
                ->map(fn ($value) => trim((string) $value))
                ->values()
                ->all();
        }

        $line = rtrim($line, ';');
        $line = ltrim($line, '"');

        if ($line === '') {
            return [];
        }

        $parts = preg_split('/,""/', $line) ?: [];

        return collect($parts)
            ->map(function (string $value, int $index) {
                if ($index > 0 && str_ends_with($value, '""')) {
                    $value = substr($value, 0, -2);
                }

                return trim($value, '"');
            })
            ->values()
            ->all();
    }
}
