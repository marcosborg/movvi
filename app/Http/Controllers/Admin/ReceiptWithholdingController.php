<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\ScopesExpenseCompany;
use App\Models\Receipt;
use App\Models\TvdeWeek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReceiptWithholdingController extends Controller
{
    use ScopesExpenseCompany;

    public function __invoke(Request $request)
    {
        $user = $request->user();
        abort_unless(($user->hasRole('Admin') || $user->hasRole('Empresas Associadas'))
            && Gate::any(['my_receipt_access', 'receipt_access']), 403);
        $company = $this->expenseCompany();
        $request->validate(['week' => 'sometimes|integer|min:0']);
        $base = Receipt::query()->whereHas('driver', fn ($q) => $q->where('company_id', $company));
        $weeks = TvdeWeek::whereIn('id', (clone $base)->select('tvde_week_id'))
            ->orderByDesc('start_date')->get();
        $week = (int) $request->input('week', $weeks->first()?->id ?? 0);
        $receipts = $company ? $base->with(['driver', 'media'])
            ->when($week, fn ($q) => $q->where('tvde_week_id', $week),
                fn ($q) => $q->whereNull('tvde_week_id'))
            ->get()->sortBy('driver.name') : collect();

        return response()->view('admin.receipts.withholding', compact('weeks', 'week', 'receipts', 'company'))
            ->header('Cache-Control', 'private, no-store');
    }
}
