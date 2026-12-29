<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\ScopesExpenseCompany;
use App\Models\Adjustment;
use App\Models\Driver;
use App\Models\TvdeWeek;
use App\Services\PaidDriverWeek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DriverChargeController extends Controller
{
    use ScopesExpenseCompany;

    public function create()
    {
        Gate::authorize('adjustment_create');
        $company = $this->expenseCompany();
        $drivers = $company ? Driver::where('company_id', $company)->orderBy('name')->pluck('name', 'id') : collect();
        $weeks = TvdeWeek::orderByDesc('start_date')->get();
        return view('admin.adjustments.charges', compact('drivers', 'weeks', 'company'));
    }

    public function store(Request $request)
    {
        Gate::authorize('adjustment_create');
        $company = $this->expenseCompany();
        abort_unless($company, 403);
        $data = $request->validate([
            'driver_id'=>'required|integer|min:1', 'week_id'=>'required|integer|min:1',
            'category'=>'required|in:lavagens_bonificadas,devolucao_antecipada',
            'washes'=>'required_if:category,lavagens_bonificadas|nullable|integer|min:5|max:500|multiple_of:5',
        ]);
        $week = TvdeWeek::findOrFail($data['week_id']);
        $wash = $data['category'] === 'lavagens_bonificadas';
        $amount = $wash ? intdiv((int) $data['washes'], 5) * 5 : 200;
        DB::transaction(function () use ($company, $week, $data, $wash, $amount) {
            $driver = Driver::where('company_id', $company)->lockForUpdate()->findOrFail($data['driver_id']);
            PaidDriverWeek::assertOpen($driver->id, $week->id);
            $key = ['company_id'=>$company, 'category'=>$data['category'],
                'start_date'=>$week->getRawOriginal('start_date'), 'end_date'=>$week->getRawOriginal('end_date')];
            if (Adjustment::where($key)->whereHas('drivers', fn ($q) => $q->whereKey($driver->id))->exists()) {
                throw ValidationException::withMessages(['category'=>'Já existe um movimento deste grupo para o motorista nesta semana.']);
            }
            $row = Adjustment::create($key + [
                'name'=>Adjustment::DRIVER_GROUPS[$data['category']].($wash ? ' ('.$data['washes'].' lavagens)' : ''),
                'type'=>$wash ? 'refund' : 'deduct', 'amount'=>$amount,
                'company_expense'=>false, 'fleet_management'=>false, 'affects_vehicle_profitability'=>false,
            ]);
            $row->drivers()->attach($driver->id);
        });
        return back()->with('message', ($wash ? 'Crédito de ' : 'Débito de ').$amount.' € registado. Confira o relatório antes de validar.');
    }
}
