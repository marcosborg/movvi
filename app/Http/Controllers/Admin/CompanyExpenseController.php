<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\CsvImportTrait;
use App\Http\Requests\MassDestroyCompanyExpenseRequest;
use App\Http\Requests\StoreCompanyExpenseRequest;
use App\Http\Requests\UpdateCompanyExpenseRequest;
use App\Models\Company;
use App\Models\CompanyExpense;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class CompanyExpenseController extends Controller
{
    use CsvImportTrait, \App\Http\Controllers\Traits\ScopesExpenseCompany;

    public function index(Request $request)
    {
        abort_if(Gate::denies('company_expense_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $company = $this->expenseCompany();
            $query = CompanyExpense::with('company')->select('company_expenses.*')
                ->when($company, fn ($q) => $q->where('company_id', $company))
                ->when($request->boolean('missing'), fn ($q) => $q->whereNull('invoice_path'));

            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'company_expense_show';
                $editGate = 'company_expense_edit';
                $deleteGate = 'company_expense_delete';
                $crudRoutePart = 'company-expenses';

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
            $table->editColumn('name', function ($row) {
                return $row->name ? $row->name : '';
            });
            $table->addColumn('company_name', function ($row) {
                return $row->company ? $row->company->name : '';
            });

            $table->editColumn('weekly_value', function ($row) {
                return $row->weekly_value ? $row->weekly_value : '';
            });

            $table->editColumn('recurrence', function ($row) {
                return $row->recurrence === 'once' ? 'Pontual' : 'Semanal';
            });

            $table->editColumn('payment_status', function ($row) {
                return match ($row->payment_status) {
                    'paid' => 'Pago',
                    'cancelled' => 'Cancelado',
                    default => 'Pendente',
                };
            });

            $table->rawColumns(['actions', 'placeholder', 'company']);

            return $table->make(true);
        }

        return view('admin.companyExpenses.index');
    }

    public function create()
    {
        abort_if(Gate::denies('company_expense_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $companies = Company::when($this->expenseCompany(), fn ($q, $id) => $q->whereKey($id))->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.companyExpenses.create', compact('companies'));
    }

    public function store(StoreCompanyExpenseRequest $request)
    {
        $this->saveExpense($request, new CompanyExpense());

        return redirect()->route('admin.company-expenses.index')
            ->with('success', 'Despesa registada no centralizador.');
    }

    public function edit(CompanyExpense $companyExpense)
    {
        abort_if(Gate::denies('company_expense_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $companies = Company::when($this->expenseCompany(), fn ($q, $id) => $q->whereKey($id))->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $this->requireExpenseCompany($companyExpense->company_id);
        $companyExpense->load('company');

        return view('admin.companyExpenses.edit', compact('companies', 'companyExpense'));
    }

    public function update(UpdateCompanyExpenseRequest $request, CompanyExpense $companyExpense)
    {
        $this->saveExpense($request, $companyExpense);

        return redirect()->route('admin.company-expenses.index')
            ->with('success', 'Despesa atualizada.');
    }

    public function show(CompanyExpense $companyExpense)
    {
        abort_if(Gate::denies('company_expense_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $this->requireExpenseCompany($companyExpense->company_id);
        $companyExpense->load('company');

        return view('admin.companyExpenses.show', compact('companyExpense'));
    }

    public function destroy(CompanyExpense $companyExpense)
    {
        abort_if(Gate::denies('company_expense_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $this->requireExpenseCompany($companyExpense->company_id);
        $companyExpense->delete();

        return back();
    }

    public function massDestroy(MassDestroyCompanyExpenseRequest $request)
    {
        $companyExpenses = CompanyExpense::find(request('ids'));

        foreach ($companyExpenses as $companyExpense) {
            $this->requireExpenseCompany($companyExpense->company_id);
            $companyExpense->delete();
        }

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function invoice(CompanyExpense $companyExpense)
    {
        Gate::authorize('company_expense_access');
        $this->requireExpenseCompany($companyExpense->company_id);
        abort_unless($companyExpense->invoice_path, 404);
        return Storage::disk('local')->download($companyExpense->invoice_path, null,
            ['Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff']);
    }

    private function saveExpense(FormRequest $request, CompanyExpense $expense): void
    {
        $data = $this->normalizedData($request);
        unset($data['invoice']);
        $this->requireExpenseCompany((int) $data['company_id']);
        Company::findOrFail($data['company_id']);
        if ($expense->exists) {
            $this->requireExpenseCompany($expense->company_id);
            abort_if((int) $expense->company_id !== (int) $data['company_id'], 409, 'Não pode transferir uma despesa entre empresas.');
        }
        $old = $expense->invoice_path;
        $path = null;
        if ($request->hasFile('invoice')) {
            $path = $request->file('invoice')->store('expense-invoices/'.$data['company_id'], 'local');
            abort_unless($path, 503);
            $expense->invoice_path = $path;
        }
        try {
            $expense->fill($data)->saveOrFail();
        } catch (\Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
        if ($path && $old) {
            Storage::disk('local')->delete($old);
        }
    }

    protected function normalizedData(FormRequest $request): array
    {
        $data = $request->validated();

        if (($data['recurrence'] ?? 'weekly') === 'once') {
            $data['end_date'] = $data['start_date'];
            $data['qty'] = 1;
        } else {
            $data['qty'] = max(1, (int) ($data['qty'] ?? 1));
            $data['end_date'] = $data['end_date'] ?? $data['start_date'];
        }

        return $data;
    }
}
