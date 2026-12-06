<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Job;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    private User $manager;

    private User $operator;

    private User $cs;

    private User $finance;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->sales = User::where('email', 'sales@jobfinance.test')->firstOrFail();
        $this->manager = User::where('email', 'sales-manager@jobfinance.test')->firstOrFail();
        $this->operator = User::where('email', 'operational@jobfinance.test')->firstOrFail();
        $this->cs = User::where('email', 'customer-service@jobfinance.test')->firstOrFail();
        $this->finance = User::where('email', 'finance@jobfinance.test')->firstOrFail();
        $this->customer = Customer::factory()->create(['created_by' => $this->sales->id, 'updated_by' => $this->sales->id]);
        $this->actingAs($this->sales);
    }

    private function openJob(string $serviceType = 'imp_sea'): Job
    {
        $this->post('/quotations', ['customer_id' => $this->customer->id, 'subject' => 'Pengiriman DO', 'quotation_date' => '2026-09-08', 'valid_until' => '2026-10-08',
            'service_type' => $serviceType, 'origin' => 'Jakarta', 'destination' => 'Surabaya', 'currency' => 'IDR', 'exchange_rate' => '1', 'payment_terms' => 'net_30',
            'items' => [['description' => 'Dokumen', 'type' => 'temporary', 'unit' => 'Layanan', 'quantity' => '1', 'unit_cost' => '5000000', 'unit_price' => '5000000']]])->assertSessionHasNoErrors();
        $q = Quotation::latest('id')->firstOrFail();
        $this->post('/quotations/'.$q->id.'/submit', ['lock_version' => 0])->assertSessionHasNoErrors();
        $this->actingAs($this->manager);
        $this->post('/quotations/'.$q->id.'/approve', ['lock_version' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->cs);
        $this->post('/quotations/'.$q->id.'/convert', ['lock_version' => 2])->assertSessionHasNoErrors();
        $job = Job::latest('id')->firstOrFail();
        $this->actingAs($this->operator);
        $this->post('/jobs/'.$job->id.'/open', ['lock_version' => $job->lock_version])->assertSessionHasNoErrors();

        return $job->fresh();
    }

    public function test_customer_service_can_confirm_do_by_uploading_delivery_order_document(): void
    {
        Storage::fake('private');
        $job = $this->openJob('imp_sea');
        $job->update(['eta' => today()->toDateString()]);
        $this->actingAs($this->cs);

        $file = UploadedFile::fake()->create('delivery_order.pdf', 50, 'application/pdf');
        $this->post('/jobs/'.$job->id.'/confirm-do', ['do_file' => $file])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.show', $job).'#tab-documents');

        $fresh = $job->fresh('documents.documentType');
        $this->assertNotNull($fresh->do_confirmed_at);
        $this->assertSame($this->cs->id, $fresh->do_confirmed_by);
        $this->assertTrue($fresh->hasDeliveryOrderDocument());
        $this->assertFalse($fresh->hasSuratJalanDocument());
        $this->assertSame('IMPSEA-DO', $fresh->getDeliveryOrderDocument()?->documentType?->code);
        $this->assertDatabaseHas('activity_logs', ['action' => 'job.do_confirmed', 'record_id' => $job->id]);

        $this->get(route('jobs.show', $job))->assertOk()->assertSee('DO COMPLETE');
        $this->get(route('dashboard.customer-service'))->assertOk()->assertSee('DO Selesai');
    }

    public function test_confirm_do_from_cs_dashboard_redirects_back_to_dashboard_and_requires_do_file(): void
    {
        Storage::fake('private');
        $job = $this->openJob('imp_sea');
        $job->update(['eta' => today()->toDateString()]);
        $this->actingAs($this->cs);

        // Uploading Surat Jalan does not satisfy Delivery Order confirmation.
        $sjFile = UploadedFile::fake()->create('surat_jalan.pdf', 50, 'application/pdf');
        $this->post('/jobs/'.$job->id.'/upload-surat-jalan', ['surat_jalan_file' => $sjFile])->assertSessionHasNoErrors();
        $this->post('/jobs/'.$job->id.'/confirm-do', ['redirect_to' => 'dashboard'])->assertSessionHasErrors('do_file');
        $this->assertNull($job->fresh()->do_confirmed_at);

        // Uploading actual DO file confirms DO and returns to CS dashboard.
        $doFile = UploadedFile::fake()->create('do_resmi.pdf', 50, 'application/pdf');
        $this->post('/jobs/'.$job->id.'/confirm-do', [
            'do_file' => $doFile,
            'redirect_to' => 'dashboard',
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard.customer-service'));

        $fresh = $job->fresh('documents.documentType');
        $this->assertNotNull($fresh->do_confirmed_at);
        $this->assertTrue($fresh->hasDeliveryOrderDocument());
        $this->assertSame('IMPSEA-DO', $fresh->getDeliveryOrderDocument()?->documentType?->code);
    }

    public function test_uploading_do_directly_in_document_upload_tab_marks_do_confirmed(): void
    {
        Storage::fake('private');
        $job = $this->openJob('imp_sea');
        $this->actingAs($this->cs);

        $doFile = UploadedFile::fake()->create('do_tab3.pdf', 50, 'application/pdf');
        $this->post('/jobs/'.$job->id.'/documents', [
            'special_document_code' => 'IMPSEA-DO',
            'file' => $doFile,
        ])->assertSessionHasNoErrors()->assertRedirect(route('jobs.show', $job).'#tab-documents');

        $fresh = $job->fresh('documents.documentType');
        $this->assertNotNull($fresh->do_confirmed_at);
        $this->assertSame($this->cs->id, $fresh->do_confirmed_by);
        $this->assertTrue($fresh->hasDeliveryOrderDocument());
    }

    public function test_sales_manager_cannot_confirm_do_without_permission(): void
    {
        $job = $this->openJob();
        $this->actingAs($this->manager);
        $this->post('/jobs/'.$job->id.'/confirm-do')->assertForbidden();
        $this->assertNull($job->fresh()->do_confirmed_at);
    }

    public function test_draft_job_cannot_be_confirmed_do_before_opened(): void
    {
        $draft = Job::factory()->create(['status' => 'draft', 'service_type' => 'imp_sea', 'quotation_snapshot' => ['customer' => ['name' => 'X']], 'job_date' => today()]);
        $this->actingAs($this->operator);
        $this->post('/jobs/'.$draft->id.'/confirm-do')->assertSessionHasErrors('do');
        $this->assertNull($draft->fresh()->do_confirmed_at);
    }

    public function test_do_not_confirmed_twice(): void
    {
        Storage::fake('private');
        $job = $this->openJob();
        $this->actingAs($this->operator);
        $file = UploadedFile::fake()->create('delivery_order.pdf', 50, 'application/pdf');
        $this->post('/jobs/'.$job->id.'/confirm-do', ['do_file' => $file])->assertSessionHasNoErrors();
        $this->post('/jobs/'.$job->id.'/confirm-do')->assertSessionHasErrors('do');
    }

    public function test_finance_cannot_confirm_do(): void
    {
        $job = $this->openJob();
        $this->actingAs($this->finance);
        $this->post('/jobs/'.$job->id.'/confirm-do')->assertForbidden();
    }
}