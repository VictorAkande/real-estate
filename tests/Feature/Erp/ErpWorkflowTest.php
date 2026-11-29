<?php

namespace Tests\Feature\Erp;

use App\Mail\Erp\DocumentMail;
use App\Mail\Erp\ReceiptMail;
use App\Models\Erp\Client;
use App\Models\Erp\Document;
use App\Models\Erp\Estate;
use App\Models\Erp\Payment;
use App\Models\Erp\Plot;
use App\Models\Erp\Purchase;
use App\Models\Erp\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ErpWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Staff $md;

    protected function setUp(): void
    {
        parent::setUp();
        $this->md = Staff::factory()->role('md')->create();
    }

    private function estateWithPlots(int $plots = 5): Estate
    {
        $estate = Estate::create(['name' => "Sally's Court Estate", 'slug' => 'sallys-court', 'default_plot_price' => 1000000, 'default_plot_size_sqm' => 450, 'status' => 'active']);
        for ($i = 1; $i <= $plots; $i++) {
            $estate->plots()->create(['plot_number' => "A{$i}", 'price' => 1000000, 'size_sqm' => 450]);
        }

        return $estate;
    }

    private function purchase(array $overrides = []): Purchase
    {
        $estate = $overrides['estate'] ?? $this->estateWithPlots();
        unset($overrides['estate']);

        $client = Client::create(['full_name' => 'Adaeze Okafor', 'email' => 'adaeze@example.com', 'phone' => '08030000000']);

        return $client->purchases()->create(array_merge([
            'estate_id' => $estate->id,
            'property_type' => 'land',
            'total_amount' => 1000000,
            'plan_months' => 4,
            'start_date' => now()->startOfDay(),
            'status' => 'active',
        ], $overrides));
    }

    public function test_full_journey_from_estate_to_verified_documents(): void
    {
        Storage::fake('local');
        Mail::fake();
        $this->actingAs($this->md, 'erp');

        // Estate and plots
        $this->post('/erp/estates', ['name' => "Sally's Court Estate", 'address' => 'Ogbomoso', 'default_plot_price' => 1000000, 'default_plot_size_sqm' => 450, 'status' => 'active'])
            ->assertRedirect();
        $estate = Estate::firstOrFail();
        $this->post("/erp/estates/{$estate->id}/plots/bulk", ['prefix' => 'A', 'from' => 1, 'to' => 10])->assertSessionHas('status');
        $this->assertSame(10, $estate->plots()->count());

        // Client and purchase
        $this->post('/erp/clients', ['full_name' => 'Adaeze Okafor', 'email' => 'adaeze@example.com', 'phone' => '08030000000'])->assertRedirect();
        $client = Client::firstOrFail();
        $this->assertSame('WSP-CL-00001', $client->client_no);

        $this->post("/erp/clients/{$client->id}/purchases", [
            'estate_id' => $estate->id, 'property_type' => 'land', 'total_amount' => 1000000, 'plan_months' => 2,
            'start_date' => now()->toDateString(), 'marketer_id' => $this->md->id,
        ])->assertRedirect();
        $purchase = Purchase::firstOrFail();

        // Allocate a plot
        $plot = $estate->plots()->where('plot_number', 'A3')->first();
        $this->post("/erp/purchases/{$purchase->id}/allocate", ['plot_id' => $plot->id])->assertSessionHas('status');
        $this->assertSame($purchase->id, $plot->fresh()->purchase_id);

        // Part payment with a teller, receipt emailed
        $this->post("/erp/purchases/{$purchase->id}/payments", [
            'amount' => 400000, 'payment_date' => now()->toDateString(), 'method' => 'bank_deposit',
            'bank_name' => 'First Bank', 'teller' => UploadedFile::fake()->image('teller.jpg'), 'email_receipt' => 1,
        ])->assertRedirect();
        $first = Payment::firstOrFail();
        $this->assertSame('WSP-RCT-000001', $first->receipt_no);
        Storage::disk('local')->assertExists($first->teller_path);
        Mail::assertSent(ReceiptMail::class, fn ($m) => $m->hasTo('adaeze@example.com'));
        $this->get("/erp/payments/{$first->id}/teller")->assertOk();

        // Receipt PDF and QR verification shows "pending"
        $pdf = $this->get("/erp/payments/{$first->id}/receipt");
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->post('/erp/logout');
        $this->get("/erp/verify/receipt/{$first->verify_token}")
            ->assertOk()->assertSee('Pending Verification – Payment Not Completed')->assertSee('600,000.00');

        // Allocation letter is blocked until paid in full
        $this->actingAs($this->md, 'erp');
        $this->post("/erp/purchases/{$purchase->id}/documents", ['type' => 'allocation_letter'])->assertSessionHasErrors('type');

        // Overpaying is refused, paying the balance completes it
        $this->post("/erp/purchases/{$purchase->id}/payments", ['amount' => 700000, 'payment_date' => now()->toDateString(), 'method' => 'cash'])
            ->assertSessionHasErrors('amount');
        $this->post("/erp/purchases/{$purchase->id}/payments", ['amount' => 600000, 'payment_date' => now()->toDateString(), 'method' => 'cash'])
            ->assertRedirect();
        $this->assertTrue($purchase->fresh()->isFullyPaid());

        $this->get("/erp/verify/receipt/{$first->verify_token}")->assertSee('Verified · Completed');

        // Documents
        foreach (['offer_letter', 'allocation_letter', 'land_agreement'] as $type) {
            $this->post("/erp/purchases/{$purchase->id}/documents", ['type' => $type])->assertSessionHas('status');
        }
        $this->post("/erp/purchases/{$purchase->id}/documents", ['type' => 'deed_of_assignment'])->assertSessionHasErrors('type');
        $this->assertSame(3, Document::count());

        foreach (Document::all() as $doc) {
            $this->get("/erp/documents/{$doc->id}?download=1")->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->get("/erp/verify/document/{$doc->verify_token}")->assertOk()->assertSee('Verified')->assertSee($doc->document_no);
        }

        $letter = Document::where('type', 'allocation_letter')->first();
        $this->post("/erp/documents/{$letter->id}/email")->assertSessionHas('status');
        Mail::assertSent(DocumentMail::class);
        $this->assertNotNull($letter->fresh()->emailed_at);

        // Pages render with data
        foreach (['/erp', "/erp/estates/{$estate->id}", '/erp/estates', '/erp/plots', '/erp/clients', "/erp/clients/{$client->id}",
            "/erp/purchases/{$purchase->id}", '/erp/payments', "/erp/payments/{$first->id}", '/erp/documents',
            '/erp/reports/defaulters', '/erp/reports/sales'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/erp/reports/sales')->assertSee($this->md->name)->assertSee('1,000,000.00');
    }

    public function test_unknown_verification_codes_say_not_verified(): void
    {
        $this->get('/erp/verify/receipt/not-a-real-token')->assertOk()->assertSee('Not verified');
        $this->get('/erp/verify/document/not-a-real-token')->assertOk()->assertSee('Not verified');
    }

    public function test_a_plot_cannot_be_allocated_twice(): void
    {
        $estate = $this->estateWithPlots(2);
        $a = $this->purchase(['estate' => $estate]);
        $b = $this->purchase(['estate' => $estate]);
        $plot = $estate->plots()->first();

        $this->actingAs($this->md, 'erp');
        $this->post("/erp/purchases/{$a->id}/allocate", ['plot_id' => $plot->id])->assertSessionHas('status');
        $this->post("/erp/purchases/{$b->id}/allocate", ['plot_id' => $plot->id])->assertSessionHasErrors('plot_id');

        $this->assertSame($a->id, $plot->fresh()->purchase_id);
        $this->assertNull($b->fresh()->plot_id);
    }

    public function test_plots_from_another_estate_cannot_be_allocated(): void
    {
        $other = Estate::create(['name' => 'Other', 'slug' => 'other', 'default_plot_price' => 0, 'status' => 'active']);
        $foreign = $other->plots()->create(['plot_number' => 'Z1', 'price' => 1]);
        $purchase = $this->purchase();

        $this->actingAs($this->md, 'erp')->post("/erp/purchases/{$purchase->id}/allocate", ['plot_id' => $foreign->id])
            ->assertSessionHasErrors('plot_id');
        $this->assertNull($foreign->fresh()->purchase_id);
    }

    public function test_cancelling_releases_the_plot(): void
    {
        $purchase = $this->purchase();
        $plot = Plot::first();

        $this->actingAs($this->md, 'erp');
        $this->post("/erp/purchases/{$purchase->id}/allocate", ['plot_id' => $plot->id]);
        $this->post("/erp/purchases/{$purchase->id}/cancel")->assertSessionHas('status');

        $this->assertNull($plot->fresh()->purchase_id);
        $this->assertSame('cancelled', $purchase->fresh()->status);
        $this->get("/erp/purchases/{$purchase->id}/payments/create")->assertRedirect();
    }

    public function test_instalments_defaulters_and_schedule(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(14));

        // 4 x 250,000 starting 2 months and a day ago: 3 instalments are past due.
        $purchase = $this->purchase(['start_date' => now()->subMonths(2)->subDay()->startOfDay()]);
        $purchase->payments()->create(['amount' => 500000, 'payment_date' => now()->subMonth(), 'method' => 'cash']);

        $purchase->refresh();
        $this->assertEquals(750000, $purchase->expectedPaidBy());
        $this->assertEquals(250000, $purchase->arrears());
        $this->assertTrue($purchase->isDefaulter());
        $this->assertCount(4, $purchase->schedule());
        $this->assertTrue($purchase->schedule()[1]['covered']);
        $this->assertTrue($purchase->schedule()[2]['overdue']);

        $this->actingAs(Staff::factory()->role('accountant')->create(), 'erp')
            ->get('/erp/reports/defaulters')->assertOk()->assertSee('Adaeze Okafor')->assertSee('250,000.00');

        $purchase->payments()->create(['amount' => 250000, 'payment_date' => now(), 'method' => 'cash']);
        $this->assertFalse($purchase->fresh()->isDefaulter());
    }

    public function test_an_instalment_due_today_is_not_yet_arrears(): void
    {
        $purchase = $this->purchase(['plan_months' => 1, 'start_date' => now()->startOfDay()]);
        $this->assertFalse($purchase->isDefaulter());

        $this->travel(1)->days();
        $this->assertTrue($purchase->fresh()->isDefaulter());
    }

    public function test_uneven_totals_schedule_adds_up(): void
    {
        $purchase = $this->purchase(['total_amount' => 1000000, 'plan_months' => 3]);
        $this->assertEquals(1000000, round(array_sum(array_column($purchase->schedule(), 'amount')), 2));

        // 2.5m over 12 months, 3 paid at the rounded instalment: arrears after 6 months is a clean figure.
        $this->travelTo(now()->startOfMonth()->addDays(10));
        $twelve = $this->purchase(['estate' => $purchase->estate, 'total_amount' => 2500000, 'plan_months' => 12, 'start_date' => now()->subMonths(6)->startOfMonth()]);
        $this->assertEquals(1458333.33, $twelve->expectedPaidBy());
        $this->assertEquals(1250000, $twelve->schedule()[5]['cumulative']);
    }

    public function test_deed_is_for_buildings_and_land_agreement_for_land(): void
    {
        $building = $this->purchase(['property_type' => 'building', 'plan_months' => 1]);
        $building->payments()->create(['amount' => 1000000, 'payment_date' => now(), 'method' => 'cash']);

        $this->assertNull($building->documentBlocker('deed_of_assignment'));
        $this->assertNotNull($building->documentBlocker('land_agreement'));
        $this->assertNull($building->documentBlocker('offer_letter'));
    }

    public function test_secretary_can_import_existing_clients(): void
    {
        $csv = "full_name,email,phone,address\nAdaeze Okafor,adaeze@example.com,0803,Ibadan\n,missing@example.com,0804,\nIbrahim Bello,not-an-email,0805,Ogbomoso\nFunke Adeyemi,,0806,\n";
        $file = UploadedFile::fake()->createWithContent('clients.csv', $csv);

        $this->actingAs(Staff::factory()->role('secretary')->create(), 'erp')
            ->post('/erp/clients/import', ['file' => $file])
            ->assertRedirect('/erp/clients')
            ->assertSessionHas('status', '2 clients imported.')
            ->assertSessionHas('import_errors', fn ($errors) => count($errors) === 2);

        $this->assertSame(['Adaeze Okafor', 'Funke Adeyemi'], Client::orderBy('id')->pluck('full_name')->all());

        $this->get('/erp/clients/import/template')->assertOk();
    }

    public function test_accountant_records_payments_but_secretary_cannot(): void
    {
        $purchase = $this->purchase();

        $this->actingAs(Staff::factory()->role('secretary')->create(), 'erp')
            ->post("/erp/purchases/{$purchase->id}/payments", ['amount' => 1000, 'payment_date' => now()->toDateString(), 'method' => 'cash'])
            ->assertForbidden();

        $this->actingAs(Staff::factory()->role('accountant')->create(), 'erp')
            ->post("/erp/purchases/{$purchase->id}/payments", ['amount' => 1000, 'payment_date' => now()->toDateString(), 'method' => 'cash'])
            ->assertRedirect();

        $this->assertSame(1, Payment::count());
    }

    public function test_estate_with_purchases_cannot_be_deleted_and_allocated_plots_are_protected(): void
    {
        $purchase = $this->purchase();
        $plot = Plot::first();

        $this->actingAs($this->md, 'erp');
        $this->post("/erp/purchases/{$purchase->id}/allocate", ['plot_id' => $plot->id]);

        $this->delete("/erp/plots/{$plot->id}")->assertSessionHasErrors('plot');
        $this->delete("/erp/estates/{$purchase->estate_id}")->assertSessionHasErrors('estate');
        $this->assertDatabaseHas('erp_plots', ['id' => $plot->id]);
    }

    public function test_a_mail_failure_does_not_lose_the_payment(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $purchase = $this->purchase();

        $this->actingAs(Staff::factory()->role('accountant')->create(), 'erp')
            ->post("/erp/purchases/{$purchase->id}/payments", ['amount' => 1000, 'payment_date' => now()->toDateString(), 'method' => 'cash', 'email_receipt' => 1])
            ->assertRedirect()
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'could not be emailed'));

        $this->assertSame(1, Payment::count());
        $this->assertNull(Payment::first()->emailed_at);

        $log = \App\Models\Erp\EmailLog::sole();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('SMTP down', $log->error);
    }

    public function test_payment_reporters_lists_every_email_sent(): void
    {
        Mail::fake();
        $purchase = $this->purchase();
        $accountant = Staff::factory()->role('accountant')->create();

        $this->actingAs($accountant, 'erp')->post("/erp/purchases/{$purchase->id}/payments", [
            'amount' => 1000000, 'payment_date' => now()->toDateString(), 'method' => 'cash', 'email_receipt' => 1,
        ]);
        $payment = Payment::sole();
        $this->post("/erp/payments/{$payment->id}/email");

        $this->actingAs($this->md, 'erp')->post("/erp/purchases/{$purchase->id}/documents", ['type' => 'offer_letter']);
        $this->post('/erp/documents/'.Document::sole()->id.'/email');

        $logs = \App\Models\Erp\EmailLog::orderBy('id')->get();
        $this->assertSame(['receipt', 'receipt', 'document'], $logs->pluck('kind')->all());
        $this->assertTrue($logs->every(fn ($l) => $l->status === 'sent' && $l->recipient === 'adaeze@example.com' && $l->client_id === $purchase->client_id));
        $this->assertSame($accountant->id, $logs[0]->sent_by);
        $this->assertStringContainsString($payment->receipt_no, $logs[0]->subject);

        $this->get('/erp/reports/emails')->assertOk()->assertSee('Receipt '.$payment->receipt_no)->assertSee('Offer Letter');
        $this->get('/erp/reports/emails?kind=document')->assertOk()->assertDontSee('Receipt '.$payment->receipt_no);

        $this->actingAs($accountant, 'erp')->get('/erp/reports/emails')->assertOk();
        $this->actingAs(Staff::factory()->role('driver')->create(), 'erp')->get('/erp/reports/emails')->assertForbidden();
    }

    public function test_tellers_are_private(): void
    {
        Storage::fake('local');
        $purchase = $this->purchase();
        $this->actingAs($this->md, 'erp')->post("/erp/purchases/{$purchase->id}/payments", [
            'amount' => 1000, 'payment_date' => now()->toDateString(), 'method' => 'bank_deposit', 'teller' => UploadedFile::fake()->image('t.png'),
        ]);
        $payment = Payment::first();

        $this->post('/erp/logout');
        $this->get("/erp/payments/{$payment->id}/teller")->assertRedirect('/erp/login');
        $this->get("/erp/verify/receipt/{$payment->verify_token}")->assertDontSee($payment->teller_path);
    }
}
