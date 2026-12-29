<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Contracts\ContractGenerationService;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Controllers\Traits\CsvImportTrait;
use App\Http\Requests\MassDestroyDriverRequest;
use App\Http\Requests\StoreDriverRequest;
use App\Http\Requests\UpdateDriverRequest;
use App\Models\Card;
use App\Models\Company;
use App\Models\ContractType;
use App\Models\ContractVat;
use App\Models\Driver;
use App\Models\DriverStatusAudit;
use App\Models\Document;
use App\Models\Electric;
use App\Models\Local;
use App\Models\State;
use App\Models\TollCard;
use App\Models\User;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class DriverController extends Controller
{
    use CsvImportTrait;

    public function index(Request $request)
    {
        abort_if(Gate::denies('driver_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = Driver::with([
                'user', 'card', 'cards', 'electric', 'tool_card', 'local', 'contract_vat', 'state', 'company',
                'vehicles:id,driver_id,license_plate',
                'activeVehicleUsages.vehicle_item:id,license_plate',
            ])->select(sprintf('%s.*', (new Driver)->table));
            if ($companyId = (int) session('company_id')) {
                $query->where('drivers.company_id', $companyId);
            }
            $query->directoryFilters($request->input('driver_state'), $request->input('assignment'));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate      = 'driver_show';
                $editGate      = 'driver_edit';
                $deleteGate    = null;
                $crudRoutePart = 'drivers';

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
            $table->addColumn('user_name', function ($row) {
                return $row->user ? $row->user->name : '';
            });

            $table->editColumn('user.email', function ($row) {
                return $row->effective_email ?? '';
            });
            $table->editColumn('code', function ($row) {
                return $row->code ? $row->code : '';
            });
            $table->editColumn('name', function ($row) {
                return $row->name ? $row->name : '';
            });
            $table->editColumn('start_date', function ($row) {
                return $row->start_date ?: '';
            });
            
            $table->addColumn('local_name', function ($row) {
                return $row->local ? $row->local->name : '';
            });

            $table->addColumn('contract_vat_name', function ($row) {
                return $row->contract_vat ? $row->contract_vat->name : '';
            });

            $table->editColumn('contract_vat.percent', function ($row) {
                return $row->contract_vat ? (is_string($row->contract_vat) ? $row->contract_vat : $row->contract_vat->percent) : '';
            });
            $table->editColumn('contract_vat.tips', function ($row) {
                return $row->contract_vat ? (is_string($row->contract_vat) ? $row->contract_vat : $row->contract_vat->tips) : '';
            });

            $table->editColumn('reason', function ($row) {
                return $row->reason ? $row->reason : '';
            });
            $table->editColumn('phone', function ($row) {
                return $row->phone ? $row->phone : '';
            });
            $table->editColumn('payment_vat', function ($row) {
                return $row->payment_vat ? $row->payment_vat : '';
            });
            $table->editColumn('citizen_card', function ($row) {
                return $row->citizen_card ? $row->citizen_card : '';
            });
            $table->editColumn('email', function ($row) {
                return $row->email ? $row->email : '';
            });
            $table->editColumn('iban', function ($row) {
                return $row->iban ? $row->iban : '';
            });
            $table->editColumn('address', function ($row) {
                return $row->address ? $row->address : '';
            });
            $table->editColumn('zip', function ($row) {
                return $row->zip ? $row->zip : '';
            });
            $table->editColumn('city', function ($row) {
                return $row->city ? $row->city : '';
            });
            $table->addColumn('state_name', function ($row) {
                return $row->state ? $row->state->name : '';
            });

            $table->editColumn('driver_license', function ($row) {
                return $row->driver_license ? $row->driver_license : '';
            });
            $table->editColumn('driver_vat', function ($row) {
                return $row->driver_vat ? $row->driver_vat : '';
            });
            $table->editColumn('uber_uuid', function ($row) {
                return $row->uber_uuid ? $row->uber_uuid : '';
            });
            $table->editColumn('bolt_name', function ($row) {
                return $row->bolt_name ? $row->bolt_name : '';
            });
            $table->editColumn('bolt_individual_id', function ($row) {
                return $row->bolt_individual_id ? $row->bolt_individual_id : '';
            });
            $table->editColumn('license_plate', function ($row) {
                return $row->license_plate ? $row->license_plate : '';
            });
            $table->addColumn('active_vehicle_plates', function ($row) {
                return $row->vehicles
                    ->pluck('license_plate')
                    ->merge($row->activeVehicleUsages->pluck('vehicle_item.license_plate'))
                    ->filter()
                    ->unique()
                    ->sort()
                    ->implode(', ');
            });
            $table->filterColumn('identity_search', function ($query, $keyword) {
                $query->matchingIdentity($keyword);
            });
            $table->filterColumn('active_vehicle_plates', function ($query, $keyword) {
                $query->where(function ($driverQuery) use ($keyword) {
                    $driverQuery->whereHas('vehicles', function ($vehicleQuery) use ($keyword) {
                        $vehicleQuery->where('license_plate', 'like', '%' . $keyword . '%');
                    })->orWhereHas('activeVehicleUsages.vehicle_item', function ($vehicleQuery) use ($keyword) {
                        $vehicleQuery->where('license_plate', 'like', '%' . $keyword . '%');
                    });
                });
            });
            $table->editColumn('brand', function ($row) {
                return $row->brand ? $row->brand : '';
            });
            $table->editColumn('model', function ($row) {
                return $row->model ? $row->model : '';
            });
            $table->editColumn('notes', function ($row) {
                return $row->notes ? $row->notes : '';
            });
            $table->addColumn('company_name', function ($row) {
                return $row->company ? $row->company->name : '';
            });

            $table->rawColumns(['actions', 'placeholder', 'user', 'card', 'electric', 'local', 'contract_vat', 'state', 'company']);

            return $table->make(true);
        }

        return view('admin.drivers.index');
    }

    public function create()
    {
        abort_if(Gate::denies('driver_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $users = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $cards = Card::pluck('code', 'id')->prepend(trans('global.pleaseSelect'), '');

        $electrics = Electric::pluck('code', 'id')->prepend(trans('global.pleaseSelect'), '');

        $tool_cards = TollCard::pluck('code', 'id')->prepend(trans('global.pleaseSelect'), '');

        $locals = Local::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $contract_vats = ContractVat::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $states = State::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $companies = Company::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.drivers.create', compact('cards', 'companies', 'contract_vats', 'electrics', 'tool_cards', 'locals', 'states', 'users'));
    }

    public function store(StoreDriverRequest $request)
    {
        return $this->saveDriver($request, new Driver());
    }

    public function edit(Driver $driver)
    {
        abort_if(Gate::denies('driver_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $users = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $cards = Card::pluck('code', 'id')->prepend(trans('global.pleaseSelect'), '');

        $electrics = Electric::pluck('code', 'id')->prepend(trans('global.pleaseSelect'), '');

        $tool_cards = TollCard::pluck('code', 'id')->prepend(trans('global.pleaseSelect'), '');

        $locals = Local::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $contract_vats = ContractVat::all();

        $states = State::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $companies = Company::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $driver->load('user', 'card', 'electric', 'local', 'contract_vat', 'state', 'company');
        $document = Document::forDriverForm($driver->id);

        return view('admin.drivers.edit', compact('cards', 'companies', 'contract_vats', 'document', 'driver', 'electrics', 'tool_cards', 'locals', 'states', 'users'));
    }

    public function deactivate(Request $request, Driver $driver)
    {
        abort_unless(Gate::allows('driver_edit'), 403);
        DB::transaction(function () use ($driver) {
            $locked = Driver::lockForUpdate()->findOrFail($driver->id);
            $this->checkCompany($locked);
            $locked->state_id = 2;
            $locked->saveOrFail();
        });

        return redirect()->route('admin.drivers.index')->with('message', 'Motorista desativado.');
    }

    public function update(UpdateDriverRequest $request, Driver $driver)
    {
        return $this->saveDriver($request, $driver);
    }

    private function saveDriver(FormRequest $request, Driver $driver)
    {
        $generate = $request->boolean('generate_contract');
        if ($generate || $request->has('contract_defaults')) {
            Gate::authorize('admin_contract_create');
        }

        $contract = DB::transaction(function () use ($request, $driver, $generate) {
            if ($driver->exists) {
                $driver = Driver::lockForUpdate()->findOrFail($driver->id);
                $this->checkCompany($driver);
                if ($request->has('company_id') && (int) $request->company_id !== (int) $driver->company_id) {
                    abort_unless(auth()->user()->is_admin && ! session('company_id'), 403);
                }
            }
            $driver->fill($this->withUserEmailFallback($request->all()));
            if ($request->has('contract_defaults')) {
                $driver->contract_defaults = $request->validated('contract_defaults');
            }
            if ($request->filled('identity_type')) {
                $driver->contract_defaults = array_replace($driver->contract_defaults ?? [], [
                    'identification_type'=>$request->validated('identity_type'),
                ]);
            }
            $driver->save();
            $driver->cards()->sync($request->input('cards', []));
            $this->saveDocumentExpiries($driver, $request);

            if ($generate) {
                $service = app(ContractGenerationService::class);
                $defaults = $service->formDefaults($driver);
                if (blank($defaults['identification_type'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'contract_defaults.identification_type' => 'Selecione o tipo de documento para gerar o contrato.',
                    ]);
                }
                $contract = $service->generate($driver, null, $defaults);
                if ($request->filled('signed_at')) {
                    $contract->update(['signed_at' => $request->validated('signed_at')]);
                }

                return $contract;
            }
        });

        return $contract
            ? redirect()->route('admin.admin-contracts.show', $contract)
            : redirect()->route('admin.drivers.index');
    }

    private function saveDocumentExpiries(Driver $driver, Request $request): void
    {
        $document = $driver->driverDocuments()->latest('id')->first();
        $dates = $request->safe()->only([
                'citizen_card_expires_at', 'driving_license_expires_at',
                'tvde_driver_certificate_expires_at', 'passport_expires_at', 'residence_permit_expires_at',
        ]);
        ($document ?: new Document(['driver_id'=>$driver->id]))->fill($dates)->saveOrFail();
    }

    public function show(Driver $driver)
    {
        abort_if(Gate::denies('driver_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $driver->load('user', 'card', 'electric', 'tool_card', 'local', 'contract_vat', 'state', 'company', 'driverDocuments', 'driverReceipts', 'adminContracts');
        $document = $driver->driverDocuments->sortByDesc('id')->first();

        $history = null;
        if (Gate::allows('driver_edit')) {
            $this->checkCompany($driver);
            $history = DriverStatusAudit::where('driver_id', $driver->id)
                ->where('company_id', $driver->company_id)->latest('id')->paginate(20);
        }

        return view('admin.drivers.show', compact('driver', 'document', 'history'));
    }

    private function checkCompany(Driver $driver): void
    {
        $user = auth()->user();
        $companyId = (int) session('company_id');
        if (! $user->is_admin && $user->company) {
            abort_if($companyId && $companyId !== (int) $user->company->id, 403);
            $companyId = (int) $user->company->id;
        }
        abort_unless($companyId ? $companyId === (int) $driver->company_id : $user->is_admin, 403);
    }

    public function destroy(Driver $driver)
    {
        Gate::authorize('driver_access');
        $this->checkCompany($driver);
        DriverStatusAudit::record($driver, 'delete_blocked');
        abort(403, 'A eliminação de fichas está bloqueada. Use Desativar motorista.');
    }

    public function massDestroy(MassDestroyDriverRequest $request)
    {
        $drivers = Driver::whereKey($request->validated('ids'))->get();
        foreach ($drivers as $driver) {
            $this->checkCompany($driver);
            DriverStatusAudit::record($driver, 'delete_blocked');
        }
        abort(403, 'A eliminação de fichas está bloqueada.');
    }

    public function archived()
    {
        abort_unless(auth()->user()->is_admin && Gate::allows('driver_edit'), 403);
        $drivers = Driver::onlyTrashed()->with('company')
            ->when(session('company_id'), fn ($query, $id) => $query->where('company_id', $id))
            ->latest('deleted_at')->paginate(30);

        return view('admin.drivers.archived', compact('drivers'));
    }

    public function restore(int $id)
    {
        abort_unless(auth()->user()->is_admin && Gate::allows('driver_edit'), 403);
        DB::transaction(function () use ($id) {
            $driver = Driver::onlyTrashed()->lockForUpdate()->findOrFail($id);
            $this->checkCompany($driver);
            $duplicates = Driver::where('company_id', $driver->company_id)
                ->where(function ($query) use ($driver) {
                    $query->whereRaw('1 = 0');
                    foreach (['user_id', 'driver_vat', 'uber_uuid', 'bolt_individual_id'] as $field) {
                        if (filled($driver->$field) && $driver->$field != '0') {
                            $query->orWhere($field, $driver->$field);
                        }
                    }
                });
            if ($duplicates->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'driver' => 'Já existe uma ficha com o mesmo utilizador, NIF ou identificador de plataforma. Confirme os dados antes de recuperar.',
                ]);
            }
            abort_unless($driver->restore(), 409);
        });

        return redirect()->route('admin.drivers.index')->with('message', 'Ficha recuperada como inativa.');
    }

    private function withUserEmailFallback(array $data): array
    {
        if (filled($data['email'] ?? null) || empty($data['user_id'])) {
            return $data;
        }

        $data['email'] = User::whereKey($data['user_id'])->value('email');

        return $data;
    }
}
