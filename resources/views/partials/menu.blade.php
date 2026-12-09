<aside class="main-sidebar">
    <section class="sidebar" style="height: auto;">
        @if(auth()->check())
            <div class="sidebar-user-panel">
                <div class="sidebar-user-label">Utilizador</div>
                <div class="sidebar-user-name" title="{{ auth()->user()->name }}">
                    {{ auth()->user()->name }}
                </div>
            </div>
        @endif
        <ul class="sidebar-menu tree" data-widget="tree">
            <li class="{{ request()->is('admin') || request()->is('admin/') ? 'active' : '' }}">
                <a href="{{ route("admin.home") }}">
                    <i class="fas fa-fw fa-tachometer-alt">

                    </i>
                    {{ trans('global.dashboard') }}
                </a>
            </li>
            @can('muv_report_access')
            <li class="{{ request()->is('admin/muv') || request()->is('admin/muv/*') ? 'active' : '' }}">
                <a href="{{ route('admin.muv.index') }}">
                    <i class="fa-fw fas fa-chart-pie"></i>
                    <span>MUV</span>
                </a>
            </li>
            @endcan
            @if(($sidebarFavorites ?? collect())->isNotEmpty())
            <li class="header">Favoritos</li>
    @foreach($sidebarFavorites as $favorite)
    <li class="{{ $favorite->is_active ? 'active' : '' }}">
        <a href="{{ $favorite->url }}">
            <i class="fa-fw {{ $favorite->display_icon }}"></i>
            <span>{{ $favorite->display_label }}</span>
        </a>
    </li>
    @endforeach
    @endif
            @can('user_management_access')
            <li class="treeview">
                <a href="#">
                    <i class="fa-fw fas fa-users">

                    </i>
                    <span>Gestao de utilizadores</span>
                    <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('permission_access')
                    <li class="{{ request()->is("admin/permissions") || request()->is("admin/permissions/*") ? "active"
                        : "" }}">
                        <a href="{{ route("admin.permissions.index") }}">
                            <i class="fa-fw fas fa-unlock-alt">

                            </i>
                            <span>{{ trans('cruds.permission.title') }}</span>

                        </a>
                    </li>
                    @endcan
                    @can('role_access')
                    <li class="{{ request()->is("admin/roles") || request()->is("admin/roles/*") ? "active" : "" }}">
                        <a href="{{ route("admin.roles.index") }}">
                            <i class="fa-fw fas fa-briefcase">

                            </i>
                            <span>{{ trans('cruds.role.title') }}</span>

                        </a>
                    </li>
                    @endcan
                    @can('user_access')
                    <li class="{{ request()->is("admin/users") || request()->is("admin/users/*") ? "active" : "" }}">
                        <a href="{{ route("admin.users.index") }}">
                            <i class="fa-fw fas fa-user">

                            </i>
                            <span>Utilizadores</span>

                        </a>
                    </li>
                    @endcan
                    @can('company_access')
                    <li class="{{ request()->is("admin/companies") || request()->is("admin/companies/*") ? "active" :
                        "" }}">
                        <a href="{{ route("admin.companies.index") }}">
                            <i class="fa-fw fas fa-building">

                            </i>
                            <span>{{ trans('cruds.company.title') }}</span>

                        </a>
                    </li>
                    @if(session()->get('company_id') && session()->get('company_id') != 0)
                    <li class="{{ request()->is("admin/companies/*/conta-azul") || request()->is("admin/conta-azul/*") ? "active" : "" }}">
                        <a href="{{ route("admin.conta-azul.index", session()->get('company_id')) }}">
                            <i class="fa-fw fas fa-plug"></i>
                            <span>Conta Azul</span>
                        </a>
                    </li>
                    @endif
                    @endcan
                    @can('company_invoice_access')
                            <li class="{{ request()->is("admin/company-invoices") || request()->is("admin/company-invoices/*") ? "active" : "" }}">
                                <a href="{{ route("admin.company-invoices.index") }}">
                                    <i class="fa-fw fas fa-building">

                                    </i>
                                    <span>Faturas da empresa</span>

                                </a>
                            </li>
                        @endcan
                </ul>
            </li>
            @endcan
            @can('tvde_access')
            <li class="treeview">
                <a href="#">
                    <i class="fa-fw fas fa-globe">

                    </i>
                    <span>{{ trans('cruds.tvde.title') }}</span>
                    <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('driver_access')
                    <li class="{{ request()->is("admin/drivers") || request()->is("admin/drivers/*") ? "active" : ""
                        }}">
                        <a href="{{ route("admin.drivers.index") }}">
                            <i class="fa-fw fas fa-address-card">

                            </i>
                            <span>{{ trans('cruds.driver.title') }}</span>

                        </a>
                    </li>
                    @endcan
                    @can('tvde_config_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-cogs">

                            </i>
                            <span>{{ trans('cruds.tvdeConfig.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('card_access')
                            <li class="{{ request()->is("admin/cards") || request()->is("admin/cards/*") ? "active" :
                                "" }}">
                                <a href="{{ route("admin.cards.index") }}">
                                    <i class="fa-fw fas fa-credit-card">

                                    </i>
                                    <span>{{ trans('cruds.card.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('electric_access')
                            <li class="{{ request()->is("admin/electrics") || request()->is("admin/electrics/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.electrics.index") }}">
                                    <i class="fa-fw fas fa-bolt">

                                    </i>
                                    <span>{{ trans('cruds.electric.title') }}</span>
                                </a>
                            </li>
                            @endcan
                            @can('toll_card_access')
                            <li class="{{ request()->is("admin/toll-cards") || request()->is("admin/toll-cards/*") ? "active" : "" }}">
                                <a href="{{ route("admin.toll-cards.index") }}">
                                    <i class="fa-fw fas fa-road">
                                    </i>
                                    <span>{{ trans('cruds.tollCard.title') }}</span>
                                </a>
                            </li>
                            @endcan
                            @can('local_access')
                            <li class="{{ request()->is("admin/locals") || request()->is("admin/locals/*") ? "active" :
                                "" }}">
                                <a href="{{ route("admin.locals.index") }}">
                                    <i class="fa-fw fas fa-map-marked">

                                    </i>
                                    <span>{{ trans('cruds.local.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('state_access')
                            <li class="{{ request()->is("admin/states") || request()->is("admin/states/*") ? "active" :
                                "" }}">
                                <a href="{{ route("admin.states.index") }}">
                                    <i class="fa-fw fas fa-plug">

                                    </i>
                                    <span>{{ trans('cruds.state.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('tvde_operator_access')
                            <li class="{{ request()->is("admin/tvde-operators") || request()->
                                is("admin/tvde-operators/*") ? "active" : "" }}">
                                <a href="{{ route("admin.tvde-operators.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>{{ trans('cruds.tvdeOperator.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('contract_type_access')
                            <li class="{{ request()->is("admin/contract-types") || request()->
                                is("admin/contract-types/*") ? "active" : "" }}">
                                <a href="{{ route("admin.contract-types.index") }}">
                                    <i class="fa-fw fas fa-file-signature">

                                    </i>
                                    <span>Tipos de contrato</span>

                                </a>
                            </li>
                            @endcan
                            @can('contract_type_rank_access')
                            <li class="{{ request()->is("admin/contract-type-ranks") || request()->
                                is("admin/contract-type-ranks/*") ? "active" : "" }}">
                                <a href="{{ route("admin.contract-type-ranks.index") }}">
                                    <i class="fa-fw fas fa-file-signature">

                                    </i>
                                    <span>Escaloes do contrato</span>

                                </a>
                            </li>
                            @endcan
                            @can('contract_vat_access')
                            <li class="{{ request()->is("admin/contract-vats") || request()->
                                is("admin/contract-vats/*") ? "active" : "" }}">
                                <a href="{{ route("admin.contract-vats.index") }}">
                                    <i class="fa-fw fas fa-file-signature">

                                    </i>
                                    <span>IVA dos contratos</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('activity_management_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-cogs">

                            </i>
                            <span>{{ trans('cruds.activityManagement.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('tvde_year_access')
                            <li class="{{ request()->is("admin/tvde-years") || request()->is("admin/tvde-years/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.tvde-years.index") }}">
                                    <i class="fa-fw far fa-calendar-alt">

                                    </i>
                                    <span>{{ trans('cruds.tvdeYear.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('tvde_month_access')
                            <li class="{{ request()->is("admin/tvde-months") || request()->is("admin/tvde-months/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.tvde-months.index") }}">
                                    <i class="fa-fw far fa-calendar-alt">

                                    </i>
                                    <span>{{ trans('cruds.tvdeMonth.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('tvde_week_access')
                            <li class="{{ request()->is("admin/tvde-weeks") || request()->is("admin/tvde-weeks/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.tvde-weeks.index") }}">
                                    <i class="fa-fw far fa-calendar-alt">

                                    </i>
                                    <span>{{ trans('cruds.tvdeWeek.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('periods_of_the_year_access')
                                <li class="{{ request()->is("admin/periods-of-the-years") || request()->is("admin/periods-of-the-years/*") ? "active" : "" }}">
                                    <a href="{{ route("admin.periods-of-the-years.index") }}">
                                        <i class="fa-fw far fa-calendar"></i>
                                        <span>Periodos do ano</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('document_access')
                    <li class="{{ request()->is("admin/documents") || request()->is("admin/documents/*") ? "active" :
                        "" }}">
                        <a href="{{ route("admin.documents.index") }}">
                            <i class="fa-fw far fa-file">

                            </i>
                            <span>{{ trans('cruds.document.title') }}</span>

                        </a>
                    </li>
                    @endcan
                    @can('receipt_access')
                    <li class="{{ request()->is("admin/receipts") || request()->is("admin/receipts/*") ? "active" : ""
                        }}">
                        <a href="{{ route("admin.receipts.index") }}">
                            <i class="fa-fw fas fa-file-invoice-dollar">

                            </i>
                            <span>{{ trans('cruds.receipt.title') }}</span>
                            <span class="badge badge-danger">{{ \App\Models\Receipt::where('verified_value', NULL)->count() }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->is("admin/driver-alerts") || request()->is("admin/driver-alerts/*") ? "active" : "" }}">
                        <a href="{{ route("admin.driver-alerts.index") }}">
                            <i class="fa-fw fas fa-exclamation-triangle"></i>
                            <span>Alertas de recibos</span>
                            <span class="badge badge-danger">{{ \App\Models\DriverAlert::whereNull('resolved_at')->count() }}</span>
                        </a>
                    </li>
                    @endcan
                    @can('reimbursement_access')
                    <li class="{{ request()->is("admin/reimbursements") || request()->is("admin/reimbursements/*") ? "active" : "" }}">
                        <a href="{{ route("admin.reimbursements.index") }}">
                            <i class="fa-fw fas fa-file-invoice-dollar">

                            </i>
                            <span>{{ trans('cruds.reimbursement.title') }}</span>
                            <span class="badge badge-danger">{{ \App\Models\Reimbursement::where('verified', 0)->count() }}</span>
                        </a>
                    </li>
                    @endcan
                    @can('tvde_activity_access')
                    <li class="{{ request()->is("admin/tvde-activities") || request()->is("admin/tvde-activities/*") ?
                        "active" : "" }}">
                        <a href="{{ route("admin.tvde-activities.index") }}">
                            <i class="fa-fw fas fa-table">

                            </i>
                            <span>Atividades TVDE</span>

                        </a>
                    </li>
                    @endcan
                    @can('combustion_transaction_access')
                    <li class="{{ request()->is("admin/combustion-transactions") || request()->
                        is("admin/combustion-transactions/*") ? "active" : "" }}">
                        <a href="{{ route("admin.combustion-transactions.index") }}">
                            <i class="fa-fw fas fa-gas-pump">

                            </i>
                            <span>Abastecimentos</span>

                        </a>
                    </li>
                    @endcan
                    @can('electric_transaction_access')
                    <li class="{{ request()->is("admin/electric-transactions") || request()->
                        is("admin/electric-transactions/*") ? "active" : "" }}">
                        <a href="{{ route("admin.electric-transactions.index") }}">
                            <i class="fa-fw fas fa-bolt">

                            </i>
                            <span>Transacoes eletricas</span>

                        </a>
                    </li>
                    @endcan
                    @can('tesla_charging_access')
                            <li class="{{ request()->is("admin/tesla-chargings") || request()->is("admin/tesla-chargings/*") ? "active" : "" }}">
                                <a href="{{ route("admin.tesla-chargings.index") }}">
                                    <i class="fa-fw fas fa-bolt">

                                    </i>
                                    <span>Outros abastecimentos</span>

                                </a>
                            </li>
                        @endcan
                    @can('tesla_charging_access')
                            <li class="{{ request()->is("admin/movvi-charge") || request()->is("admin/movvi-charge/*") ? "active" : "" }}">
                                <a href="{{ route("admin.movvi-charge.index") }}">
                                    <i class="fa-fw fas fa-charging-station">

                                    </i>
                                    <span>Movvi Charge</span>

                                </a>
                            </li>
                        @endcan
                    @can('toll_payment_access')
                            <li class="{{ request()->is("admin/toll-payments") || request()->is("admin/toll-payments/*") ? "active" : "" }}">
                                <a href="{{ route("admin.toll-payments.index") }}">
                                    <i class="fa-fw fas fa-road">

                                    </i>
                                    <span>Pagamentos de portagens</span>

                                </a>
                            </li>
                        @endcan
                    @can('adjustment_access')
                    <li class="{{ request()->is("admin/adjustments") || request()->is("admin/adjustments/*") ? "active"
                        : "" }}">
                        <a href="{{ route("admin.adjustments.index") }}">
                            <i class="fa-fw fas fa-coins">

                            </i>
                            <span>{{ trans('cruds.adjustment.title') }}</span>

                        </a>
                    </li>
                    @endcan
                    @can('weekly_vehicle_expense_access')
                            <li class="{{ request()->is("admin/weekly-vehicle-expenses") || request()->is("admin/weekly-vehicle-expenses/*") ? "active" : "" }}">
                                <a href="{{ route("admin.weekly-vehicle-expenses.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>Despesas semanais da viatura</span>

                                </a>
                            </li>
                        @endcan
                        @can('car_track_access')
                        <li class="{{ request()->is("admin/car-tracks") || request()->is("admin/car-tracks/*") ? "active" : "" }}">
                            <a href="{{ route("admin.car-tracks.index") }}">
                                <i class="fa-fw fas fa-globe-africa">

                                </i>
                                <span>{{ trans('cruds.carTrack.title') }}</span>

                            </a>
                        </li>
                    @endcan
                    @can('car_hire_access')
                            <li class="{{ request()->is("admin/car-hires") || request()->is("admin/car-hires/*") ? "active" : "" }}">
                                <a href="{{ route("admin.car-hires.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>Cedência de viaturas</span>

                                </a>
                            </li>
                        @endcan
                        @can('expense_receipt_access')
                            <li class="{{ request()->is("admin/expense-receipts") || request()->is("admin/expense-receipts/*") ? "active" : "" }}">
                                <a href="{{ route("admin.expense-receipts.index") }}">
                                    <i class="fa-fw fas fa-file-invoice-dollar">

                                    </i>
                                    <span>Recibos de despesas</span>

                                </a>
                            </li>
                        @endcan
                </ul>
            </li>
            @endcan
            @can('financial_statement_access')
            <li class="{{ request()->is("admin/financial-statements") || request()->is("admin/financial-statements/*")
                ? "active" : "" }}">
                <a href="{{ route("admin.financial-statements.index") }}">
                    <i class="fa-fw fas fa-file-invoice-dollar">

                    </i>
                    <span>Relatorios financeiros</span>

                </a>
            </li>
            @endcan
            @can('company_expenses_menu_access')
                <li class="treeview">
                    <a href="#">
                        <i class="fa-fw fas fa-building">

                        </i>
                        <span>Despesas da empresa</span>
                        <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        @can('consultancy_access')
                            <li class="{{ request()->is("admin/consultancies") || request()->is("admin/consultancies/*") ? "active" : "" }}">
                                <a href="{{ route("admin.consultancies.index") }}">
                                    <i class="fa-fw fas fa-chart-line">

                                    </i>
                                    <span>{{ trans('cruds.consultancy.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('company_expense_access')
                            <li class="{{ request()->is("admin/company-expenses") || request()->is("admin/company-expenses/*") ? "active" : "" }}">
                                <a href="{{ route("admin.company-expenses.index") }}">
                                    <i class="fa-fw fas fa-euro-sign">

                                    </i>
                                    <span>Central de despesas</span>

                                </a>
                            </li>
                        @endcan
                        @can('company_park_access')
                            <li class="{{ request()->is("admin/company-parks") || request()->is("admin/company-parks/*") ? "active" : "" }}">
                                <a href="{{ route("admin.company-parks.index") }}">
                                    <i class="fa-fw fas fa-parking">

                                    </i>
                                    <span>Parque da empresa</span>

                                </a>
                            </li>
                        @endcan
                        @can('weekly_expense_report_access')
                            <li class="{{ request()->is("admin/weekly-expense-reports") || request()->is("admin/weekly-expense-reports/*") ? "active" : "" }}">
                                <a href="/admin/weekly-expense-reports">
                                    <i class="fa-fw fas fa-file-pdf">

                                    </i>
                                    <span>Relatorio semanal da empresa</span>

                                </a>
                            </li>
                        @endcan
                        @can('company_report_access')
                            <li class="{{ request()->is("admin/company-reports") || request()->is("admin/company-reports/*") ? "active" : "" }}">
                                <a href="{{ route("admin.company-reports.index") }}">
                                    <i class="fa-fw fas fa-file-contract">

                                    </i>
                                    <span>Relatorio semanal</span>

                                </a>
                            </li>
                        @endcan
                        @can('company_report_access')
                            <li class="{{ request()->is("admin/company-reports-history") || request()->is("admin/company-reports-history/*") ? "active" : "" }}">
                                <a href="{{ route("admin.company-reports-history.index") }}">
                                    <i class="fa-fw fas fa-file-contract">

                                    </i>
                                    <span>Historico de relatorios da empresa</span>

                                </a>
                            </li>
                        @endcan
                        @can('company_report_access')
                            <li class="{{ request()->is("admin/driver-report-all-weeks") || request()->is("admin/driver-report-all-weeks/*") ? "active" : "" }}">
                                <a href="{{ route("admin.company-reports.driver-report-all-weeks") }}">
                                    <i class="fa-fw fas fa-file-contract">

                                    </i>
                                    <span>Motorista - todas as semanas</span>

                                </a>
                            </li>
                        @endcan
                        @can('current_account_access')
                            <li class="{{ request()->is("admin/current-accounts") || request()->is("admin/current-accounts/*") ? "active" : "" }}">
                                <a href="{{ route("admin.current-accounts.index") }}">
                                    <i class="fa-fw fas fa-table">

                                    </i>
                                    <span>Conta corrente</span>

                                </a>
                            </li>
                        @endcan
                        @can('drivers_balance_access')
                            <li class="{{ request()->is("admin/drivers-balances") || request()->is("admin/drivers-balances/*") ? "active" : "" }}">
                                <a href="{{ route("admin.drivers-balances.index") }}">
                                    <i class="fa-fw fas fa-hand-holding-usd">

                                    </i>
                                    <span>Saldos dos motoristas</span>

                                </a>
                            </li>
                        @endcan
                        @can('company_data_access')
                            <li class="{{ request()->is("admin/company-datas") || request()->is("admin/company-datas/*") ? "active" : "" }}">
                                <a href="{{ route("admin.company-datas.index") }}">
                                    <i class="fa-fw fas fa-database">

                                    </i>
                                    <span>Dados da empresa</span>

                                </a>
                            </li>
                        @endcan
                        @can('drivers_payment_access')
                            <li class="{{ request()->is("admin/drivers-payments") || request()->is("admin/drivers-payments/*") ? "active" : "" }}">
                                <a href="{{ route("admin.drivers-payments.index") }}">
                                    <i class="fa-fw fas fa-euro-sign">

                                    </i>
                                    <span>Pagamentos a motoristas</span>

                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcan
            @can('my_document_access')
            <li class="{{ request()->is("admin/my-documents") || request()->is("admin/my-documents/*") ? "active" : ""
                }}">
                <a href="{{ route("admin.my-documents.index") }}">
                    <i class="fa-fw far fa-file">

                    </i>
                    <span>{{ trans('cruds.myDocument.title') }}</span>

                </a>
            </li>
            @endcan
            @can('my_receipt_access')
            <li class="{{ request()->is("admin/my-receipts") || request()->is("admin/my-receipts/*") ? "active" : ""
                }}">
                <a href="{{ route("admin.my-receipts.index") }}">
                    <i class="fa-fw fas fa-file-invoice-dollar">

                    </i>
                    <span>{{ trans('cruds.myReceipt.title') }}</span>

                </a>
            </li>
            @endcan
            <li class="{{ request()->is("admin/driver-documents") || request()->is("admin/driver-documents/*") ? "active" : "" }}">
                <a href="{{ route("admin.driver-documents.index") }}">
                    <i class="fa-fw fas fa-folder-open"></i>
                    <span>Documentos do motorista</span>
                </a>
            </li>
            @can('user_alert_access')
            <li class="{{ request()->is("admin/user-alerts") || request()->is("admin/user-alerts/*") ? "active" : ""
                }}">
                <a href="{{ route("admin.user-alerts.index") }}">
                    <i class="fa-fw fas fa-bell">

                    </i>
                    <span>{{ trans('cruds.userAlert.title') }}</span>

                </a>
            </li>
            @endcan
            @can('newsletter_access')
            <li class="{{ request()->is("admin/newsletters") || request()->is("admin/newsletters/*") ? "active" : ""
                }}">
                <a href="{{ route("admin.newsletters.index") }}">
                    <i class="fa-fw far fa-newspaper">

                    </i>
                    <span>{{ trans('cruds.newsletter.title') }}</span>

                </a>
            </li>
            @endcan
            @can('company_document_access')
            <li class="{{ request()->is("admin/company-documents") || request()->is("admin/company-documents/*") ?
                "active" : "" }}">
                <a href="{{ route("admin.company-documents.index") }}">
                    <i class="fa-fw fas fa-building">

                    </i>
                    <span>{{ trans('cruds.companyDocument.title') }}</span>

                </a>
            </li>
            @endcan
            @can('website_access')
            <li class="treeview">
                <a href="#">
                    <i class="fa-fw fas fa-globe">

                    </i>
                    <span>{{ trans('cruds.website.title') }}</span>
                    <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    <li class="{{ request()->is("admin/menu-links") || request()->is("admin/menu-links/*") ? "active" : "" }}">
                        <a href="{{ route("admin.menu-links.index") }}">
                            <i class="fa-fw fas fa-link">

                            </i>
                            <span>Menus</span>

                        </a>
                    </li>
                    @can('home_page_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-home">

                            </i>
                            <span>Pagina inicial</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('hero_banner_access')
                            <li class="{{ request()->is("admin/hero-banners") || request()->is("admin/hero-banners/*")
                                ? "active" : "" }}">
                                <a href="{{ route("admin.hero-banners.index") }}">
                                    <i class="fa-fw fas fa-image">

                                    </i>
                                    <span>Banner principal</span>

                                </a>
                            </li>
                            @endcan
                            @can('home_info_access')
                            <li class="{{ request()->is("admin/home-infos") || request()->is("admin/home-infos/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.home-infos.index") }}">
                                    <i class="fa-fw fas fa-info">

                                    </i>
                                    <span>{{ trans('cruds.homeInfo.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('activity_access')
                            <li class="{{ request()->is("admin/activities") || request()->is("admin/activities/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.activities.index") }}">
                                    <i class="fa-fw fas fa-boxes">

                                    </i>
                                    <span>{{ trans('cruds.activity.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('testimonial_access')
                            <li class="{{ request()->is("admin/testimonials") || request()->is("admin/testimonials/*")
                                ? "active" : "" }}">
                                <a href="{{ route("admin.testimonials.index") }}">
                                    <i class="fa-fw fas fa-users">

                                    </i>
                                    <span>Testemunhos</span>

                                </a>
                            </li>
                            @endcan
                            @can('news_article_access')
                            <li class="{{ request()->is("admin/news-articles") || request()->is("admin/news-articles/*") ? "active" : "" }}">
                                <a href="{{ route("admin.news-articles.index") }}">
                                    <i class="fa-fw far fa-newspaper">

                                    </i>
                                    <span>{{ trans('cruds.newsArticle.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('faq_management_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-question">

                            </i>
                            <span>{{ trans('cruds.faqManagement.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('faq_category_access')
                            <li class="{{ request()->is("admin/faq-categories") || request()->
                                is("admin/faq-categories/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.faq-categories.index") }}">
                                    <i class="fa-fw fas fa-briefcase">

                                    </i>
                                    <span>{{ trans('cruds.faqCategory.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('faq_question_access')
                            <li class="{{ request()->is("admin/faq-questions") || request()->
                                is("admin/faq-questions/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.faq-questions.index") }}">
                                    <i class="fa-fw fas fa-question">

                                    </i>
                                    <span>{{ trans('cruds.faqQuestion.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('car_rental_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-car">

                            </i>
                            <span>{{ trans('cruds.carRental.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('car_access')
                            <li class="{{ request()->is("admin/cars") || request()->is("admin/cars/*") ? "active" : ""
                                }}">
                                <a href="{{ route("admin.cars.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>{{ trans('cruds.car.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('car_rental_contact_request_access')
                            <li class="{{ request()->is("admin/car-rental-contact-requests") || request()->
                                is("admin/car-rental-contact-requests/*") ? "active" : "" }}">
                                <a href="{{ route("admin.car-rental-contact-requests.index") }}">
                                    <i class="fa-fw fas fa-envelope">

                                    </i>
                                    <span>{{ trans('cruds.carRentalContactRequest.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('page_menu_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-sitemap">

                            </i>
                            <span>{{ trans('cruds.pageMenu.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('page_access')
                            <li class="{{ request()->is("admin/pages") || request()->is("admin/pages/*") ? "active" :
                                "" }}">
                                <a href="{{ route("admin.pages.index") }}">
                                    <i class="fa-fw fas fa-sitemap">

                                    </i>
                                    <span>{{ trans('cruds.page.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('page_form_access')
                            <li class="{{ request()->is("admin/page-forms") || request()->is("admin/page-forms/*") ?
                                "active" :
                                "" }}">
                                <a href="{{ route("admin.page-forms.index") }}">
                                    <i class="fa-fw fas fa-address-book">

                                    </i>
                                    <span>{{ trans('cruds.pageForm.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('menu_own_car_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-car">

                            </i>
                            <span>{{ trans('cruds.menuOwnCar.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('own_car_access')
                            <li class="{{ request()->is("admin/own-cars") || request()->is("admin/own-cars/*") ?
                                "active" : ""
                                }}">
                                <a href="{{ route("admin.own-cars.index") }}">
                                    <i class="fa-fw fas fa-address-card">

                                    </i>
                                    <span>{{ trans('cruds.ownCar.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('own_car_form_access')
                            <li class="{{ request()->is("admin/own-car-forms") || request()->
                                is("admin/own-car-forms/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.own-car-forms.index") }}">
                                    <i class="fa-fw fas fa-address-book">

                                    </i>
                                    <span>{{ trans('cruds.ownCarForm.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('menu_stand_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-car">

                            </i>
                            <span>{{ trans('cruds.menuStand.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('stand_item_access')
                            <li class="treeview">
                                <a href="#">
                                    <i class="fa-fw fas fa-circle">

                                    </i>
                                    <span>{{ trans('cruds.standItem.title') }}</span>
                                    <span class="pull-right-container"><i
                                            class="fa fa-fw fa-angle-left pull-right"></i></span>
                                </a>
                                <ul class="treeview-menu">
                                    @can('fuel_access')
                                    <li class="{{ request()->is("admin/fuels") || request()->is("admin/fuels/*") ?
                                        "active" :
                                        "" }}">
                                        <a href="{{ route("admin.fuels.index") }}">
                                            <i class="fa-fw fas fa-circle">

                                            </i>
                                            <span>{{ trans('cruds.fuel.title') }}</span>

                                        </a>
                                    </li>
                                    @endcan
                                    @can('month_access')
                                    <li class="{{ request()->is("admin/years") || request()->is("admin/years/*") ? "active" : "" }}">
                                        <a href="{{ route("admin.years.index") }}">
                                            <i class="fa-fw fas fa-circle">

                                            </i>
                                            <span>{{ trans('cruds.year.title') }}</span>

                                        </a>
                                    </li>
                                    @endcan
                                    @can('origin_access')
                                    <li class="{{ request()->is("admin/origins") || request()->is("admin/origins/*") ?
                                        "active"
                                        : "" }}">
                                        <a href="{{ route("admin.origins.index") }}">
                                            <i class="fa-fw fas fa-circle">

                                            </i>
                                            <span>{{ trans('cruds.origin.title') }}</span>

                                        </a>
                                    </li>
                                    @endcan
                                    @can('status_access')
                                    <li class="{{ request()->is("admin/statuses") || request()->is("admin/statuses/*")
                                        ?
                                        "active" : "" }}">
                                        <a href="{{ route("admin.statuses.index") }}">
                                            <i class="fa-fw fas fa-circle">

                                            </i>
                                            <span>{{ trans('cruds.status.title') }}</span>

                                        </a>
                                    </li>
                                    @endcan
                                    @can('brand_access')
                                    <li class="{{ request()->is("admin/brands") || request()->is("admin/brands/*") ?
                                        "active" :
                                        "" }}">
                                        <a href="{{ route("admin.brands.index") }}">
                                            <i class="fa-fw fas fa-circle">

                                            </i>
                                            <span>{{ trans('cruds.brand.title') }}</span>

                                        </a>
                                    </li>
                                    @endcan
                                    @can('car_model_access')
                                    <li class="{{ request()->is("admin/car-models") || request()->
                                        is("admin/car-models/*") ?
                                        "active" : "" }}">
                                        <a href="{{ route("admin.car-models.index") }}">
                                            <i class="fa-fw fas fa-circle">

                                            </i>
                                            <span>{{ trans('cruds.carModel.title') }}</span>

                                        </a>
                                    </li>
                                    @endcan
                                </ul>
                            </li>
                            @endcan
                            @can('stand_car_access')
                            <li class="{{ request()->is("admin/stand-cars") || request()->is("admin/stand-cars/*") ?
                                "active" :
                                "" }}">
                                <a href="{{ route("admin.stand-cars.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>{{ trans('cruds.standCar.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('stand_car_form_access')
                            <li class="{{ request()->is("admin/stand-car-forms") || request()->
                                is("admin/stand-car-forms/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.stand-car-forms.index") }}">
                                    <i class="fa-fw fas fa-address-book">

                                    </i>
                                    <span>{{ trans('cruds.standCarForm.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('menu_courier_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-bicycle">

                            </i>
                            <span>{{ trans('cruds.menuCourier.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('courier_access')
                            <li class="{{ request()->is("admin/couriers") || request()->is("admin/couriers/*") ?
                                "active" : ""
                                }}">
                                <a href="{{ route("admin.couriers.index") }}">
                                    <i class="fa-fw fas fa-motorcycle">

                                    </i>
                                    <span>{{ trans('cruds.courier.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('courier_form_access')
                            <li class="{{ request()->is("admin/courier-forms") || request()->
                                is("admin/courier-forms/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.courier-forms.index") }}">
                                    <i class="fa-fw fas fa-address-book">

                                    </i>
                                    <span>{{ trans('cruds.courierForm.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('menu_training_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-chalkboard-teacher">

                            </i>
                            <span>{{ trans('cruds.menuTraining.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('training_access')
                            <li class="{{ request()->is("admin/trainings") || request()->is("admin/trainings/*") ?
                                "active" :
                                "" }}">
                                <a href="{{ route("admin.trainings.index") }}">
                                    <i class="fa-fw fas fa-chalkboard-teacher">

                                    </i>
                                    <span>{{ trans('cruds.training.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('training_form_access')
                            <li class="{{ request()->is("admin/training-forms") || request()->
                                is("admin/training-forms/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.training-forms.index") }}">
                                    <i class="fa-fw fas fa-address-book">

                                    </i>
                                    <span>{{ trans('cruds.trainingForm.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('product_management_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-shopping-cart">

                            </i>
                            <span>{{ trans('cruds.productManagement.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('product_category_access')
                            <li class="{{ request()->is("admin/product-categories") || request()->
                                is("admin/product-categories/*") ? "active" : "" }}">
                                <a href="{{ route("admin.product-categories.index") }}">
                                    <i class="fa-fw fas fa-folder">

                                    </i>
                                    <span>Categorias</span>

                                </a>
                            </li>
                            @endcan
                            @can('product_tag_access')
                            <li class="{{ request()->is("admin/product-tags") || request()->is("admin/product-tags/*")
                                ?
                                "active" : "" }}">
                                <a href="{{ route("admin.product-tags.index") }}">
                                    <i class="fa-fw fas fa-folder">

                                    </i>
                                    <span>{{ trans('cruds.productTag.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('product_access')
                            <li class="{{ request()->is("admin/products") || request()->is("admin/products/*") ?
                                "active" : ""
                                }}">
                                <a href="{{ route("admin.products.index") }}">
                                    <i class="fa-fw fas fa-shopping-cart">

                                    </i>
                                    <span>Produtos</span>

                                </a>
                            </li>
                            @endcan
                            @can('product_form_access')
                            <li class="{{ request()->is("admin/product-forms") || request()->
                                is("admin/product-forms/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.product-forms.index") }}">
                                    <i class="fa-fw fas fa-address-book">

                                    </i>
                                    <span>{{ trans('cruds.productForm.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('menu_tranfer_tour_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-bus-alt">

                            </i>
                            <span>{{ trans('cruds.menuTranferTour.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('transfer_tour_access')
                            <li class="{{ request()->is("admin/transfer-tours") || request()->
                                is("admin/transfer-tours/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.transfer-tours.index") }}">
                                    <i class="fa-fw fas fa-shopping-cart">

                                    </i>
                                    <span>{{ trans('cruds.transferTour.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('transfer_form_access')
                            <li class="{{ request()->is("admin/transfer-forms") || request()->
                                is("admin/transfer-forms/*") ?
                                "active" : "" }}">
                                <a href="{{ route("admin.transfer-forms.index") }}">
                                    <i class="fa-fw fas fa-address-book">

                                    </i>
                                    <span>{{ trans('cruds.transferForm.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('menu_consulting_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-user-tie">

                            </i>
                            <span>{{ trans('cruds.menuConsulting.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('consulting_access')
                            <li class="{{ request()->is("admin/consultings") || request()->is("admin/consultings/*") ?
                                "active"
                                : "" }}">
                                <a href="{{ route("admin.consultings.index") }}">
                                    <i class="fa-fw fas fa-user-tie">

                                    </i>
                                    <span>Consultadoria</span>

                                </a>
                            </li>
                            @endcan
                            @can('consulting_form_access')
                            <li class="{{ request()->is("admin/consulting-forms") || request()->
                                is("admin/consulting-forms/*")
                                ? "active" : "" }}">
                                <a href="{{ route("admin.consulting-forms.index") }}">
                                    <i class="fa-fw fas fa-address-book">

                                    </i>
                                    <span>{{ trans('cruds.consultingForm.title') }}</span>

                                </a>
                            </li>
                            @endcan

                        </ul>
                    </li>
                    @endcan
                    @can('legal_access')
                    <li class="{{ request()->is("admin/legals") || request()->is("admin/legals/*") ? "active" : "" }}">
                        <a href="{{ route("admin.legals.index") }}">
                            <i class="fa-fw fas fa-balance-scale">

                            </i>
                            <span>{{ trans('cruds.legal.title') }}</span>

                        </a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcan
            @can('contracts_menu_access')
            <li class="treeview">
                <a href="#">
                    <i class="fa-fw fas fa-file-signature">

                    </i>
                    <span>{{ trans('cruds.contractsMenu.title') }}</span>
                    <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('statement_of_responsibility_access')
                    <li class="{{ request()->is("admin/statement-of-responsibilities") || request()->
                        is("admin/statement-of-responsibilities/*") ? "active" : "" }}">
                        <a href="{{ route("admin.statement-of-responsibilities.index") }}">
                            <i class="fa-fw fas fa-signature">

                            </i>
                            <span>{{ trans('cruds.statementOfResponsibility.title') }}</span>

                        </a>
                    </li>
                    @endcan
                    @can('contract_access')
                    <li class="{{ request()->is("admin/contracts") || request()->is("admin/contracts/*") ? "active" :
                        "" }}">
                        <a href="{{ route("admin.contracts.index") }}">
                            <i class="fa-fw fas fa-signature">

                            </i>
                            <span>{{ trans('cruds.contract.title') }}</span>

                        </a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcan
            @can('admin_statement_responsibility_access')
            <li class="{{ request()->is("admin/admin-statement-responsibilities") || request()->
                is("admin/admin-statement-responsibilities/*") ? "active" : "" }}">
                <a href="{{ route("admin.admin-statement-responsibilities.index") }}">
                    <i class="fa-fw fas fa-signature">

                    </i>
                    <span>{{ trans('cruds.adminStatementResponsibility.title') }}</span>

                </a>
            </li>
            @endcan
            @can('admin_contract_access')
            <li class="{{ request()->is("admin/admin-contracts") || request()->is("admin/admin-contracts/*") ? "active"
                : "" }}">
                <a href="{{ route("admin.admin-contracts.index") }}">
                    <i class="fa-fw fas fa-signature">

                    </i>
                    <span>{{ trans('cruds.adminContract.title') }}</span>

                </a>
            </li>
            @endcan
            @can('vehicle_access')
            <li class="treeview">
                <a href="#">
                    <i class="fa-fw fas fa-car">

                    </i>
                    <span>{{ trans('cruds.vehicle.title') }}</span>
                    <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('vehicle_setting_access')
                    <li class="treeview">
                        <a href="#">
                            <i class="fa-fw fas fa-cogs">

                            </i>
                            <span>{{ trans('cruds.vehicleSetting.title') }}</span>
                            <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('vehicle_brand_access')
                            <li class="{{ request()->is("admin/vehicle-brands") || request()->
                                is("admin/vehicle-brands/*") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-brands.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>{{ trans('cruds.vehicleBrand.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('vehicle_model_access')
                            <li class="{{ request()->is("admin/vehicle-models") || request()->
                                is("admin/vehicle-models/*") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-models.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>{{ trans('cruds.vehicleModel.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('vehicle_event_type_access')
                            <li class="{{ request()->is("admin/vehicle-event-types") || request()->
                                is("admin/vehicle-event-types/*") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-event-types.index") }}">
                                    <i class="fa-fw fas fa-calendar">

                                    </i>
                                    <span>{{ trans('cruds.vehicleEventType.title') }}</span>

                                </a>
                            </li>
                            @endcan
                            @can('vehicle_event_warning_time_access')
                            <li class="{{ request()->is("admin/vehicle-event-warning-times") || request()->
                                is("admin/vehicle-event-warning-times/*") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-event-warning-times.index") }}">
                                    <i class="fa-fw fas fa-stopwatch">

                                    </i>
                                    <span>{{ trans('cruds.vehicleEventWarningTime.title') }}</span>

                                </a>
                            </li>
                            @endcan
                        </ul>
                    </li>
                    @endcan
                    @can('vehicle_event_access')
                    <li class="{{ request()->is("admin/vehicle-events") || request()->is("admin/vehicle-events/*") ?
                        "active" : "" }}">
                        <a href="{{ route("admin.vehicle-events.index") }}">
                            <i class="fa-fw fas fa-calendar">

                            </i>
                            <span>{{ trans('cruds.vehicleEvent.title') }}</span>

                        </a>
                    </li>
                    @endcan
                    @can('vehicle_item_access')
                    <li class="{{ request()->is("admin/vehicle-items") || request()->is("admin/vehicle-items/*") ?
                        "active" : "" }}">
                        <a href="{{ route("admin.vehicle-items.index") }}">
                            <i class="fa-fw fas fa-car">

                            </i>
                            <span>{{ trans('cruds.vehicleItem.title') }}</span>

                        </a>
                    </li>
                    @endcan
                    @can('vehicle_expense_access')
                            <li class="{{ request()->is("admin/vehicle-expenses") || request()->is("admin/vehicle-expenses/*") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-expenses.index") }}">
                                    <i class="fa-fw fas fa-euro-sign">

                                    </i>
                                    <span>Despesas da viatura</span>

                                </a>
                            </li>
                        @endcan
                        @can('vehicle_profitability_access')
                            <li class="{{ request()->is("admin/vehicle-profitabilities") || request()->is("admin/vehicle-profitabilities/*") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-profitabilities.index") }}">
                                    <i class="fa-fw fas fa-chart-area">

                                    </i>
                                    <span>Rentabilidade da viatura</span>

                                </a>
                            </li>
                        @endcan
                        @can('vehicle_usage_access')
                            <li class="{{ request()->is("admin/vehicle-usages") || request()->is("admin/vehicle-usages/*") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-usages.index") }}">
                                    <i class="fa-fw fas fa-calendar-plus">

                                    </i>
                                    <span>Utilizacao da viatura</span>

                                </a>
                            </li>
                        @endcan
                        @can('expense_reimbursement_access')
                            <li class="{{ request()->is("admin/expense-reimbursements") || request()->is("admin/expense-reimbursements/*") ? "active" : "" }}">
                                <a href="{{ route("admin.expense-reimbursements.index") }}">
                                    <i class="fa-fw fas fa-hand-holding-usd">

                                    </i>
                                    <span>Reembolsos de despesas</span>

                                </a>
                            </li>
                        @endcan
                        @can('vehicle_earning_access')
                            <li class="{{ request()->is("admin/vehicle-earnings") || request()->is("admin/vehicle-earnings/*") ? "active" : "" }}">
                                <a href="{{ route("admin.vehicle-earnings.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>Receitas da viatura</span>

                                </a>
                            </li>
                        @endcan
                        @if(auth()->check() && (auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Gestor') || auth()->user()->hasRole('Driver')))
                            <li class="{{ request()->is("admin/inspections") || request()->is("admin/inspections/*") ? "active" : "" }}">
                                <a href="{{ route("admin.inspections.index") }}">
                                    <i class="fa-fw fas fa-clipboard">

                                    </i>
                                    <span>Inspeções</span>

                                </a>
                            </li>
                        @endif
                        @if(auth()->check() && (auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Gestor')))
                            <li class="{{ request()->is("admin/weekly-vehicle-evaluations") || request()->is("admin/weekly-vehicle-evaluations/*") ? "active" : "" }}">
                                <a href="{{ route("admin.weekly-vehicle-evaluations.index") }}">
                                    <i class="fa-fw fas fa-clipboard-list"></i>
                                    <span>Avaliações semanais</span>
                                </a>
                            </li>
                        @endif
                    <li class="{{ request()->is("admin/system-calendar") || request()->is("admin/system-calendar/*") ?
                        "active"
                        : "" }}">
                        <a href="{{ route("admin.systemCalendar") }}">
                            <i class="fas fa-fw fa-calendar">

                            </i>
                            <span>{{ trans('global.systemCalendar') }}</span>
                        </a>
                    </li>
                </ul>
            </li>
            @endcan
            @can('form_access')
                <li class="treeview">
                    <a href="#">
                        <i class="fa-fw fas fa-keyboard">

                        </i>
                        <span>Formularios</span>
                        <span class="pull-right-container"><i class="fa fa-fw fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        @can('form_name_access')
                            <li class="{{ request()->is("admin/form-names") || request()->is("admin/form-names/*") ? "active" : "" }}">
                                <a href="{{ route("admin.form-names.index") }}">
                                    <i class="fa-fw fas fa-keyboard">

                                    </i>
                                    <span>Nome do formulario</span>

                                </a>
                            </li>
                        @endcan
                        @can('form_input_access')
                            <li class="{{ request()->is("admin/form-inputs") || request()->is("admin/form-inputs/*") ? "active" : "" }}">
                                <a href="{{ route("admin.form-inputs.index") }}">
                                    <i class="fa-fw fas fa-keyboard">

                                    </i>
                                    <span>Campo do formulario</span>

                                </a>
                            </li>
                        @endcan
                        @can('form_data_access')
                            <li class="{{ request()->is("admin/form-datas") || request()->is("admin/form-datas/*") ? "active" : "" }}">
                                <a href="{{ route("admin.form-datas.index") }}">
                                    <i class="fa-fw fas fa-database">

                                    </i>
                                    <span>Dados do formulario</span>

                                </a>
                            </li>
                        @endcan
                        @can('form_assembly_access')
                            <li class="{{ request()->is("admin/form-assemblies") || request()->is("admin/form-assemblies/*") ? "active" : "" }}">
                                <a href="{{ route("admin.form-assemblies.index") }}">
                                    <i class="fa-fw fas fa-keyboard">

                                    </i>
                                    <span>Montagem de formulario</span>

                                </a>
                            </li>
                        @endcan
                        @can('form_communication_access')
                            <li class="{{ request()->is("admin/form-communications") || request()->is("admin/form-communications/*") ? "active" : "" }}">
                                <a href="{{ route("admin.form-communications.index") }}">
                                    <i class="fa-fw fas fa-keyboard">

                                    </i>
                                    <span>Comunicacao de formularios</span>

                                </a>
                            </li>
                        @endcan
                        @can('registo_entrada_veiculo_access')
                            <li class="{{ request()->is("admin/registo-entrada-veiculos") || request()->is("admin/registo-entrada-veiculos/*") ? "active" : "" }}">
                                <a href="{{ route("admin.registo-entrada-veiculos.index") }}">
                                    <i class="fa-fw fas fa-car">

                                    </i>
                                    <span>{{ trans('cruds.registoEntradaVeiculo.title') }}</span>

                                </a>
                            </li>
                        @endcan
                        @can('recruitment_form_access')
                            <li class="{{ request()->is("admin/recruitment-forms") || request()->is("admin/recruitment-forms/*") ? "active" : "" }}">
                                <a href="{{ route("admin.recruitment-forms.index") }}">
                                    <i class="fa-fw fas fa-users">

                                    </i>
                                    <span>Formulario de recrutamento</span>

                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcan
            @if (auth()->user()->hasRole('Empresas Associadas'))
            <li class="{{ request()->is("admin/company-dashboard") ? "active" : "" }}">
                <a href="/admin/company-dashboard">
                    <i class="fa-fw fas fa-file-contract"></i>
                    <span>Relatorios</span>
                </a>
            </li>
            @endif
            @php
                $ticketAttentionCount = 0;
                if (\Illuminate\Support\Facades\Schema::hasTable('support_tickets')) {
                    $ticketQuery = \App\Models\SupportTicket::query();
                    if ((auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Gestor')) && ! auth()->user()->company()->exists()) {
                        $ticketQuery->where('status', \App\Models\SupportTicket::STATUS_AWAITING_TECHNICAL);
                    } else {
                        $ticketCompanyId = optional(auth()->user()->company)->id
                            ?: auth()->user()->driver()->whereNotNull('company_id')->value('company_id');
                        $ticketQuery->where('company_id', $ticketCompanyId);
                        if (auth()->user()->hasRole('Driver') || (! auth()->user()->company()->exists() && auth()->user()->driver()->exists())) {
                            $ticketQuery->where('status', \App\Models\SupportTicket::STATUS_AWAITING_CUSTOMER)
                                ->where('opened_by', auth()->id());
                        } else {
                            $ticketQuery->where(function ($query) use ($ticketCompanyId) {
                                $query->where('status', \App\Models\SupportTicket::STATUS_AWAITING_CUSTOMER)
                                    ->orWhere(function ($query) use ($ticketCompanyId) {
                                        $query->where('status', \App\Models\SupportTicket::STATUS_AWAITING_TECHNICAL)
                                            ->whereHas('opener.driver', fn ($driver) => $driver->where('company_id', $ticketCompanyId));
                                    });
                            });
                        }
                    }
                    $ticketAttentionCount = $ticketQuery->count();
                }
            @endphp
            <li class="{{ request()->is('admin/support-tickets') || request()->is('admin/support-tickets/*') ? 'active' : '' }}">
                <a href="{{ route('admin.support-tickets.index') }}">
                    <i class="fa-fw fa fa-life-ring"></i>
                    <span>Suporte técnico</span>
                    @if($ticketAttentionCount > 0)<span class="pull-right-container"><small class="label pull-right bg-yellow">{{ $ticketAttentionCount }}</small></span>@endif
                </a>
            </li>
            @if(auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Gestor'))
            <li class="{{ request()->is('admin/driver-referrals') || request()->is('admin/driver-referrals/*') ? 'active' : '' }}">
                <a href="{{ route('admin.driver-referrals.index') }}">
                    <i class="fa-fw fas fa-gift"></i>
                    <span>Indique e Ganhe</span>
                </a>
            </li>
            @endif
            @php($unread = \App\Models\QaTopic::unreadCount())
            <li class="{{ request()->is("admin/messenger") || request()->is("admin/messenger/*") ? "active" : "" }}">
                <a href="{{ route("admin.messenger.index") }}">
                    <i class="fa-fw fa fa-envelope">

                    </i>
                    <span>{{ trans('global.messages') }}</span>
                    @if($unread > 0)
                    <strong>( {{ $unread }} )</strong>
                    @endif

                </a>
            </li>
            @if(file_exists(app_path('Http/Controllers/Auth/ChangePasswordController.php')))
            @can('profile_password_edit')
            <li class="{{ request()->is('profile/password') || request()->is('profile/password/*') ? 'active' : '' }}">
                <a href="{{ route('profile.password.edit') }}">
                    <i class="fa-fw fas fa-key">
                    </i>
                    {{ trans('global.change_password') }}
                </a>
            </li>
            @endcan
            @endif
            <li>
                <a href="#" onclick="event.preventDefault(); document.getElementById('logoutform').submit();">
                    <i class="fas fa-fw fa-sign-out-alt">

                    </i>
                    {{ trans('global.logout') }}
                </a>
            </li>
        </ul>
    </section>
</aside>
