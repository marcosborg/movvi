<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\CompanyReportController;
use App\Models\Driver;
use PHPUnit\Framework\TestCase;

class CompanyReportPresentationTest extends TestCase
{
    public function test_company_reports_present_vat_without_receipt_difference_checks(): void
    {
        foreach ([
            'index.blade.php',
            'pdf.blade.php',
            'excel.blade.php',
            'history.blade.php',
            'historyPdf.blade.php',
            'historyExcel.blade.php',
        ] as $view) {
            $contents = file_get_contents(__DIR__.'/../../resources/views/admin/companyReports/'.$view);

            $this->assertStringContainsString('Taxa 6%', $contents, $view);
            if (str_starts_with($view, 'history')) {
                $this->assertStringContainsString('NIF', $contents, $view);
            } else {
                $this->assertStringNotContainsString('NIF</th>', $contents, $view);
                $this->assertStringContainsString('IVA do recibo', $contents, $view);
                $this->assertStringContainsString('A transferir com IVA', $contents, $view);
                preg_match('/<thead>\s*<tr>\s*<th[^>]*>Condutor<\/th>(.*?)<\/thead>/s', $contents, $header);
                preg_match('/<tfoot>(.*?)<\/tfoot>/s', $contents, $footer);
                $this->assertSame(substr_count($header[0], '<th') - 1, substr_count($footer[1], '<th'), $view);
            }
            $this->assertStringNotContainsString('Divergente', $contents, $view);
        }
    }

    public function test_weekly_statement_excludes_inactive_drivers_even_with_financial_history(): void
    {
        $controller = new class extends CompanyReportController {
            public function displayedDrivers(array $drivers)
            {
                return $this->weeklyStatementDrivers($drivers)->pluck('name')->values()->all();
            }
        };

        $active = new Driver(['name' => 'Ativo', 'state_id' => 1]);
        $empty = new Driver(['name' => 'Inativo sem movimentos', 'state_id' => 2]);
        $balance = new Driver(['name' => 'Inativo com saldo', 'state_id' => 2]);
        $balance->new_balance = -10;
        $closed = new Driver(['name' => 'Inativo com extrato', 'state_id' => 2]);
        $closed->current_account = true;
        $gross = new Driver(['name' => 'Inativo com ganhos', 'state_id' => 2]);
        $gross->earnings = collect(['uber' => collect(['uber_gross' => 25.0])]);

        $this->assertSame(
            ['Ativo'],
            $controller->displayedDrivers([$active, $empty, $balance, $closed, $gross])
        );
    }

    public function test_import_reconciliation_is_compact_and_details_are_collapsed(): void
    {
        $contents = file_get_contents(__DIR__.'/../../resources/views/admin/companyReports/index.blade.php');

        $this->assertStringContainsString('Motoristas reconhecidos', $contents);
        $this->assertStringContainsString('class="collapse"', $contents);
        $this->assertStringNotContainsString('<h4 style="margin-top:0;">Reconciliação da importação</h4>', $contents);
    }

    public function test_metric_sorting_defaults_to_best_results_first(): void
    {
        $contents = file_get_contents(__DIR__.'/../../resources/views/admin/companyReports/index.blade.php');

        $this->assertStringContainsString('Melhor faturação', $contents);
        $this->assertStringContainsString('Melhor euro/km', $contents);
        $this->assertStringContainsString("sortDirectionFilter.value = sortByFilter.value === 'name' ? 'asc' : 'desc'", $contents);
        $this->assertStringContainsString("addEventListener('change', () => updateSortParams(true))", $contents);
    }

    public function test_driver_and_vehicle_lists_can_load_all_rows_for_export(): void
    {
        foreach (['drivers/index.blade.php', 'vehicleItems/index.blade.php'] as $view) {
            $contents = file_get_contents(__DIR__.'/../../resources/views/admin/'.$view);

            $this->assertStringContainsString("lengthMenu: [[100, 250, 500, -1], [100, 250, 500, 'Todos']]", $contents, $view);
        }
    }
}
