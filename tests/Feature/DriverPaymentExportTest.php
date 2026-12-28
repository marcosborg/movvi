<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthGates;
use App\Http\Middleware\VerificationMiddleware;
use App\Models\User;
use App\Services\DriverPaymentArchive;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DriverPaymentExportTest extends TestCase
{
    private const URL = '/admin/drivers-payments/';
    private bool $allowed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
        DB::purge('sqlite');
        Storage::fake('local');
        $this->withoutMiddleware([AuthGates::class, VerificationMiddleware::class]);
        Gate::define('drivers_payment_access', fn ($user) => $this->allowed);
        $user = new User;
        $user->id = 10;
        $this->actingAs($user);
        DB::unprepared(<<<'SQL'
            CREATE TABLE companies (id INTEGER PRIMARY KEY, user_id INTEGER, name TEXT, deleted_at DATETIME);
            CREATE TABLE drivers (id INTEGER PRIMARY KEY, company_id INTEGER, name TEXT, iban TEXT, deleted_at DATETIME);
            CREATE TABLE tvde_weeks (id INTEGER PRIMARY KEY, start_date DATE, end_date DATE, deleted_at DATETIME);
            CREATE TABLE receipts (id INTEGER PRIMARY KEY, driver_id INTEGER, tvde_week_id INTEGER, verified INTEGER, paid INTEGER, amount_transferred TEXT, deleted_at DATETIME);
            INSERT INTO companies VALUES (1,10,'Teste & Cia',NULL),(2,20,'Outra',NULL);
            INSERT INTO drivers VALUES (1,1,'Ana & Rui','DE89370400440532013000',NULL),(2,1,'=1+2','FR1420041010050500013M02606',NULL),(3,2,'X','',NULL);
            INSERT INTO tvde_weeks VALUES (1,'2026-12-07','2026-12-13',NULL),(2,'2026-12-14','2026-12-20',NULL);
            INSERT INTO receipts VALUES (1,1,1,1,0,'10.01',NULL),(2,2,1,1,0,'25.69',NULL),(3,1,2,1,0,'4.30',NULL),
                (4,1,1,0,0,'15',NULL),(5,1,1,1,1,'20',NULL),(6,3,1,1,0,'2',NULL),(7,1,1,1,0,'0',NULL);
        SQL);
    }

    private function payload(array $ids): array
    {
        return ['selectedReceipts'=>$ids, 'debtor_iban'=>'GB82 WEST 1234 5698 7654 32',
            'execution_date'=>today()->toDateString(),'confirmed'=>1,'status'=>'pending'];
    }

    public function test_private_xml_and_reconciliation_after_payment(): void
    {
        $response = $this->postJson(self::URL.'create-xml', $this->payload([3,1,2]))->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $xml = $response->getContent();
        $doc = new \DOMDocument();
        $this->assertTrue($doc->loadXML($xml));
        if ($schema = getenv('MOVVI_PAIN_XSD')) {
            $this->assertTrue($doc->schemaValidate($schema));
        }
        $this->assertSame('3', $doc->getElementsByTagName('NbOfTxs')[0]->textContent);
        $this->assertSame('40.00', $doc->getElementsByTagName('CtrlSum')[0]->textContent);
        $this->assertCount(3, $doc->getElementsByTagName('CdtTrfTxInf'));
        $this->assertSame('Ana & Rui', trim($doc->getElementsByTagName('Cdtr')[0]->textContent));
        $this->assertSame('GB82WEST12345698765432', $doc->getElementsByTagName('IBAN')[0]->textContent);
        $id = $doc->getElementsByTagName('MsgId')[0]->textContent;
        $archive = app(DriverPaymentArchive::class)->history(1);
        $this->assertArrayHasKey($id, $archive);
        $this->assertStringNotContainsString('IBAN', strtoupper(json_encode($archive)));
        $this->assertEquals(0, DB::table('receipts')->where('id',1)->value('paid'));
        $this->postJson(self::URL.'create-xml', $this->payload([2]))->assertStatus(422);
        $repeat = ['repeat'=>$id] + $this->payload([1,2,3]);
        $this->assertSame($xml, $this->postJson(self::URL.'create-xml', $repeat)->assertOk()->getContent());
        $this->postJson(self::URL.'create-xml', ['execution_date'=>today()->addDay()->toDateString()] + $repeat)->assertStatus(422);
        DB::table('receipts')->whereIn('id',[1,2,3])->update(['paid'=>1]);
        $response = $this->postJson(self::URL.'excel', ['batch'=>$id])->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'batch');
        try {
            file_put_contents($file, $response->getContent());
            $book = IOFactory::load($file);
            $sheet = $book->getSheet(0);
            $this->assertSame($id, $sheet->getCell('B1')->getValue());
            $this->assertEquals(40, $sheet->getCell('D3')->getValue());
            $this->assertEquals(3, $sheet->getCell('D4')->getValue());
            $this->assertSame('s', $sheet->getCell('B8')->getDataType());
            $this->assertEquals(14.31, $book->getSheet(1)->getCell('D2')->getValue());
        } finally {
            unlink($file);
        }
        $this->postJson(self::URL.'excel', ['selectedReceipts'=>[5], 'status'=>'paid'])->assertOk();
        $this->postJson(self::URL.'create-xml', $this->payload([5]))->assertStatus(422);
    }

    public function test_invalid_or_unavailable_receipts_cannot_be_exported(): void
    {
        foreach ([[],[1,1],[1,4],[5],[6],[7],[999]] as $ids) {
            $this->postJson(self::URL.'create-xml', $this->payload($ids))->assertStatus(422);
            $this->postJson(self::URL.'excel', $this->payload($ids))->assertStatus(422);
        }
        $this->postJson(self::URL.'create-xml', ['debtor_iban'=>'PT00'] + $this->payload([1]))->assertStatus(422);
        DB::table('drivers')->where('id',1)->update(['iban'=>'DE00370400440532013000']);
        $this->postJson(self::URL.'create-xml', $this->payload([1]))->assertStatus(422);
        $this->assertEmpty(app(DriverPaymentArchive::class)->history(1));
        $this->withSession(['company_id'=>2])->postJson(self::URL.'excel', $this->payload([6]))->assertForbidden();
        $this->allowed = false;
        $this->withSession(['company_id'=>1])->postJson(self::URL.'create-xml', $this->payload([2]))->assertForbidden();
        $this->postJson(self::URL.'excel', $this->payload([2]))->assertForbidden();
    }
}
