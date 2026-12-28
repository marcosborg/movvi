<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Receipt;
use App\Services\DriverPaymentArchive;
use App\Services\DriverPaymentExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DriversPaymentsController extends Controller
{
    public function __construct(private DriverPaymentExport $export, private DriverPaymentArchive $archive) {}

    private function company(Request $request): ?Company
    {
        Gate::authorize('drivers_payment_access');
        $user = $request->user();
        $owned = $user->company;
        $selected = (int) $request->session()->get('company_id');
        if ($owned) {
            abort_if($selected && $selected !== (int) $owned->id, 403);
            return $owned;
        }

        abort_unless($user->is_admin || $user->hasRole('Admin'), 403);
        if ($selected) {
            return Company::findOrFail($selected);
        }
        $companies = Company::limit(2)->get();
        return $companies->count() === 1 ? $companies->first() : null;
    }

    private function receipts(Company $company)
    {
        return Receipt::query()->where('verified', true)
            ->whereHas('driver', fn ($query) => $query->withTrashed()->where('company_id', $company->id))
            ->with(['driver' => fn ($query) => $query->withTrashed(), 'tvde_week' => fn ($query) => $query->withTrashed()]);
    }

    public function index(Request $request)
    {
        $company = $this->company($request);
        // Temporary deployment check. Fixed synthetic input, no receipt or archive access.
        if ($request->query('check') === 'synthetic-sepa') {
            abort_unless($company, 403);
            $xml = $this->export->xml([
                'id' => 'TEST-NOT-FOR-PAYMENT', 'company' => 'Teste & Conferência',
                'created' => '2000-01-01T10:00:00+00:00', 'date' => '2000-01-02',
                'total' => 4000, 'rows' => [
                    ['receipt'=>101, 'name'=>'Teste & A', 'iban'=>'DE89370400440532013000', 'cents'=>1001, 'week'=>'Teste'],
                    ['receipt'=>102, 'name'=>'Teste B', 'iban'=>'FR1420041010050500013M02606', 'cents'=>2569, 'week'=>'Teste'],
                    ['receipt'=>103, 'name'=>'Teste & A', 'iban'=>'DE89370400440532013000', 'cents'=>430, 'week'=>'Teste'],
                ],
            ], 'GB82WEST12345698765432');

            return response('<pre>'.e($xml).'</pre>', 200, ['Cache-Control'=>'private, no-store']);
        }
        $paid = $request->query('status') === 'paid';
        $history = $company ? $this->archive->history($company->id) : [];
        $reserved = [];
        foreach ($history as $batch) {
            foreach ($batch['rows'] as $row) {
                $reserved[$row['receipt']] = $batch['id'];
            }
        }
        $weeks = $company ? $this->receipts($company)->where('paid', $paid)
            ->without('driver')->select('tvde_week_id')->distinct()->orderByDesc('tvde_week_id')->get()
            ->pluck('tvde_week')->filter() : collect();
        $week = (int) $request->query('week', $paid ? $weeks->first()?->id : 0);
        $receipts = $company ? $this->receipts($company)->where('paid', $paid)
            ->when($week, fn ($query) => $query->where('tvde_week_id', $week))
            ->orderByDesc('id')->get() : collect();

        return response()->view('admin.driversPayments.index',
            compact('company', 'paid', 'weeks', 'week', 'receipts', 'history', 'reserved'),
            200, ['Cache-Control' => 'private, no-store']);
    }

    private function selection(Request $request, Company $company, bool $xml): array
    {
        $rules = [
            'selectedReceipts' => ['required','array','min:1','max:500'],
            'selectedReceipts.*' => ['required','integer','min:1','distinct'],
            'status' => ['required', $xml ? 'in:pending' : 'in:pending,paid'],
        ];
        if ($xml) {
            $rules['execution_date'] = ['required','date_format:Y-m-d','after_or_equal:today'];
            $rules['debtor_iban'] = ['required','string','max:60'];
            $rules['confirmed'] = ['accepted'];
        }
        $data = $request->validate($rules);
        $ids = array_map('intval', $data['selectedReceipts']);
        $paid = $data['status'] === 'paid';
        $receipts = $this->receipts($company)->whereIn('id', $ids)->where('paid', $paid)
            ->when($xml, fn ($query) => $query->lockForUpdate())->orderBy('id')->get();
        if ($receipts->count() !== count($ids)) {
            throw ValidationException::withMessages(['selectedReceipts' => 'A seleção inclui recibos repetidos, indisponíveis ou com estado alterado. Atualize a página.']);
        }

        $rows = [];
        foreach ($receipts as $receipt) {
            $cents = DriverPaymentExport::cents($receipt->amount_transferred);
            if (!$cents || !$receipt->driver || ($xml && $receipt->driver->trashed())) {
                throw ValidationException::withMessages(['selectedReceipts' => 'Verifique o motorista e o valor do recibo '.$receipt->id.'.']);
            }
            $period = $receipt->tvde_week;
            $rows[] = [
                'receipt' => (int) $receipt->id,
                'driver' => (int) $receipt->driver_id,
                'name' => (string) $receipt->driver->name,
                'week' => $period ? $period->start_date.' - '.$period->end_date : 'Sem semana',
                'iban' => $receipt->driver->iban,
                'cents' => $cents,
            ];
        }
        $reference = 'MV-'.$company->id.'-'.substr(hash('sha256', json_encode(array_column($rows, 'receipt'))), 0, 16);

        return [
            'id' => $reference, 'company' => $company->name, 'company_id' => (int) $company->id,
            'created' => now()->toIso8601String(), 'created_by' => $request->user()->id,
            'date' => $data['execution_date'] ?? null,
            'rows' => $rows, 'total' => array_sum(array_column($rows, 'cents')),
        ];
    }

    public function createXml(Request $request)
    {
        $company = $this->company($request);
        abort_unless($company, 403);
        return DB::transaction(function () use ($request, $company) {
            $batch = $this->selection($request, $company, true);
            $previous = $this->archive->history($company->id)[$batch['id']] ?? null;
            if ($previous) {
                if ($request->input('repeat') !== $batch['id']) {
                    throw ValidationException::withMessages(['repeat' => 'Este lote já foi gerado. Consulte o histórico.']);
                }
                $batch['created'] = $previous['created'];
            }

            $xml = $this->export->xml($batch, $request->input('debtor_iban'));
            $batch['checksum'] = hash('sha256', $xml);
            if (!$previous) {
                $this->archive->record($batch);
            } elseif ($previous['checksum'] !== $batch['checksum']) {
                throw ValidationException::withMessages(['repeat' => 'A data, contas ou dados do lote são diferentes do original. A descarga foi bloqueada.']);
            }

            return $this->download($batch['id'].'.xml', 'application/xml', $xml);
        });
    }

    public function excel(Request $request)
    {
        $company = $this->company($request);
        abort_unless($company, 403);
        if ($request->filled('batch')) {
            $request->validate(['batch' => ['string','max:35']]);
            $batch = $this->archive->history($company->id)[$request->input('batch')] ?? null;
            abort_unless($batch, 404);
            $rows = $this->receipts($company)->whereIn('id', array_column($batch['rows'], 'receipt'))->get()->keyBy('id');
            foreach ($batch['rows'] as $original) {
                $current = $rows->get($original['receipt']);
                if (!$current || (int) $current->driver_id !== $original['driver']
                    || DriverPaymentExport::cents($current->amount_transferred) !== $original['cents']) {
                    throw ValidationException::withMessages(['batch' => 'Há recibos alterados ou indisponíveis neste lote. Confira o histórico antes de reconciliar.']);
                }
            }
            $paidIds = $rows->where('paid', true)->keys()->all();
        } else {
            $batch = $this->selection($request, $company, false);
            $paidIds = $request->input('status') === 'paid' ? array_column($batch['rows'], 'receipt') : [];
        }

        return $this->download($batch['id'].'.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $this->export->excel($batch, $paidIds));
    }

    private function download(string $file, string $mime, string $content)
    {
        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$file.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
