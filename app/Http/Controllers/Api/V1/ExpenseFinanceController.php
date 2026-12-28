<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyExpense;
use App\Models\VehicleExpense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ExpenseFinanceController extends Controller
{
    private function scope(Request $request, string $kind, string $permission = 'access'): array
    {
        abort_unless(in_array($kind, ['vehicle', 'company'], true), 404);
        Gate::authorize($kind.'_expense_'.$permission);
        $input = $request->validate(['company_id'=>['required','integer','min:1']]);
        $company = Company::findOrFail($input['company_id']);
        $user = $request->user();
        abort_unless($user->hasRole('Admin') || (int) $company->user_id === (int) $user->id, 403);
        $query = $kind === 'company'
            ? CompanyExpense::where('company_id', $company->id)
            : VehicleExpense::forCompany($company->id);

        return [$company->id, $query];
    }

    public function index(Request $request, string $kind)
    {
        [$company, $query] = $this->scope($request, $kind);
        $input = $request->validate([
            'after_id'=>'sometimes|integer|min:0', 'per_page'=>'sometimes|integer|min:1|max:200',
            'updated_since'=>'sometimes|date_format:Y-m-d H:i:s',
        ]);
        $limit = $input['per_page'] ?? 100;
        $prefix = "movvi:{$kind}-expense:";
        if ($kind === 'vehicle') {
            $query->with(['vehicle_item'=>fn ($q) => $q->withTrashed(), 'media']);
        }
        if (isset($input['updated_since'])) {
            $query->where(fn ($q) => $q->where('updated_at', '>=', $input['updated_since'])
                ->orWhere('deleted_at', '>=', $input['updated_since'])
                ->orWhereIn('id', DB::table('expense_links')->where('company_id', $company)
                    ->where('source_id', 'like', $prefix.'%')->where('updated_at', '>=', $input['updated_since'])
                    ->selectRaw('substr(source_id, '.(strlen($prefix)+1).')')));
        }
        $rows = $query->withTrashed()->where('id', '>', $input['after_id'] ?? 0)
            ->orderBy('id')->limit($limit+1)->get();
        $more = $rows->count() > $limit;
        $rows = $rows->take($limit);
        $links = DB::table('expense_links')->where('company_id', $company)
            ->whereIn('source_id', $rows->map(fn ($row) => $prefix.$row->id))->pluck('conta_azul_id', 'source_id');
        $data = $rows->map(function ($row) use ($kind, $prefix, $links, $company) {
            $source = $prefix.$row->id;
            $files = $kind === 'company' ? ($row->invoice_path ? [1] : []) : $row->files->pluck('id')->all();
            return [
                'source_id'=>$source, 'id'=>$row->id, 'company_id'=>$company,
                'conta_azul_id'=>$links[$source] ?? null, 'supplier'=>$row->supplier,
                'supplier_tax_id'=>$row->supplier_tax_id, 'document_number'=>$row->document_number,
                'currency'=>'EUR', 'updated_at'=>$row->getRawOriginal('updated_at'),
                'deleted_at'=>$row->getRawOriginal('deleted_at'),
                'attachments'=>$row->trashed() ? [] : array_map(fn ($file) =>
                    route('api.finance.file', [$kind, $row->id, $file, 'company_id'=>$company], false), $files),
            ] + ($kind === 'company' ? [
                'name'=>$row->name, 'reference'=>$row->reference, 'category'=>$row->category,
                'weekly_value'=>$row->weekly_value, 'qty'=>$row->qty, 'recurrence'=>$row->recurrence,
                'start_date'=>$row->getRawOriginal('start_date'), 'end_date'=>$row->getRawOriginal('end_date'),
                'due_date'=>$row->getRawOriginal('due_date'), 'payment_status'=>$row->payment_status,
            ] : [
                'vehicle_id'=>$row->vehicle_item_id, 'license_plate'=>$row->vehicle_item?->license_plate ?: null,
                'vin'=>$row->vehicle_item?->vin, 'value'=>$row->value, 'vat'=>$row->vat,
                'date'=>$row->getRawOriginal('date'), 'expense_type'=>$row->expense_type_label,
                'description'=>strip_tags((string) $row->description),
            ]);
        });

        return response()->json(['data'=>$data, 'meta'=>['has_more'=>$more,
            'next_after_id'=>$more ? $rows->last()->id : null]], 200, ['Cache-Control'=>'private, no-store']);
    }

    public function file(Request $request, string $kind, int $id, int $file)
    {
        [, $query] = $this->scope($request, $kind);
        $row = $query->findOrFail($id);
        $headers = ['Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff'];
        if ($kind === 'company') {
            abort_unless($file === 1 && $row->invoice_path, 404);
            return Storage::disk('local')->download($row->invoice_path, null, $headers);
        }
        $media = $row->files->firstWhere('id', $file);
        abort_unless($media, 404);
        return Storage::disk($media->disk)->download($media->getPathRelativeToRoot(), $media->file_name, $headers);
    }

    public function link(Request $request, string $kind, int $id)
    {
        [$company, $query] = $this->scope($request, $kind, 'edit');
        $target = $request->validate(['conta_azul_id'=>['required','string','max:100','regex:/^[A-Za-z0-9_-]+$/D']])['conta_azul_id'];
        Gate::authorize($kind.'_expense_access');
        $key = ['company_id'=>$company, 'source_id'=>"movvi:{$kind}-expense:{$id}", 'conta_azul_id'=>$target];
        return DB::transaction(function () use ($query, $id, $key, $request) {
            $query->lockForUpdate()->findOrFail($id);
            DB::table('expense_links')->insertOrIgnore($key + ['created_by'=>$request->user()->id,
                'created_at'=>now(), 'updated_at'=>now()]);
            abort_unless(DB::table('expense_links')->where($key)->exists(), 409, 'Já existe outra correspondência.');
            return response()->json($key);
        });
    }
}
