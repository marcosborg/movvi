<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\V1\MobileController;
use App\Models\ContractVat;
use App\Models\Driver;
use App\Models\DriversBalance;
use App\Models\Receipt;
use ReflectionMethod;
use Tests\TestCase;

class MobileBalanceSerializationTest extends TestCase
{
    public function test_cleared_balance_does_not_expose_a_tax_only_receipt_value(): void
    {
        $result = $this->serializeBalance(209.32, 0.0, receiptVatRate: 23);

        $this->assertSame(0.0, $result['vat']);
        $this->assertSame(0.0, $result['final']);
    }

    public function test_contract_vat_does_not_increase_a_receipt_without_a_payment_rate(): void
    {
        $result = $this->serializeBalance(240.81, 260.16);

        $this->assertSame(0.0, $result['vat']);
        $this->assertSame(260.16, $result['final']);
    }

    public function test_pending_receipt_vat_uses_the_configured_rate_on_the_amount_to_issue(): void
    {
        $result = $this->serializeBalance(240.81, 260.16, receiptVatRate: 23);

        $this->assertSame(59.84, $result['vat']);
        $this->assertSame(320.00, $result['final']);
    }

    public function test_paid_receipt_value_and_status_are_returned_for_installed_app_versions(): void
    {
        $receipt = new Receipt([
            'value' => 209.32,
            'verified_value' => 209.32,
            'amount_transferred' => 209.32,
            'verified' => true,
            'paid' => true,
        ]);
        $receipt->invoice_vat = 5.25;

        $result = $this->serializeBalance(209.32, 0.0, $receipt, 23);

        $this->assertSame(209.32, $result['final']);
        $this->assertSame(5.25, $result['vat']);
        $this->assertSame('paid', $result['manual_status']);
        $this->assertSame('Pago', $result['manual_status_label']);
    }

    private function serializeBalance(float $value, float $newBalance, ?Receipt $receipt = null, ?float $receiptVatRate = null): array
    {
        $driver = new Driver(['receipt_vat_rate' => $receiptVatRate]);
        $driver->setRelation('contract_vat', new ContractVat([
            'iva' => 6,
            'rf' => 0,
        ]));

        $balance = new DriversBalance([
            'value' => $value,
            'last_balance' => 0,
            'new_balance' => $newBalance,
        ]);

        $method = new ReflectionMethod(MobileController::class, 'serializeBalance');
        $method->setAccessible(true);

        return $method->invoke(new MobileController(), $balance, $driver, $receipt);
    }
}
